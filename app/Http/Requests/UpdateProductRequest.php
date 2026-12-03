<?php

namespace App\Http\Requests;

use App\Enums\ProductType;
use App\Models\Product;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public const MONEY_PATTERN = '/^\d+(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            && ($this->user()?->can('update', $product) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(WorkspaceContext::class)->id();
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:120'],
            'sku' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('products', 'sku')
                    ->where('workspace_id', $workspaceId)
                    ->ignore($product instanceof Product ? $product->getKey() : null),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'unit' => ['required', 'string', 'max:20'],
            'price' => ['required', 'string', 'regex:'.self::MONEY_PATTERN],
            'cost_price' => ['nullable', 'string', 'regex:'.self::MONEY_PATTERN],
            'track_stock' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU sudah dipakai produk lain di workspace ini.',
            'price.regex' => 'harga harus angka positif dengan maksimal 2 desimal.',
            'cost_price.regex' => 'harga modal harus angka positif dengan maksimal 2 desimal.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['sku', 'description', 'cost_price'] as $key) {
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
