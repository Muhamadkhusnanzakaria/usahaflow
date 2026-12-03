<?php

namespace App\Http\Requests;

use App\Models\Sale;
use App\Support\Money;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    /**
     * Money and quantities are validated as decimal literals so bcmath never
     * receives float artifacts. Prices come from the product catalog, not from
     * the client, so only the quantity is accepted per line.
     */
    public const QUANTITY_PATTERN = '/^\d+(\.\d{1,3})?$/';

    public const TAX_PATTERN = '/^\d{1,3}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Sale::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(WorkspaceContext::class)->id();

        return [
            'client_id' => [
                'nullable',
                'integer',
                Rule::exists('clients', 'id')->where('workspace_id', $workspaceId),
            ],
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'tax_rate' => [
                'nullable',
                'string',
                'regex:'.self::TAX_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Money::compare((string) $value, '100', 2) > 0) {
                        $fail('tarif pajak tidak boleh melebihi 100%.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where('workspace_id', $workspaceId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'items.*.quantity' => [
                'required',
                'string',
                'regex:'.self::QUANTITY_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Money::isZero((string) $value, 3)) {
                        $fail('jumlah harus lebih dari nol.');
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
            'client_id.exists' => 'Klien tidak ditemukan di workspace ini.',
            'sale_date.before_or_equal' => 'Tanggal penjualan tidak boleh di masa depan.',
            'tax_rate.regex' => 'tarif pajak harus angka 0 sampai 100 dengan maksimal 2 desimal.',
            'items.required' => 'Tambahkan minimal satu item penjualan.',
            'items.min' => 'Tambahkan minimal satu item penjualan.',
            'items.*.product_id.required' => 'Pilih produk atau jasa untuk setiap item.',
            'items.*.product_id.distinct' => 'Produk yang sama tidak boleh dipilih dua kali dalam satu penjualan.',
            'items.*.product_id.exists' => 'Produk tidak ditemukan, nonaktif, atau bukan milik workspace ini.',
            'items.*.quantity.regex' => 'jumlah harus angka positif dengan maksimal 3 desimal.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['client_id', 'tax_rate', 'notes'] as $key) {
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
