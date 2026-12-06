<?php

namespace App\Http\Requests\Messaging;

use App\Models\Conversation;
use App\Services\MessageAttachmentService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create a group conversation. Member eligibility (exists, verified, accepts messages from the creator)
 * is checked by App\Services\GroupChatService.
 */
class StoreGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createGroup', Conversation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $max = (int) config('demoverse.messaging.group_max_members', 32);

        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', ...MessageAttachmentService::imageRules()],
            'member_ids' => ['required', 'array', 'min:1', 'max:'.($max - 1)],
            'member_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $max = (int) config('demoverse.messaging.group_max_members', 32);

        return [
            'name.required' => 'Give your group a name.',
            'name.max' => 'Group names can be up to 80 characters.',
            'description.max' => 'Descriptions can be up to 500 characters.',
            'member_ids.required' => 'Choose at least one person.',
            'member_ids.min' => 'Choose at least one person.',
            'member_ids.max' => "Groups can have up to {$max} members, including you.",
            'member_ids.*.distinct' => 'Each person can only be added once.',
            'avatar.image' => 'Please choose an image file (JPG, PNG, WebP or GIF).',
            'avatar.mimes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'avatar.mimetypes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'avatar.max' => 'That image is too large.',
        ];
    }
}
