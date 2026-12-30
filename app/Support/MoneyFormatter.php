<?php

namespace App\Support;

use InvalidArgumentException;

class MoneyFormatter
{
    public static function parseBrl(string $value): int
    {
        $value = trim($value);
        if (! preg_match('/\A(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?\z/', $value)) {
            throw new InvalidArgumentException('Informe o valor no formato 1.234,56.');
        }

        [$whole, $fraction] = array_pad(explode(',', $value, 2), 2, '0');
        $whole = ltrim(str_replace('.', '', $whole), '0') ?: '0';
        $wholeCents = filter_var($whole, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => intdiv(PHP_INT_MAX, 100)]]);
        $fractionCents = (int) str_pad($fraction, 2, '0');

        if ($wholeCents === false || ($wholeCents === intdiv(PHP_INT_MAX, 100) && $fractionCents > PHP_INT_MAX % 100)) {
            throw new InvalidArgumentException('O valor excede o limite suportado.');
        }

        return ($wholeCents * 100) + $fractionCents;
    }

    public static function formatInput(int $cents): string
    {
        $absolute = abs($cents);
        $whole = (string) intdiv($absolute, 100);
        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);

        return ($cents < 0 ? '-' : '').$grouped.','.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function formatBrl(int $cents): string
    {
        $input = self::formatInput(abs($cents));

        return 'R$ '.($cents < 0 ? '-' : '').$input;
    }
}
