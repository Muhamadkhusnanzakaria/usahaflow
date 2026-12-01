<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use App\Models\WorkspaceSubscription;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the effective plan for a workspace and enforces its limits. A
 * workspace without a usable subscription falls back to the free plan, which
 * keeps legacy and factory-created workspaces working.
 */
final class WorkspaceEntitlements
{
    private ?WorkspaceSubscription $subscription = null;

    private bool $subscriptionLoaded = false;

    private ?Plan $plan = null;

    public function __construct(private readonly Workspace $workspace) {}

    public static function for(Workspace $workspace): self
    {
        return new self($workspace);
    }

    public function subscription(): ?WorkspaceSubscription
    {
        if (! $this->subscriptionLoaded) {
            $this->subscription = $this->workspace
                ->subscription()
                ->with('plan')
                ->first();
            $this->subscriptionLoaded = true;
        }

        return $this->subscription;
    }

    public function plan(): Plan
    {
        if ($this->plan instanceof Plan) {
            return $this->plan;
        }

        $subscription = $this->subscription();

        if ($subscription?->grantsAccess() && $subscription->plan instanceof Plan) {
            return $this->plan = $subscription->plan;
        }

        return $this->plan = $this->freePlan();
    }

    public function isFree(): bool
    {
        return $this->plan()->isFree();
    }

    public function onTrial(): bool
    {
        return $this->subscription()?->isTrialing() ?? false;
    }

    public function trialEndsAt(): ?Carbon
    {
        return $this->subscription()?->trial_ends_at;
    }

    public function limit(string $key): ?int
    {
        return $this->plan()->limit($key);
    }

    public function usage(string $key): int
    {
        return match ($key) {
            'clients' => $this->workspace->clients()->withoutGlobalScope(WorkspaceScope::class)->count(),
            'projects' => $this->workspace->projects()->withoutGlobalScope(WorkspaceScope::class)->count(),
            'invoices_per_month' => $this->workspace->invoices()
                ->withoutGlobalScope(WorkspaceScope::class)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'members' => $this->workspace->members()->count(),
            default => 0,
        };
    }

    public function remaining(string $key): ?int
    {
        $limit = $this->limit($key);

        return $limit === null ? null : max(0, $limit - $this->usage($key));
    }

    public function isWithinLimit(string $key): bool
    {
        $limit = $this->limit($key);

        return $limit === null || $this->usage($key) < $limit;
    }

    public function usagePercent(string $key): ?int
    {
        $limit = $this->limit($key);

        if ($limit === null) {
            return null;
        }

        if ($limit <= 0) {
            return 100;
        }

        return (int) min(100, round(($this->usage($key) / $limit) * 100));
    }

    public function limitLabel(string $key): string
    {
        $limit = $this->limit($key);

        return $limit === null ? 'Tanpa batas' : (string) $limit;
    }

    /**
     * @return list<array{key: string, label: string, icon: string, usage: int, limit: int|null, limit_label: string, remaining: int|null, percent: int|null}>
     */
    public function usageRows(): array
    {
        $definitions = [
            'clients' => ['label' => 'Klien', 'icon' => 'users'],
            'projects' => ['label' => 'Proyek', 'icon' => 'folder'],
            'invoices_per_month' => ['label' => 'Invoice bulan ini', 'icon' => 'receipt'],
            'members' => ['label' => 'Anggota tim', 'icon' => 'shield'],
        ];

        $rows = [];

        foreach ($definitions as $key => $definition) {
            $rows[] = [
                'key' => $key,
                'label' => $definition['label'],
                'icon' => $definition['icon'],
                'usage' => $this->usage($key),
                'limit' => $this->limit($key),
                'limit_label' => $this->limitLabel($key),
                'remaining' => $this->remaining($key),
                'percent' => $this->usagePercent($key),
            ];
        }

        return $rows;
    }

    /**
     * Throw a validation error when creating one more record would exceed the
     * workspace plan.
     */
    public function ensureWithinLimit(string $key): void
    {
        if ($this->isWithinLimit($key)) {
            return;
        }

        throw ValidationException::withMessages([
            'plan_limit' => $this->limitMessage($key),
        ]);
    }

    public function limitMessage(string $key): string
    {
        $subject = match ($key) {
            'clients' => 'klien',
            'projects' => 'proyek',
            'invoices_per_month' => 'invoice per bulan',
            'members' => 'anggota tim',
            default => 'data',
        };

        return sprintf(
            'Paket %s dibatasi %s %s. Ajukan upgrade ke Pro di halaman Langganan untuk menambah kapasitas.',
            $this->plan()->name,
            $this->limitLabel($key),
            $subject,
        );
    }

    private function freePlan(): Plan
    {
        return Plan::query()
            ->where('code', config('billing.free_plan_code', 'free'))
            ->firstOrFail();
    }
}
