<?php

namespace App\Http\Requests\Settings;

use App\Enums\CommissionAvailability;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Privacy and availability settings. Switched-off toggles are absent from the request.
 */
class UpdatePrivacyRequest extends FormRequest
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
            'is_public' => ['nullable', 'boolean'],
            'allow_messages_from_anyone' => ['nullable', 'boolean'],
            'show_activity' => ['nullable', 'boolean'],
            'open_to_collaboration' => ['nullable', 'boolean'],
            'commission_status' => ['required', Rule::enum(CommissionAvailability::class)],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'commission_status.required' => 'Choose your commission availability.',
            'commission_status.enum' => 'Choose a valid commission availability.',
        ];
    }
}
