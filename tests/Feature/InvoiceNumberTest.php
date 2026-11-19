<?php

namespace Tests\Feature;

use App\Models\Workspace;
use App\Support\InvoiceNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_increment_per_workspace_with_zero_padded_sequence(): void
    {
        $workspace = Workspace::factory()->create();
        $date = Carbon::create(2026, 11, 5, 10, 0, 0);

        $first = DB::transaction(fn (): string => InvoiceNumberGenerator::next($workspace->id, $date));
        $second = DB::transaction(fn (): string => InvoiceNumberGenerator::next($workspace->id, $date));

        $this->assertSame('INV/202611/0001', $first);
        $this->assertSame('INV/202611/0002', $second);

        $this->assertDatabaseHas('invoice_sequences', [
            'workspace_id' => $workspace->id,
            'period' => '202611',
            'last_number' => 2,
        ]);
    }

    public function test_each_workspace_has_its_own_sequence_for_the_same_period(): void
    {
        $first = Workspace::factory()->create();
        $second = Workspace::factory()->create();
        $date = Carbon::create(2026, 11, 5, 10, 0, 0);

        $firstNumber = DB::transaction(fn (): string => InvoiceNumberGenerator::next($first->id, $date));
        $secondNumber = DB::transaction(fn (): string => InvoiceNumberGenerator::next($second->id, $date));

        $this->assertSame('INV/202611/0001', $firstNumber);
        $this->assertSame('INV/202611/0001', $secondNumber);
    }

    public function test_sequence_restarts_on_a_new_period(): void
    {
        $workspace = Workspace::factory()->create();

        $november = DB::transaction(fn (): string => InvoiceNumberGenerator::next($workspace->id, Carbon::create(2026, 11, 30)));
        $december = DB::transaction(fn (): string => InvoiceNumberGenerator::next($workspace->id, Carbon::create(2026, 12, 1)));

        $this->assertSame('INV/202611/0001', $november);
        $this->assertSame('INV/202612/0001', $december);
    }

    public function test_number_format_matches_the_documented_pattern(): void
    {
        $workspace = Workspace::factory()->create();

        $number = DB::transaction(fn (): string => InvoiceNumberGenerator::next($workspace->id, Carbon::create(2026, 3, 9)));

        $this->assertMatchesRegularExpression('#^INV/\d{6}/\d{4,}$#', $number);
        $this->assertSame('INV/202603/0001', $number);
    }
}
