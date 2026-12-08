<?php

namespace App\Http\Requests\Settings;

use App\Enums\ThemePreference;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Interface preferences. Switched-off toggles are absent from the request.
 */
class UpdateAppearanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sidebar_collapsed' => ['nullable', 'boolean'],
            'reduce_motion' => ['nullable', 'boolean'],
            // Light (default), dark or system. Absent means "keep the current choice".
            'theme' => ['nullable', Rule::enum(ThemePreference::class)],
        ];
    }
}
