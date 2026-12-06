<?php

namespace App\Http\Requests;

use App\Enums\OfferingStatus;
use App\Models\CommissionOffering;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the create / edit commission offering form.
 * Prices arrive in whole currency units and are stored in cents by the controller.
 */
class CommissionOfferingRequest extends FormRequest
{
    /**
     * Currencies an offering can be priced in.
     *
     * @var array<string, string>
     */
    public const CURRENCIES = [
        'USD' => 'USD — US Dollar',
        'EUR' => 'EUR — Euro',
        'GBP' => 'GBP — British Pound',
        'PHP' => 'PHP — Philippine Peso',
        'JPY' => 'JPY — Japanese Yen',
    ];

    /**
     * Highest accepted price / budget in whole currency units.
     */
    public const MAX_PRICE = 1000000;

    public function authorize(): bool
    {
        $offering = $this->route('offering');

        return $offering instanceof CommissionOffering
            ? $this->user()->can('update', $offering)
            : $this->user()->can('create', CommissionOffering::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string', 'min:30', 'max:4000'],
            'sample_upload_id' => ['nullable', 'string', 'max:64'],
            'price_min' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PRICE],
            'price_max' => ['nullable', 'integer', 'gte:price_min', 'max:'.self::MAX_PRICE],
            'currency' => ['required', 'string', Rule::in(array_keys(self::CURRENCIES))],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:90'],
            'status' => ['required', Rule::enum(OfferingStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Choose a category for this offering.',
            'category_id.exists' => 'Choose a category from the list.',
            'price_min.required' => 'Enter a starting price.',
            'price_max.gte' => 'The maximum price must be at least the starting price.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'price_min' => 'starting price',
            'price_max' => 'maximum price',
            'delivery_days' => 'delivery estimate',
        ];
    }
}
