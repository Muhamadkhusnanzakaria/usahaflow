<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer
            && ($this->user()?->can('update', $customer) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(WorkspaceContext::class)->id();
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:190',
                Rule::unique('customers', 'email')
                    ->where('workspace_id', $workspaceId)
                    ->ignore($customer),
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['email', 'phone', 'notes'] as $key) {
            $value = $this->input($key);

            if (is_string($value) && trim($value) === '') {
                $normalized[$key] = null;

                continue;
            }

            if ($key === 'email' && is_string($value)) {
                $normalized[$key] = mb_strtolower(trim($value));
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
