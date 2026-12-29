<?php

/**
 * FormRequest for the contrast-explanation JSON endpoint.
 *
 *
 * @since      2.2.0
 */

declare(strict_types=1);

namespace ArtisanPack\Accessibility\Ai\Http\Requests;

use ArtisanPack\Accessibility\Ai\AiAccess;
use ArtisanPack\Accessibility\Ai\AiInputLimits;
use Illuminate\Foundation\Http\FormRequest;

class ColorContrastExplanationRequest extends FormRequest
{
    /**
     * Only users with the configured ability may run the AI agents.
     *
     * @since 2.2.0
     */
    public function authorize(): bool
    {
        return AiAccess::allowsRequest($this->user());
    }

    /**
     * @since 2.2.0
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...AiInputLimits::contrastRules(),
            'context' => ['sometimes', 'string', 'in:body_text,large_text,ui'],
            'brand_palette' => ['sometimes', 'array', 'max:'.AiInputLimits::LIST_ITEMS],
            'brand_palette.*' => ['nullable', AiInputLimits::shortValue()],
        ];
    }

    /**
     * Provide the same defaulted-context behaviour the controller had
     * inline before.
     *
     * @since 2.2.0
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('context') === null) {
            $this->merge(['context' => 'body_text']);
        }
    }
}
