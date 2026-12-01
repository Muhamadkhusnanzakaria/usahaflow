<?php

namespace Database\Seeders;

use App\Actions\StartWorkspaceSubscription;
use App\Models\Plan;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Sync plan definitions from config/billing.php and make sure every
     * workspace has a subscription.
     */
    public function run(): void
    {
        foreach (config('billing.plans', []) as $code => $definition) {
            Plan::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'price_monthly' => $definition['price_monthly'] ?? 0,
                    'price_yearly' => $definition['price_yearly'] ?? 0,
                    'currency' => config('billing.currency', 'IDR'),
                    'limits' => $definition['limits'] ?? [],
                    'features' => $definition['features'] ?? [],
                    'is_active' => (bool) ($definition['is_active'] ?? true),
                    'sort_order' => (int) ($definition['sort_order'] ?? 0),
                ],
            );
        }

        $startSubscription = app(StartWorkspaceSubscription::class);

        Workspace::query()->each(
            fn (Workspace $workspace) => $startSubscription->handle($workspace),
        );
    }
}
