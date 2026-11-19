<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Support\ReportPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportPeriodTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-18 10:30:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_presets_resolve_calendar_boundaries(): void
    {
        $month = ReportPeriod::preset(ReportPeriod::ThisMonth);

        $this->assertSame(ReportPeriod::ThisMonth, $month->key);
        $this->assertSame('2026-05-01 00:00:00', $month->from?->toDateTimeString());
        $this->assertSame('2026-05-31 23:59:59', $month->to?->toDateTimeString());

        $lastMonth = ReportPeriod::preset(ReportPeriod::LastMonth);

        $this->assertSame('2026-04-01 00:00:00', $lastMonth->from?->toDateTimeString());
        $this->assertSame('2026-04-30 23:59:59', $lastMonth->to?->toDateTimeString());

        $last30 = ReportPeriod::preset(ReportPeriod::Last30Days);

        $this->assertSame('2026-04-19 00:00:00', $last30->from?->toDateTimeString());
        $this->assertSame('2026-05-18 23:59:59', $last30->to?->toDateTimeString());

        $quarter = ReportPeriod::preset(ReportPeriod::ThisQuarter);

        $this->assertSame('2026-04-01 00:00:00', $quarter->from?->toDateTimeString());
        $this->assertSame('2026-06-30 23:59:59', $quarter->to?->toDateTimeString());

        $year = ReportPeriod::preset(ReportPeriod::ThisYear);

        $this->assertSame('2026-01-01 00:00:00', $year->from?->toDateTimeString());
        $this->assertSame('2026-12-31 23:59:59', $year->to?->toDateTimeString());

        $all = ReportPeriod::preset(ReportPeriod::All);

        $this->assertNull($all->from);
        $this->assertNull($all->to);
        $this->assertTrue($all->isAll());
    }

    public function test_custom_range_is_parsed_and_preserved_in_query_links(): void
    {
        $request = Request::create('/reports', 'GET', [
            'period' => ReportPeriod::Custom,
            'from' => '2026-01-05',
            'to' => '2026-02-10',
        ]);

        $period = ReportPeriod::fromRequest($request);

        $this->assertSame(ReportPeriod::Custom, $period->key);
        $this->assertTrue($period->isCustom());
        $this->assertSame('2026-01-05 00:00:00', $period->from?->toDateTimeString());
        $this->assertSame('2026-02-10 23:59:59', $period->to?->toDateTimeString());
        $this->assertSame([
            'period' => ReportPeriod::Custom,
            'from' => '2026-01-05',
            'to' => '2026-02-10',
        ], $period->query());
        $this->assertSame('05 Jan 2026 – 10 Feb 2026', $period->rangeLabel());
    }

    public function test_invalid_input_falls_back_to_the_default_period(): void
    {
        $invalidRequests = [
            ['period' => ReportPeriod::Custom],
            ['period' => ReportPeriod::Custom, 'from' => '2026-05-01'],
            ['period' => ReportPeriod::Custom, 'from' => '2026-02-31', 'to' => '2026-03-05'],
            ['period' => ReportPeriod::Custom, 'from' => '2026-05-10', 'to' => '2026-05-01'],
            ['period' => ReportPeriod::Custom, 'from' => '10/05/2026', 'to' => '2026-05-11'],
            ['period' => 'unknown-preset'],
            ['period' => ['nested']],
        ];

        foreach ($invalidRequests as $params) {
            $period = ReportPeriod::fromRequest(Request::create('/reports', 'GET', $params));

            $this->assertSame(ReportPeriod::ThisMonth, $period->key);
            $this->assertSame('2026-05-01 00:00:00', $period->from?->toDateTimeString());
            $this->assertSame('2026-05-31 23:59:59', $period->to?->toDateTimeString());
        }
    }

    public function test_apply_to_limits_a_query_to_the_period(): void
    {
        $period = ReportPeriod::preset(ReportPeriod::ThisMonth);
        $query = $period->applyTo(Payment::query(), 'paid_at');

        $this->assertStringContainsString('date(`paid_at`) >=', $query->toSql());
        $this->assertStringContainsString('date(`paid_at`) <=', $query->toSql());
        $this->assertContains('2026-05-01', $query->getBindings());
        $this->assertContains('2026-05-31', $query->getBindings());
    }
}
