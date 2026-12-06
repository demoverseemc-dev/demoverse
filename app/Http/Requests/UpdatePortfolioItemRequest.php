<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdatePortfolioItemRequest extends StorePortfolioItemRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('portfolioItem')) ?? false;
    }

    /**
     * The image is optional on update (keep the current one), but cannot be removed without a replacement.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'image_upload_id' => ['nullable', 'string', 'max:64', 'required_if:remove_image_upload_id,1'],
        ];
    }
}
