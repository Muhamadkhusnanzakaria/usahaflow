<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'description',
    'price_monthly',
    'price_yearly',
    'currency',
    'limits',
    'features',
    'is_active',
    'sort_order',
])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'limits' => 'array',
        'features' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * @param  Builder<Plan>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return HasMany<WorkspaceSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(WorkspaceSubscription::class);
    }

    /**
     * Return the numeric ceiling for a limit key. A missing key or a null
     * value means unlimited.
     */
    public function limit(string $key): ?int
    {
        $limits = $this->limits ?? [];

        if (! array_key_exists($key, $limits) || $limits[$key] === null) {
            return null;
        }

        return (int) $limits[$key];
    }

    public function isUnlimited(string $key): bool
    {
        return $this->limit($key) === null;
    }

    public function priceFor(BillingCycle $cycle): string
    {
        return (string) match ($cycle) {
            BillingCycle::Monthly => $this->price_monthly,
            BillingCycle::Yearly => $this->price_yearly,
        };
    }

    public function isFree(): bool
    {
        return $this->code === config('billing.free_plan_code', 'free');
    }
}
