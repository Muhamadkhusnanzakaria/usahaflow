<?php

namespace App\Http\Requests;

use App\Models\Expense;

class UpdateExpenseRequest extends StoreExpenseRequest
{
    public function authorize(): bool
    {
        $expense = $this->route('expense');

        return $expense instanceof Expense
            && ($this->user()?->can('update', $expense) ?? false);
    }
}
