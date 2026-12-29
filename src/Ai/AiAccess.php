<?php

/**
 * Permission check shared by the AI endpoints and Livewire triggers.
 *
 *
 * @since      2.3.1
 */

declare(strict_types=1);

namespace ArtisanPack\Accessibility\Ai;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;

/**
 * Every agent run can cost money, so being signed in is not enough to
 * start one. The ability name comes from
 * `artisanpack.accessibility.ai.ability`; setting it to `null` turns the
 * check off.
 *
 *
 * @since      2.3.1
 */
class AiAccess
{
    /**
     * Whether a user may run the agents through the JSON API.
     *
     * An ability that the application has not defined is refused.
     *
     * @since 2.3.1
     *
     * @param  Authenticatable|null  $user  User making the request.
     */
    public static function allowsRequest(?Authenticatable $user): bool
    {
        $ability = self::ability();

        return $ability === null || Gate::forUser($user)->allows($ability);
    }

    /**
     * Whether the current user may run the agents from a Livewire trigger.
     *
     * The host chooses which page a trigger is on, so an ability that the
     * application has not defined leaves access to that page.
     *
     * @since 2.3.1
     */
    public static function allowsTrigger(): bool
    {
        $ability = self::ability();

        return $ability === null || ! Gate::has($ability) || Gate::allows($ability);
    }

    /**
     * The configured ability name, or null when the check is off.
     *
     * @since 2.3.1
     */
    protected static function ability(): ?string
    {
        return config('artisanpack.accessibility.ai.ability');
    }
}
