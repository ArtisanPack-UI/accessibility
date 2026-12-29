<?php

/**
 * FormRequest for the content-analysis JSON endpoint.
 *
 *
 * @since      2.2.0
 */

declare(strict_types=1);

namespace ArtisanPack\Accessibility\Ai\Http\Requests;

use ArtisanPack\Accessibility\Ai\AiAccess;
use ArtisanPack\Accessibility\Ai\AiInputLimits;
use Illuminate\Foundation\Http\FormRequest;

class ContentAccessibilityRequest extends FormRequest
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
            ...AiInputLimits::contentRules(),
            'structure' => ['sometimes', 'array', AiInputLimits::encodedSize()],
        ];
    }
}
