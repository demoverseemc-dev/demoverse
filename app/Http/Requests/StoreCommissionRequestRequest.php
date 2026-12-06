<?php

namespace App\Http\Requests;

use App\Models\CommissionRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a client's commission request. The budget arrives in whole currency units.
 */
class StoreCommissionRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $offering = $this->route('offering');

        abort_unless($this->user()->can('view', $offering), 404);

        // Offerings of private or unverified artists are hidden everywhere (show returns 404), so they can't be requested either.
        abort_unless($offering->artist()->discoverable()->exists(), 404);

        return $this->user()->can('request', $offering);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'brief' => ['required', 'string', 'min:20', 'max:3000'],
            'budget' => ['nullable', 'integer', 'min:1', 'max:'.CommissionOfferingRequest::MAX_PRICE],
            'deadline' => ['nullable', 'date', 'after:today'],
            'options' => ['nullable', 'array'],
            'options.*' => ['string', 'distinct', Rule::in(array_keys(CommissionRequest::OPTIONS))],
            'acknowledge' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brief.min' => 'Describe what you need in at least :min characters.',
            'deadline.after' => 'Choose a deadline after today.',
            'options.*.in' => 'Choose options from the list.',
            'acknowledge.accepted' => 'Please confirm that payments are arranged directly with the artist.',
        ];
    }
}
