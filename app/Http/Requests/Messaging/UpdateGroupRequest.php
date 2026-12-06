<?php

namespace App\Http\Requests\Messaging;

use App\Services\MessageAttachmentService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Edit a group's name, description and avatar (owners and admins only).
 */
class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $conversation = $this->route('conversation');

        // Non-members get a 404, so group ids cannot be probed.
        abort_unless($this->user()?->can('view', $conversation) && $conversation->isGroup(), 404);

        return $this->user()->can('update', $conversation);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', ...MessageAttachmentService::imageRules()],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return (new StoreGroupRequest)->messages();
    }
}
