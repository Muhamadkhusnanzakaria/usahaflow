<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * A validated reporting window shared by the dashboard and reports page.
 *
 * Presets map to calendar boundaries; "all" has no bounds; "custom" requires a
 * valid, ordered pair of Y-m-d dates. Invalid input falls back to the default
 * preset so a malformed query string never produces an unstable report.
 */
final class ReportPeriod
{
    public const ThisMonth = 'this_month';

    public const LastMonth = 'last_month';

    public const Last30Days = 'last_30_days';

    public const ThisQuarter = 'this_quarter';

    public const ThisYear = 'this_year';

    public const All = 'all';

    public const Custom = 'custom';

    private function __construct(
        public readonly string $key,
        public readonly ?Carbon $from,
        public readonly ?Carbon $to,
    ) {}

    /**
     * Build a period from query parameters, falling back safely on bad input.
     */
    public static function fromRequest(Request $request, string $default = self::ThisMonth): self
    {
        $key = $request->query('period', $default);
        $key = is_string($key) ? $key : $default;

        if ($key === self::Custom) {
            $from = self::parseDate($request->query('from'));
            $to = self::parseDate($request->query('to'));

            if ($from !== null && $to !== null && $from->lessThanOrEqualTo($to)) {
                return new self(self::Custom, $from->startOfDay(), $to->endOfDay());
            }

            return self::preset($default);
        }

        return self::preset($key);
    }

    /**
     * Resolve a named preset in the current timezone.
     */
    public static function preset(string $key): self
    {
        $now = Carbon::now();

        return match ($key) {
            self::LastMonth => new self(
                self::LastMonth,
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ),
            self::Last30Days => new self(
                self::Last30Days,
                $now->copy()->subDays(29)->startOfDay(),
                $now->copy()->endOfDay(),
            ),
            self::ThisQuarter => new self(
                self::ThisQuarter,
                $now->copy()->startOfQuarter(),
                $now->copy()->endOfQuarter(),
            ),
            self::ThisYear => new self(
                self::ThisYear,
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear(),
            ),
            self::All => new self(self::All, null, null),
            default => new self(
                self::ThisMonth,
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ),
        };
    }

    /**
     * Preset keys and short labels used by the period filter component.
     *
     * @return array<string, string>
     */
    public static function presetOptions(): array
    {
        return [
            self::ThisMonth => 'Bulan ini',
            self::LastMonth => 'Bulan lalu',
            self::Last30Days => '30 hari',
            self::ThisQuarter => 'Kuartal ini',
            self::ThisYear => 'Tahun ini',
            self::All => 'Semua',
        ];
    }

    /**
     * Apply the window to a date column using inclusive calendar dates.
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public function applyTo(Builder $query, string $column): Builder
    {
        return $query
            ->when($this->from !== null, fn (Builder $builder) => $builder
                ->whereDate($column, '>=', $this->from->toDateString()))
            ->when($this->to !== null, fn (Builder $builder) => $builder
                ->whereDate($column, '<=', $this->to->toDateString()));
    }

    public function label(): string
    {
        $now = Carbon::now();

        return match ($this->key) {
            self::LastMonth => 'Bulan lalu · '.$now->copy()->subMonthNoOverflow()->translatedFormat('M Y'),
            self::Last30Days => '30 hari terakhir',
            self::ThisQuarter => 'Kuartal ini · Q'.$this->quarter(),
            self::ThisYear => 'Tahun ini · '.$now->format('Y'),
            self::All => 'Semua waktu',
            self::Custom => 'Rentang khusus',
            default => 'Bulan ini · '.$now->translatedFormat('M Y'),
        };
    }

    /**
     * Human-readable date range for headers and cards.
     */
    public function rangeLabel(): string
    {
        if ($this->from === null || $this->to === null) {
            return 'Semua waktu';
        }

        return $this->from->translatedFormat('d M Y').' – '.$this->to->translatedFormat('d M Y');
    }

    /**
     * Query array that preserves the active filter in generated links.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        if ($this->key === self::Custom && $this->from !== null && $this->to !== null) {
            return [
                'period' => self::Custom,
                'from' => $this->from->toDateString(),
                'to' => $this->to->toDateString(),
            ];
        }

        return ['period' => $this->key];
    }

    public function isAll(): bool
    {
        return $this->key === self::All;
    }

    public function isCustom(): bool
    {
        return $this->key === self::Custom;
    }

    private function quarter(): int
    {
        return (int) ceil(Carbon::now()->month / 3);
    }

    /**
     * Parse a strict Y-m-d value, rejecting overflowing dates such as 2026-02-31.
     */
    private static function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            return $date->format('Y-m-d') === $value ? $date : null;
        } catch (Throwable) {
            return null;
        }
    }
}
