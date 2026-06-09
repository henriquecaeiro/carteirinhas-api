<?php

use Carbon\Carbon;

function normalizeDateToYmd(?string $value): ?string
{
    if (! $value) {
        return null;
    }

    // Alguns clientes enviam barras escapadas no JSON.
    $v = str_replace(['\/', '\\'], ['/', ''], $value);
    $v = trim($v);

    try {
        return Carbon::createFromFormat('d/m/Y', $v)->toDateString();
    } catch (\Throwable) {
    }

    try {
        return Carbon::createFromFormat('Y-m-d', $v)->toDateString();
    } catch (\Throwable) {
    }

    throw new \InvalidArgumentException("Data inválida: {$value}");
}
