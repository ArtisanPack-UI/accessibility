<?php

declare(strict_types=1);

use ArtisanPack\Accessibility\Ai\Agents\ContentAccessibilityAgent;
use ArtisanPack\Accessibility\Ai\AiInputLimits;
use ArtisanPack\Accessibility\Livewire\Ai\AriaSuggestionTrigger;
use ArtisanPack\Accessibility\Livewire\Ai\ContentAnalysisTrigger;
use ArtisanPack\Accessibility\Livewire\Ai\ContrastExplanationTrigger;
use ArtisanPackUI\Ai\Contracts\AgentPrompter;
use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;
use Tests\User;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $prompter = Mockery::mock(AgentPrompter::class);
    $prompter->shouldNotReceive('prompt');
    app()->instance(AgentPrompter::class, $prompter);
    Sanctum::actingAs(User::factory()->create());
});

dataset('endpoints', [
    'content analysis' => ['content-analysis', ['content' => 'Click here.']],
    'aria suggestion' => ['aria-suggestion', ['markup' => '<div></div>', 'behavior' => 'opens']],
    'contrast explanation' => ['contrast-explanation', ['foreground' => '#777777', 'background' => '#ffffff']],
]);

dataset('triggers', [
    'content analysis' => [ContentAnalysisTrigger::class, 'analyze', ['content' => 'Click here.']],
    'aria suggestion' => [AriaSuggestionTrigger::class, 'suggest', ['markup' => '<div></div>', 'behavior' => 'opens']],
    'contrast explanation' => [ContrastExplanationTrigger::class, 'explain', []],
]);

it('refuses a signed-in user while the ability is not defined', function (string $path, array $input): void {
    $this->postJson('/api/v1/a11y/ai/'.$path, $input)->assertForbidden();
})->with('endpoints');

it('refuses a user without the ability', function (string $path, array $input): void {
    Gate::define('use-accessibility-ai', fn (): bool => false);

    $this->postJson('/api/v1/a11y/ai/'.$path, $input)->assertForbidden();
})->with('endpoints');

it('lets a user with the ability past the permission check', function (string $path, array $input): void {
    Gate::define('use-accessibility-ai', fn (): bool => true);

    expect($this->postJson('/api/v1/a11y/ai/'.$path, array_map(fn (): string => '', $input))->status())->toBe(422);
})->with('endpoints');

it('uses the configured ability, and null turns the check off', function (): void {
    Gate::define('run-agents', fn (): bool => true);

    config()->set('artisanpack.accessibility.ai.ability', 'run-agents');
    $this->postJson('/api/v1/a11y/ai/content-analysis', [])->assertUnprocessable();

    config()->set('artisanpack.accessibility.ai.ability', null);
    $this->postJson('/api/v1/a11y/ai/content-analysis', [])->assertUnprocessable();
});

it('refuses a Livewire trigger when the defined ability is denied', function (string $class, string $method, array $state): void {
    Gate::define('use-accessibility-ai', fn (): bool => false);

    Livewire::test($class)->set($state)->call($method)
        ->assertSet('error', 'You do not have permission to use this feature.');
})->with('triggers');

it('refuses input over the limits', function (string $path, array $input, string $field): void {
    Gate::define('use-accessibility-ai', fn (): bool => true);

    $this->postJson('/api/v1/a11y/ai/'.$path, $input)->assertJsonValidationErrors($field);
})->with([
    'content' => ['content-analysis', ['content' => str_repeat('a', AiInputLimits::CONTENT + 1)], 'content'],
    'structure' => ['content-analysis', ['content' => 'a', 'structure' => ['links' => [str_repeat('a', AiInputLimits::CONTENT)]]], 'structure'],
    'markup' => ['aria-suggestion', ['markup' => str_repeat('a', AiInputLimits::MARKUP + 1), 'behavior' => 'a'], 'markup'],
    'behavior' => ['aria-suggestion', ['markup' => 'a', 'behavior' => str_repeat('a', AiInputLimits::BEHAVIOR + 1)], 'behavior'],
    'aria value' => ['aria-suggestion', ['markup' => 'a', 'behavior' => 'a', 'existing_aria' => ['role' => str_repeat('a', 256)]], 'existing_aria.role'],
    'aria name' => ['aria-suggestion', ['markup' => 'a', 'behavior' => 'a', 'existing_aria' => [str_repeat('a', 256) => 'a']], 'existing_aria'],
    'nested aria value' => ['aria-suggestion', ['markup' => 'a', 'behavior' => 'a', 'existing_aria' => ['role' => ['a']]], 'existing_aria.role'],
    'brand palette' => ['contrast-explanation', ['foreground' => '#777777', 'background' => '#ffffff', 'brand_palette' => array_fill(0, 51, '#000000')], 'brand_palette'],
    'color' => ['contrast-explanation', ['foreground' => str_repeat('a', 256), 'background' => '#ffffff'], 'foreground'],
]);

it('refuses input over the limits in a Livewire trigger', function (): void {
    Livewire::test(ContentAnalysisTrigger::class)
        ->set('content', str_repeat('a', AiInputLimits::CONTENT + 1))
        ->call('analyze')
        ->assertHasErrors('content');
});

it('limits AI runs per minute', function (): void {
    config()->set('artisanpack.accessibility.ai.rate_limit', 2);

    $this->postJson('/api/v1/a11y/ai/content-analysis', [])->assertForbidden();
    $this->postJson('/api/v1/a11y/ai/content-analysis', [])->assertForbidden();
    $this->postJson('/api/v1/a11y/ai/aria-suggestion', [])->assertTooManyRequests();
    $this->postJson('/api/v1/a11y/contrast-check', ['foreground' => '#000000', 'background' => '#ffffff'])->assertSuccessful();
});

it('sends a structure to the agent at the size that was checked', function (): void {
    $nested = 'a/é';

    for ($depth = 0; $depth < 100; $depth++) {
        $nested = [$nested];
    }

    $structure = ['headings' => array_fill(0, 100, $nested)];
    $refused = false;
    AiInputLimits::encodedSize()('structure', $structure, function () use (&$refused): void {
        $refused = true;
    });

    $agent = ContentAccessibilityAgent::for(['content' => 'a', 'structure' => $structure]);
    $message = (new ReflectionMethod($agent, 'buildMessage'))->invoke($agent, ['content' => 'a', 'structure' => $structure]);

    expect($refused)->toBeFalse()
        ->and(mb_strlen(str_replace("Structural summary (JSON):\n", '', $message[0]['text'])))->toBeLessThanOrEqual(AiInputLimits::CONTENT);
});

it('limits AI runs by the identifier of the user, whatever its column is called', function (): void {
    $keyFor = function (int $id): string {
        $user = new class(['member_id' => $id]) extends GenericUser
        {
            public function getAuthIdentifierName(): string
            {
                return 'member_id';
            }
        };
        $request = Request::create('/');
        $request->setUserResolver(fn (): GenericUser => $user);

        return RateLimiter::limiter('a11y-ai')($request)->key;
    };

    expect($keyFor(1))->toBe('a11y-ai:1')->and($keyFor(2))->toBe('a11y-ai:2');
});

it('shows why a framework that is too long was refused', function (): void {
    Livewire::test(AriaSuggestionTrigger::class)
        ->set(['markup' => '<div></div>', 'behavior' => 'opens', 'framework' => str_repeat('a', 256)])
        ->call('suggest')
        ->assertHasErrors('framework')
        ->assertSeeHtml('id="a11y-ai-aria-framework-error"');
});
