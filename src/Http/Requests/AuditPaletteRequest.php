<?php

namespace ArtisanPack\Accessibility\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditPaletteRequest extends FormRequest
{
    /**
     * Most colors in one request. Every color is compared with every other.
     *
     * @since 2.3.1
     */
    public const MAX_COLORS = 100;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'colors' => ['required', 'array', 'max:'.self::MAX_COLORS],
            'colors.*' => ['string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
        ];
    }
}
