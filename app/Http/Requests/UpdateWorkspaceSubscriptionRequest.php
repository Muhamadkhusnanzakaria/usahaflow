<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkspaceSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPlatformAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')],
            'billing_cycle' => ['required', 'string', Rule::enum(BillingCycle::class)],
            'period_end' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in([
                SubscriptionStatus::Active->value,
                SubscriptionStatus::Trialing->value,
                SubscriptionStatus::Canceled->value,
                SubscriptionStatus::Expired->value,
            ])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('period_end')) && trim($this->input('period_end')) === '') {
            $this->merge(['period_end' => null]);
        }
    }
}
