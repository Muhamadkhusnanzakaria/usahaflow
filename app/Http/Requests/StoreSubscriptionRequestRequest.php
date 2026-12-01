<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionRequestStatus;
use App\Models\Plan;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSubscriptionRequestRequest extends FormRequest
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
            'requested_plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'billing_cycle' => ['required', 'string', Rule::enum(BillingCycle::class)],
            'note' => ['nullable', 'string', 'max:1000'],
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

                $workspace = app(WorkspaceContext::class)->current();
                $plan = Plan::query()->find($this->integer('requested_plan_id'));

                if ($workspace === null || $plan === null) {
                    return;
                }

                if (app(WorkspaceContext::class)->entitlements()?->plan()->is($plan)) {
                    $validator->errors()->add('requested_plan_id', 'Paket yang dipilih sama dengan paket aktif saat ini.');

                    return;
                }

                $hasPending = $workspace->subscriptionRequests()
                    ->where('status', SubscriptionRequestStatus::Pending)
                    ->exists();

                if ($hasPending) {
                    $validator->errors()->add(
                        'requested_plan_id',
                        'Masih ada permintaan yang menunggu tinjauan. Tunggu keputusan admin sebelum mengajukan lagi.',
                    );
                }
            },
        ];
    }
}
