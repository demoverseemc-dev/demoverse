<?php

namespace App\Http\Requests;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\CommissionAvailability;
use App\Models\CreativeRole;
use App\Models\Profile;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Maximum number of skills on a profile.
     */
    public const MAX_SKILLS = 15;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Normalise the username before validating (usernames are stored lowercase).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => Str::lower(trim((string) $this->input('username'))),
        ]);
    }

    /**
     * Username rules matching registration (App\Actions\Fortify\CreateNewUser): lowercase letters,
     * numbers and underscores, 3–30 characters, not reserved, unique regardless of case.
     *
     * @return array<int, ValidationRule|Closure|string>
     */
    public static function usernameRules(?User $ignore = null): array
    {
        return [
            'required',
            'string',
            'regex:/^[a-z0-9_]{3,30}$/',
            Rule::notIn(CreateNewUser::RESERVED_USERNAMES),
            function (string $attribute, mixed $value, Closure $fail) use ($ignore): void {
                $taken = User::query()
                    ->whereRaw('lower(username) = ?', [Str::lower((string) $value)])
                    ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                    ->exists();

                if ($taken) {
                    $fail('That username is already taken.');
                }
            },
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => self::usernameRules($this->user()),
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:280'],
            'about' => ['nullable', 'string', 'max:2000'],
            'creative_roles' => ['required', 'array', 'min:1', 'max:'.CreativeRole::count()],
            'creative_roles.*' => ['integer', 'distinct', Rule::exists('creative_roles', 'id')],
            'skills' => ['nullable', 'array', 'max:'.self::MAX_SKILLS],
            'skills.*' => ['string', 'max:40'],
            'skills_other' => ['nullable', 'string', 'max:600'],
            'location' => ['nullable', 'string', 'max:80'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'social_links' => ['nullable', 'array'],
            'commission_status' => ['required', Rule::enum(CommissionAvailability::class)],
            'open_to_collaborate' => ['nullable', 'boolean'],
            'public_email' => ['nullable', 'email', 'max:255', 'required_if_accepted:show_email'],
            'show_email' => ['nullable', 'boolean'],
            'avatar_upload_id' => ['nullable', 'string', 'max:64'],
            'cover_upload_id' => ['nullable', 'string', 'max:64'],
        ];

        foreach (array_keys(Profile::SOCIAL_PLATFORMS) as $platform) {
            $rules["social_links.$platform"] = ['nullable', 'url:https', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $names = $this->skillNames();

                if (count($names) > self::MAX_SKILLS) {
                    $validator->errors()->add('skills', 'You can list up to '.self::MAX_SKILLS.' skills.');
                }

                if (collect($names)->contains(fn (string $name) => mb_strlen($name) > 40)) {
                    $validator->errors()->add('skills_other', 'Each skill can be at most 40 characters.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'username.regex' => 'Usernames may only contain lowercase letters, numbers and underscores (3–30 characters).',
            'username.not_in' => 'That username is reserved. Please choose another.',
            'website_url.url' => 'Enter a full website address starting with https://',
            'public_email.required_if_accepted' => 'Add a contact email to show on your profile, or turn off “Show contact email”.',
        ];

        foreach (Profile::SOCIAL_PLATFORMS as $platform => $meta) {
            $messages["social_links.$platform.url"] = "Enter a secure link to your {$meta['label']} page starting with https://";
        }

        return $messages;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'display name',
            'website_url' => 'website',
            'public_email' => 'contact email',
            'creative_roles' => 'creative roles',
            'creative_roles.*' => 'creative role',
            'commission_status' => 'commission availability',
        ];
    }

    /**
     * Selected skills plus the comma-separated extras, de-duplicated (case-insensitive).
     *
     * @return array<int, string>
     */
    public function skillNames(): array
    {
        $extra = explode(',', (string) $this->input('skills_other', ''));

        return collect((array) $this->input('skills', []))
            ->merge($extra)
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn (string $name) => $name !== '' && Str::slug($name) !== '')
            ->unique(fn (string $name) => Str::slug($name))
            ->values()
            ->all();
    }

    /**
     * Configured social links (empty values removed).
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return collect((array) $this->validated('social_links', []))
            ->only(array_keys(Profile::SOCIAL_PLATFORMS))
            ->filter(fn ($url) => filled($url))
            ->all();
    }
}
