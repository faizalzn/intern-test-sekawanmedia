<?php

if (! function_exists('angka')) {
    /**
     * Format angka gaya Indonesia: 1.234,5 (nol desimal di belakang dihapus). Null → "-".
     */
    function angka(int|float|string|null $value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        $formatted = number_format((float) $value, $decimals, ',', '.');

        return $decimals > 0 ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }
}
