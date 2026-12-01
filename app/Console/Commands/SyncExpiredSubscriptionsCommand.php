<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\WorkspaceSubscription;
use Illuminate\Console\Command;

class SyncExpiredSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:sync';

    protected $description = 'Expire trials and paid periods that have ended';

    public function handle(): int
    {
        $trials = WorkspaceSubscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->update(['status' => SubscriptionStatus::Expired]);

        $periods = WorkspaceSubscription::query()
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::PastDue])
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->update(['status' => SubscriptionStatus::Expired]);

        $this->info("Langganan kedaluwarsa: {$trials} masa coba, {$periods} periode berbayar.");

        return self::SUCCESS;
    }
}
