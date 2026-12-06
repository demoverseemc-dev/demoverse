<?php

namespace App\Http\Requests\Projects;

use App\Services\UploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Step 1 of the two-step image upload (see App\Services\UploadService).
 */
class StoreUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => UploadService::imageRules(),
            'kind' => ['required', 'string', Rule::in(array_keys(config('demoverse.uploads.kinds')))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.image' => 'Please choose an image file (JPG, PNG, WebP or GIF).',
            'file.mimes' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'file.max' => 'That image is too large. The limit is '.round(config('demoverse.uploads.max_kb') / 1024).' MB.',
        ];
    }
}
