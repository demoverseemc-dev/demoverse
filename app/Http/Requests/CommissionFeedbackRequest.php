<?php

namespace App\Http\Requests;

use App\Models\CommissionRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the client's private experience feedback on a completed commission.
 */
class CommissionFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CommissionRequest $commissionRequest */
        $commissionRequest = $this->route('commissionRequest');

        abort_unless($commissionRequest->involves($this->user()), 404);

        return $this->user()->can('leaveFeedback', $commissionRequest);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_rating' => ['required', 'integer', 'between:1,5'],
            'client_feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_rating.required' => 'Choose a rating from 1 to 5 stars.',
            'client_rating.between' => 'Choose a rating from 1 to 5 stars.',
        ];
    }
}
