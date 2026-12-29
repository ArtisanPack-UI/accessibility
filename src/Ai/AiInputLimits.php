<?php

/**
 * Size limits for text that is sent to an AI provider.
 *
 *
 * @since      2.3.1
 */

declare(strict_types=1);

namespace ArtisanPack\Accessibility\Ai;

use Closure;

/**
 * One set of limits for the JSON API and the Livewire triggers, so
 * neither one can be used to send more than the other.
 *
 *
 * @since      2.3.1
 */
class AiInputLimits
{
    /**
     * Longest content, in characters, for one analysis.
     *
     * @since 2.3.1
     */
    public const CONTENT = 50000;

    /**
     * Longest component markup, in characters.
     *
     * @since 2.3.1
     */
    public const MARKUP = 20000;

    /**
     * Longest description of a component's behavior, in characters.
     *
     * @since 2.3.1
     */
    public const BEHAVIOR = 5000;

    /**
     * Longest single value, such as a color or an attribute.
     *
     * @since 2.3.1
     */
    public const SHORT_VALUE = 255;

    /**
     * Most items in a list, such as brand colors.
     *
     * @since 2.3.1
     */
    public const LIST_ITEMS = 50;

    /**
     * How nested input is encoded, both when its size is checked and when it
     * is sent. Using other flags in one place makes the limit wrong.
     *
     * @since 2.3.1
     */
    public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * Rules for the content-analysis text.
     *
     * @since 2.3.1
     *
     * @return array<string, array<int, string>>
     */
    public static function contentRules(): array
    {
        return ['content' => ['required', 'string', 'max:'.self::CONTENT]];
    }

    /**
     * Rules for the ARIA-suggestion text.
     *
     * @since 2.3.1
     *
     * @return array<string, array<int, string>>
     */
    public static function ariaRules(): array
    {
        return [
            'markup' => ['required', 'string', 'max:'.self::MARKUP],
            'behavior' => ['required', 'string', 'max:'.self::BEHAVIOR],
            'framework' => ['sometimes', 'string', 'max:'.self::SHORT_VALUE],
        ];
    }

    /**
     * Rules for the pair of colors in a contrast explanation.
     *
     * @since 2.3.1
     *
     * @return array<string, array<int, string>>
     */
    public static function contrastRules(): array
    {
        return [
            'foreground' => ['required', 'string', 'max:'.self::SHORT_VALUE],
            'background' => ['required', 'string', 'max:'.self::SHORT_VALUE],
        ];
    }

    /**
     * Rule for one item in a list: text, a number or a boolean, kept short.
     *
     * @since 2.3.1
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function shortValue(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_scalar($value) || mb_strlen((string) $value) > self::SHORT_VALUE) {
                $fail(__('Each item must be a value of at most :max characters.', ['max' => self::SHORT_VALUE]));
            }
        };
    }

    /**
     * Rule for a map: each of its keys is kept short.
     *
     * @since 2.3.1
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function shortKeys(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            foreach (array_keys((array) $value) as $key) {
                if (mb_strlen((string) $key) > self::SHORT_VALUE) {
                    $fail(__('Each name must be at most :max characters.', ['max' => self::SHORT_VALUE]));

                    return;
                }
            }
        };
    }

    /**
     * Rule for a nested array: its size as JSON is limited like content.
     *
     * @since 2.3.1
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function encodedSize(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $encoded = json_encode($value, self::JSON_FLAGS);

            if ($encoded === false || mb_strlen($encoded) > self::CONTENT) {
                $fail(__('The structure is too large to analyze.'));
            }
        };
    }
}
