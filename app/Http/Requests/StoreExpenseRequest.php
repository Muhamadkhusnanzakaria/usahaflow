<?php

namespace App\Http\Requests;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    /**
     * Money is validated as a decimal literal so bcmath never receives float
     * artifacts. The same rule is reused by the update request.
     */
    public const MONEY_PATTERN = '/^\d+(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user()?->can('create', Expense::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'description' => ['required', 'string', 'max:190'],
            'amount' => [
                'required',
                'string',
                'regex:'.self::MONEY_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    // The regex rule already reports malformed input; only run
                    // the decimal comparison once the value is a decimal literal.
                    if (is_string($value) && preg_match(self::MONEY_PATTERN, $value) === 1
                        && ! Money::isPositive($value)) {
                        $fail('jumlah pengeluaran harus lebih dari nol.');
                    }
                },
            ],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Pilih kategori pengeluaran.',
            'category.enum' => 'Kategori pengeluaran tidak dikenal.',
            'description.required' => 'Deskripsi pengeluaran wajib diisi.',
            'amount.required' => 'Jumlah pengeluaran wajib diisi.',
            'amount.regex' => 'jumlah harus angka positif dengan maksimal 2 desimal.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $notes = $this->input('notes');

        if (is_string($notes) && trim($notes) === '') {
            $this->merge(['notes' => null]);
        }
    }
}
