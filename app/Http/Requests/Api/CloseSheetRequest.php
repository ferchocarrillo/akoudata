<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CloseSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sheet_code'             => ['nullable', 'string'],
            'photo'                  => ['required', 'image', 'max:8192'],
            'reported_surveys_count' => ['required', 'integer', 'min:0'],
            'notes'                  => ['nullable', 'string', 'max:500'],
            'latitude'               => ['nullable', 'numeric'],
            'longitude'              => ['nullable', 'numeric'],
        ];
    }
}
