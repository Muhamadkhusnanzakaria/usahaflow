<?php

namespace App\Http\Requests;

use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('invoice')) ?? false;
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
            'items.*.quantity' => [
                'required', 'string',
                'regex:'.StoreInvoiceRequest::QUANTITY_PATTERN, 'gt:0',
            ],
            'items.*.unit_price' => [
                'required', 'string',
                'regex:'.StoreInvoiceRequest::MONEY_PATTERN, 'gt:0',
            ],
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
