<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function cents(string $amount): int
    {
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Valor monetário inválido.');
        }[$whole,$fraction] = array_pad(explode('.', $amount), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format(int $cents): string
    {
        return 'R$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) intdiv($cents, 100)).','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
