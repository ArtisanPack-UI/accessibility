<?php

/**
 * FormRequest for the ARIA-suggestion JSON endpoint.
 *
 *
 * @since      2.2.0
 */

declare(strict_types=1);

namespace ArtisanPack\Accessibility\Ai\Http\Requests;

use ArtisanPack\Accessibility\Ai\AiAccess;
use ArtisanPack\Accessibility\Ai\AiInputLimits;
use Illuminate\Foundation\Http\FormRequest;

class AriaSuggestionRequest extends FormRequest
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
            ...AiInputLimits::ariaRules(),
            'existing_aria' => ['sometimes', 'array', 'max:'.AiInputLimits::LIST_ITEMS, AiInputLimits::shortKeys()],
            'existing_aria.*' => ['nullable', AiInputLimits::shortValue()],
        ];
    }
}
