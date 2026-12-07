<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Formatação de valores para mostrar na interface (pt-PT).
 */
class Format
{
    /** Ex.: 1234.5 → "1 234,50 €" */
    public static function money(string|float|int|null $value): string
    {
        return number_format((float) $value, 2, ',', ' ').' €';
    }

    /** Ex.: 2026-12-07 → "07/12/2026"; null → "—" */
    public static function date(?DateTimeInterface $date): string
    {
        return $date ? $date->format('d/m/Y') : '—';
    }
}
