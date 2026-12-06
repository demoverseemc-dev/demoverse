<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Notification preferences. Switched-off toggles are absent from the request, so every field is optional.
 */
class UpdatePreferencesRequest extends FormRequest
{
    /**
     * The notification preference fields stored on user_settings.
     *
     * @var array<int, string>
     */
    public const FIELDS = [
        'email_notifications',
        'notify_followers',
        'notify_collaboration',
        'notify_commissions',
        'notify_messages',
    ];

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
        return collect(self::FIELDS)->mapWithKeys(fn (string $field) => [$field => ['nullable', 'boolean']])->all();
    }

    /**
     * The validated preferences as booleans (missing toggles are off).
     *
     * @return array<string, bool>
     */
    public function preferences(): array
    {
        return collect(self::FIELDS)->mapWithKeys(fn (string $field) => [$field => $this->boolean($field)])->all();
    }
}
