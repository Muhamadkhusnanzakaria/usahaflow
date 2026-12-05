<?php

namespace App\Http\Requests;

use App\Models\Sale;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleReturnRequest extends FormRequest
{
    /**
     * Quantities are validated as decimal literals so bcmath never receives
     * float artifacts. Prices and costs are copied from the original sale.
     */
    public const QUANTITY_PATTERN = '/^\d+(\.\d{1,3})?$/';

    public function authorize(): bool
    {
        $sale = $this->route('sale');

        return $sale instanceof Sale
            && ($this->user()?->can('recordReturn', $sale) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sale = $this->route('sale');
        $saleId = $sale instanceof Sale ? $sale->getKey() : null;

        return [
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.sale_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('sale_items', 'id')->where('sale_id', $saleId),
            ],
            'items.*.quantity' => [
                'required',
                'string',
                'regex:'.self::QUANTITY_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Money::isZero((string) $value, 3)) {
                        $fail('jumlah retur harus lebih dari nol.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'return_date.required' => 'Tanggal retur wajib diisi.',
            'return_date.before_or_equal' => 'Tanggal retur tidak boleh di masa depan.',
            'items.required' => 'Pilih minimal satu item yang dikembalikan.',
            'items.min' => 'Pilih minimal satu item yang dikembalikan.',
            'items.*.sale_item_id.required' => 'Item penjualan tidak valid.',
            'items.*.sale_item_id.distinct' => 'Item yang sama tidak boleh dipilih dua kali.',
            'items.*.sale_item_id.exists' => 'Item bukan bagian dari penjualan ini.',
            'items.*.quantity.regex' => 'Jumlah retur harus angka positif dengan maksimal 3 desimal.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['reason', 'notes'] as $key) {
            $value = $this->input($key);

            if (is_string($value) && trim($value) === '') {
                $normalized[$key] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
