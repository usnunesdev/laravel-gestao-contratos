<?php

namespace Tests\Unit;

use App\Support\MoneyFormatter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyFormatterTest extends TestCase
{
    public function test_parses_and_formats_brazilian_currency_without_floats(): void
    {
        $this->assertSame(1, MoneyFormatter::parseBrl('0,01'));
        $this->assertSame(123_456, MoneyFormatter::parseBrl('1.234,56'));
        $this->assertSame('1.234,56', MoneyFormatter::formatInput(123_456));
        $this->assertSame('R$ 1.234,56', MoneyFormatter::formatBrl(123_456));
        $this->assertSame(1_234_567_890, MoneyFormatter::parseBrl('12.345.678,90'));
    }

    public function test_rejects_ambiguous_and_negative_currency_values(): void
    {
        foreach (['1,234.56', '-1,00', '1,234', '1.23', ''] as $value) {
            try {
                MoneyFormatter::parseBrl($value);
                $this->fail('The value should not parse: '.$value);
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }
}
