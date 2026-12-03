<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            && ($this->user()?->can('adjustStock', $product) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(StockMovementType::class)],
            'quantity' => [
                'required',
                'string',
                'regex:/^-?\d+(\.\d{1,3})?$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Money::isZero((string) $value, 3)) {
                        $fail('jumlah tidak boleh nol.');
                    }
                },
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('note');

        if (is_string($note) && trim($note) === '') {
            $this->merge(['note' => null]);
        }
    }
}
