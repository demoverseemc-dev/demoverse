<?php

namespace App\Actions\Fortify;

use App\Models\CreativeRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Usernames that would collide with app sections or impersonate the platform.
     *
     * @var array<int, string>
     */
    public const RESERVED_USERNAMES = [
        'admin', 'administrator', 'root', 'support', 'help', 'settings', 'profile', 'dashboard',
        'explore', 'projects', 'artists', 'commissions', 'messages', 'notifications', 'login',
        'register', 'logout', 'api', 'demoverse', 'staff', 'moderator', 'system',
    ];

    public function __construct(protected ActivityLogger $activity) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $input = $this->normalize($input);

        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9_]+$/',
                Rule::notIn(self::RESERVED_USERNAMES),
                $this->uniqueCaseInsensitive('username', 'That username is already taken.'),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                $this->uniqueCaseInsensitive('email', 'An account with this email already exists.'),
            ],
            'password' => $this->passwordRules(),
            'creative_roles' => ['required', 'array', 'min:1', 'max:'.CreativeRole::count()],
            'creative_roles.*' => ['integer', 'distinct', Rule::exists('creative_roles', 'id')],
            'terms' => ['accepted'],
        ], [
            'username.regex' => 'Usernames may only contain lowercase letters, numbers and underscores.',
            'username.not_in' => 'That username is reserved. Please choose another.',
            'creative_roles.required' => 'Pick at least one role that describes you.',
            'creative_roles.min' => 'Pick at least one role that describes you.',
            'creative_roles.*.distinct' => 'Each role can only be selected once.',
            'creative_roles.*.exists' => 'Please choose roles from the list.',
            'creative_roles.*.integer' => 'Please choose roles from the list.',
            'terms.accepted' => 'Please accept the Terms of Service and Privacy Policy to continue.',
        ], [
            'name' => 'display name',
            'creative_roles' => 'creative roles',
        ])->validate();

        return DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->profile->syncCreativeRoles($validated['creative_roles']);

            $this->activity->log($user, 'profile.joined', null, [
                'title' => $user->name,
                'url' => $user->profileUrl(),
            ]);

            return $user;
        });
    }

    /**
     * Trim text fields and lowercase the username and email before validation.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalize(array $input): array
    {
        foreach (['name', 'username', 'email'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = trim($input[$field]);
            }
        }

        foreach (['username', 'email'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = Str::lower($input[$field]);
            }
        }

        return $input;
    }

    /**
     * Uniqueness that ignores letter case, so "Mika" and "mika" can never both exist.
     */
    protected function uniqueCaseInsensitive(string $column, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column, $message): void {
            if (! is_string($value)) {
                return;
            }

            $taken = User::query()
                ->whereRaw("lower({$column}) = ?", [Str::lower($value)])
                ->exists();

            if ($taken) {
                $fail($message);
            }
        };
    }
}
