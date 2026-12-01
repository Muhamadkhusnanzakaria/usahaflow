<?php

namespace App\Http\Requests;

use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkspaceSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workspace = app(WorkspaceContext::class)->current();

        return $workspace !== null
            && ($this->user()?->can('update', $workspace) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'billing_email' => ['nullable', 'string', 'email', 'max:190'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('billing_email')) && trim($this->input('billing_email')) === '') {
            $this->merge(['billing_email' => null]);
        }
    }
}
