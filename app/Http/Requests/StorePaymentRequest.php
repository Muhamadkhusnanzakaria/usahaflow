<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required', 'string',
                'regex:'.StoreInvoiceRequest::MONEY_PATTERN, 'gt:0',
            ],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.regex' => 'nominal pembayaran harus angka desimal positif.',
            'paid_at.before_or_equal' => 'tanggal bayar tidak boleh di masa depan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['reference', 'notes'] as $key) {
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
