<?php
namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function format(int $cents): string
    {
        return '$'.number_format($cents / 100, 2, '.', ',');
    }

    public static function cents(string|int $value): int
    {
        $value = trim((string) $value);
        if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $value)) {
            throw new InvalidArgumentException('El precio debe ser un número positivo con hasta dos decimales.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
