<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\PlatformInvoiceStatus;
use Database\Factories\PlatformInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id',
    'subscription_id',
    'number',
    'status',
    'issue_date',
    'due_date',
    'period_start',
    'period_end',
    'amount',
    'currency',
    'notes',
    'paid_at',
    'created_by',
])]
class PlatformInvoice extends Model
{
    /** @use HasFactory<PlatformInvoiceFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => PlatformInvoiceStatus::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<WorkspaceSubscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(WorkspaceSubscription::class, 'subscription_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPaid(): bool
    {
        return $this->status === PlatformInvoiceStatus::Paid;
    }

    public function periodLabel(): string
    {
        if ($this->period_start === null && $this->period_end === null) {
            return '—';
        }

        return collect([$this->period_start, $this->period_end])
            ->filter()
            ->map(fn ($date): string => $date->translatedFormat('d M Y'))
            ->implode(' – ');
    }

    public function cycleLabel(): string
    {
        if ($this->period_start === null || $this->period_end === null) {
            return '—';
        }

        $months = $this->period_start->diffInMonths($this->period_end);

        return $months >= 11 ? BillingCycle::Yearly->label() : BillingCycle::Monthly->label();
    }
}
