<?php

namespace App\Http\Requests;

use App\Enums\ClientType;
use App\Models\Client;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Client::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = app(WorkspaceContext::class)->id();

        return [
            'name' => ['required', 'string', 'max:120'],
            'client_type' => ['required', 'string', Rule::enum(ClientType::class)],
            'company_name' => ['nullable', 'string', 'max:120'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:190',
                Rule::unique('clients', 'email')->where('workspace_id', $workspaceId),
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalize(['email', 'phone', 'company_name', 'address', 'city', 'country', 'notes']);
    }

    /**
     * Lowercase the email and turn blank optional values into null.
     *
     * @param  list<string>  $keys
     */
    private function normalize(array $keys): void
    {
        $normalized = [];

        foreach ($keys as $key) {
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
