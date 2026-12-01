<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use Database\Factories\WorkspaceSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'workspace_id',
    'plan_id',
    'status',
    'billing_cycle',
    'trial_ends_at',
    'current_period_start',
    'current_period_end',
    'canceled_at',
])]
class WorkspaceSubscription extends Model
{
    /** @use HasFactory<WorkspaceSubscriptionFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => SubscriptionStatus::class,
        'billing_cycle' => BillingCycle::class,
        'trial_ends_at' => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<PlatformInvoice, $this>
     */
    public function platformInvoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class, 'subscription_id');
    }

    /**
     * @param  Builder<WorkspaceSubscription>  $query
     */
    public function scopeAccessGranting(Builder $query): void
    {
        $query->whereIn('status', array_map(
            fn (SubscriptionStatus $status): string => $status->value,
            SubscriptionStatus::accessGranting(),
        ));
    }

    /**
     * The moment this subscription stops granting access: the trial end for a
     * trial, otherwise the paid period end. Null means open-ended.
     */
    public function endsAt(): ?Carbon
    {
        return $this->status === SubscriptionStatus::Trialing
            ? $this->trial_ends_at
            : $this->current_period_end;
    }

    public function isTrialing(): bool
    {
        return $this->status === SubscriptionStatus::Trialing
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function grantsAccess(): bool
    {
        if (! $this->status->grantsAccess()) {
            return false;
        }

        return $this->endsAt()?->isPast() !== true;
    }

    public function isExpired(): bool
    {
        return $this->grantsAccess() === false
            && in_array($this->status, [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue], true);
    }

    public function daysRemaining(): ?int
    {
        $endsAt = $this->endsAt();

        if ($endsAt === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInDays($endsAt, false)));
    }

    public function periodLabel(): string
    {
        if ($this->status === SubscriptionStatus::Trialing) {
            return 'Masa coba berakhir '.($this->trial_ends_at?->translatedFormat('d M Y') ?? '—');
        }

        if ($this->current_period_end === null) {
            return 'Tanpa batas waktu';
        }

        return 'Periode berakhir '.$this->current_period_end->translatedFormat('d M Y');
    }
}
