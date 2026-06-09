<?php

namespace App\Helpers;

final class CargosHelper
{
    // IDs oficiais
    public const PREFEITO = 3;

    public const VICE = 5;

    public const VEREADOR = 24;

    /** Mapa id => label */
    public static function labels(): array
    {
        return [
            self::PREFEITO => 'Prefeito(a)',
            self::VICE => 'Vice',
            self::VEREADOR => 'Vereador(a)',
        ];
    }

    /** Mapa de variações normalizadas => id */
    public static function labelMap(): array
    {
        return [
            'prefeito' => self::PREFEITO,
            'prefeito(a)' => self::PREFEITO,
            'vice' => self::VICE,
            'vereador' => self::VEREADOR,
            'vereador(a)' => self::VEREADOR,
        ];
    }

    public static function idFromLabel(string $label): ?int
    {
        $key = mb_strtolower(trim($label));

        return self::labelMap()[$key] ?? null;
    }

    public static function labelFromId(int $id): ?string
    {
        return self::labels()[$id] ?? null;
    }
}
