<?php

namespace App\Http\Requests;

use App\Models\PortfolioItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePortfolioItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PortfolioItem::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'image_upload_id' => ['required', 'string', 'max:64'],
            'created_on' => ['nullable', 'date', 'before_or_equal:today'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image_upload_id.required' => 'Upload an image of your artwork.',
            'image_upload_id.required_if' => 'Upload an image of your artwork.',
            'created_on.before_or_equal' => 'The creation date cannot be in the future.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'image_upload_id' => 'image',
            'created_on' => 'creation date',
        ];
    }
}
