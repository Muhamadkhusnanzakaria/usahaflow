<?php

namespace App\Http\Requests;

use App\Enums\WorkspaceRole;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWorkspaceInvitationRequest extends FormRequest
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
            'email' => ['required', 'string', 'email', 'max:190'],
            'role' => ['required', 'string', Rule::in([
                WorkspaceRole::Admin->value,
                WorkspaceRole::Member->value,
            ])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $context = app(WorkspaceContext::class);
                $workspace = $context->current();
                $email = mb_strtolower(trim($this->string('email')->toString()));

                if ($workspace === null) {
                    return;
                }

                if ($workspace->members()->where('users.email', $email)->exists()) {
                    $validator->errors()->add('email', 'Email tersebut sudah menjadi anggota workspace ini.');

                    return;
                }

                $duplicate = $workspace->invitations()
                    ->pending()
                    ->where('email', $email)
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('email', 'Sudah ada undangan aktif untuk email tersebut.');
                }

                $limit = $context->entitlements()?->limit('members');

                if ($limit === null) {
                    return;
                }

                $occupiedSeats = $workspace->members()->count()
                    + $workspace->invitations()->pending()->count();

                if ($occupiedSeats >= $limit) {
                    $validator->errors()->add(
                        'email',
                        'Paket '.$context->entitlements()?->plan()->name.' hanya mendukung '.$limit.
                        ' anggota. Ajukan upgrade paket sebelum mengundang anggota baru.',
                    );
                }
            },
        ];
    }
}
