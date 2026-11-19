<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * Money strings are validated as explicit decimal literals so bcmath never
     * receives float artifacts, and quantity allows up to 3 decimals.
     */
    public const MONEY_PATTERN = '/^\d+(\.\d{1,2})?$/';

    public const QUANTITY_PATTERN = '/^\d+(\.\d{1,3})?$/';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Invoice::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(WorkspaceContext::class)->id();

        return [
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where('workspace_id', $workspaceId),
            ],
            'tax_rate' => ['nullable', 'string', 'regex:/^(100|\d{1,2})(\.\d{1,2})?$/'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:190'],
            'items.*.quantity' => ['required', 'string', 'regex:'.self::QUANTITY_PATTERN, 'gt:0'],
            'items.*.unit_price' => ['required', 'string', 'regex:'.self::MONEY_PATTERN, 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.min' => 'invoice harus memiliki minimal satu item.',
            'client_id.exists' => 'klien harus berasal dari workspace ini.',
            'tax_rate.regex' => 'tax rate harus berupa angka antara 0 dan 100.',
            'items.*.quantity.regex' => 'jumlah harus angka desimal positif (maksimal 3 angka di belakang koma).',
            'items.*.unit_price.regex' => 'harga satuan harus angka desimal positif (maksimal 2 angka di belakang koma).',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['tax_rate', 'due_date', 'notes'] as $key) {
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
