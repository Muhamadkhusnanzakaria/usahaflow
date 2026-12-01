<?php

namespace App\Http\Requests;

use App\Enums\WorkspaceRole;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkspaceMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app(WorkspaceContext::class);
        $workspace = $context->current();

        return $workspace !== null
            && $context->role() === WorkspaceRole::Owner
            && $this->user()?->can('update', $workspace) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in([
                WorkspaceRole::Admin->value,
                WorkspaceRole::Member->value,
            ])],
        ];
    }
}
