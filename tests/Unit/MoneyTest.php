<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_addition_and_subtraction_are_exact_with_two_decimal_scale(): void
    {
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('0.30', Money::add('0.1', '0.2'));
        $this->assertSame('0.20', Money::sub('1.20', '1.00'));
        $this->assertSame('0.00', Money::sub('500.00', '500.00'));
        $this->assertSame('1999999.99', Money::add('999999.99', '1000000.00'));
    }

    public function test_multiplication_rounds_half_up_at_the_final_scale_only(): void
    {
        $this->assertSame('0.30', Money::mul('3', '0.1'));
        $this->assertSame('2.00', Money::mul('1.5', '1.3333'));
        $this->assertSame('166.67', Money::round('166.665'));
        $this->assertSame('166.66', Money::round('166.664'));
        $this->assertSame('1.01', Money::round('1.005'));
        $this->assertSame('0.01', Money::round('0.005'));
        $this->assertSame('-2.01', Money::round('-2.005'));
        $this->assertSame('0.00', Money::round('-0.001'));
    }

    public function test_percentage_uses_half_up_rounding(): void
    {
        $this->assertSame('110.00', Money::percent('1000.00', '11'));
        $this->assertSame('135802.47', Money::percent('1234567.89', '11'));
        $this->assertSame('50.03', Money::percent('100.05', '50'));
        $this->assertSame('0.00', Money::percent('999.99', '0'));
    }

    public function test_division_rounds_and_rejects_zero_divisor(): void
    {
        $this->assertSame('333.33', Money::divide('1000.00', '3'));

        $this->expectException(InvalidArgumentException::class);

        Money::divide('100.00', '0');
    }

    public function test_comparison_helpers_ignore_scale_differences(): void
    {
        $this->assertSame(0, Money::compare('100.00', '100'));
        $this->assertSame(1, Money::compare('100.01', '100.00'));
        $this->assertSame(-1, Money::compare('99.99', '100.00'));

        $this->assertTrue(Money::isZero('0.00'));
        $this->assertTrue(Money::isPositive('0.01'));
        $this->assertTrue(Money::isNegative('-0.01'));
        $this->assertFalse(Money::isPositive('0.00'));
    }

    public function test_trim_only_affects_display_and_keeps_integers(): void
    {
        $this->assertSame('1.2', Money::trim('1.200'));
        $this->assertSame('1.25', Money::trim('1.25'));
        $this->assertSame('1500', Money::trim('1500'));
        $this->assertSame('0', Money::trim('0.00'));
    }

    public function test_normalize_rejects_values_that_are_not_decimal_literals(): void
    {
        $this->assertSame('1500.50', Money::normalize('1500.50'));
        $this->assertSame('1500', Money::normalize(1500));
        $this->assertSame('1234.56780000', Money::normalize(1234.5678));

        foreach (['abc', '1,5', '1.234,56', '', '1.2.3', 'Rp 1000'] as $invalid) {
            try {
                Money::normalize($invalid);
                $this->fail('Expected InvalidArgumentException for '.var_export($invalid, true));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
