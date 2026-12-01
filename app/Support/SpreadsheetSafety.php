<?php

namespace App\Support;

class SpreadsheetSafety
{
    /**
     * Cegah CSV/Excel Formula Injection (DDE) dengan menambahkan prefix apostrof (')
     * pada string yang diawali karakter pemicu formula (=, +, -, @, tab, CR).
     */
    public static function escapeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || $value === '-') {
            return $value;
        }

        if (preg_match('/^[\t\r\s]*[=+\-@]/', $value) === 1
            || str_starts_with($value, "\t")
            || str_starts_with($value, "\r")) {
            return "'".$value;
        }

        return $value;
    }
}
