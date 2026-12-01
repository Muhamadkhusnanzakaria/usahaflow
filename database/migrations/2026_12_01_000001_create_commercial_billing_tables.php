<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Commercial foundation: plans, one subscription per workspace, manual
     * platform invoices, and plan-change requests. Billing is intentionally
     * manual until a payment gateway is introduced.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_platform_admin')->default(false)->after('password')->index();
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->decimal('price_yearly', 12, 2)->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->json('limits');
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('workspace_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'current_period_end']);
        });

        Schema::create('platform_invoice_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('period', 6)->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('platform_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('workspace_subscriptions')->nullOnDelete();
            $table->string('number', 30)->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['status', 'due_date']);
        });

        Schema::create('subscription_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        $this->seedPlans();
        $this->backfillSubscriptions();
    }

    /**
     * Insert the plans defined in config/billing.php so a fresh deploy has a
     * working free plan without an extra manual seeding step.
     */
    private function seedPlans(): void
    {
        $now = now();

        foreach (config('billing.plans', []) as $code => $plan) {
            DB::table('plans')->insert([
                'code' => $code,
                'name' => $plan['name'],
                'description' => $plan['description'] ?? null,
                'price_monthly' => $plan['price_monthly'] ?? 0,
                'price_yearly' => $plan['price_yearly'] ?? 0,
                'currency' => config('billing.currency', 'IDR'),
                'limits' => json_encode($plan['limits'] ?? [], JSON_THROW_ON_ERROR),
                'features' => json_encode($plan['features'] ?? [], JSON_THROW_ON_ERROR),
                'is_active' => (bool) ($plan['is_active'] ?? true),
                'sort_order' => (int) ($plan['sort_order'] ?? 0),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Existing workspaces start on the free plan. New workspaces get a
     * subscription through App\Actions\ProvisionUserWorkspace.
     */
    private function backfillSubscriptions(): void
    {
        $freePlanId = DB::table('plans')
            ->where('code', config('billing.free_plan_code', 'free'))
            ->value('id');

        if ($freePlanId === null) {
            return;
        }

        $now = now();

        DB::table('workspaces')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($workspaces) use ($freePlanId, $now): void {
                $rows = [];

                foreach ($workspaces as $workspace) {
                    $rows[] = [
                        'workspace_id' => $workspace->id,
                        'plan_id' => $freePlanId,
                        'status' => 'active',
                        'billing_cycle' => 'monthly',
                        'current_period_start' => $now,
                        'current_period_end' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('workspace_subscriptions')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_requests');
        Schema::dropIfExists('platform_invoices');
        Schema::dropIfExists('platform_invoice_sequences');
        Schema::dropIfExists('workspace_subscriptions');
        Schema::dropIfExists('plans');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_platform_admin');
        });
    }
};
