<?php

namespace App\Http\Requests;

use App\Enums\CommissionRequestStatus;
use App\Models\CommissionRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a status change on a commission request.
 * People who are not part of the request get a 404 so its existence is not revealed.
 */
class UpdateCommissionRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CommissionRequest $commissionRequest */
        $commissionRequest = $this->route('commissionRequest');

        abort_unless($commissionRequest->involves($this->user()), 404);

        return $this->user()->can('update', $commissionRequest);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(CommissionRequestStatus::class)],
            'artist_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
