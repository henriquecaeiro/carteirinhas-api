<?php

namespace App\Support;

/**
 * Class Cpf
 *
 * @description Funções estáticas para normalizar/máscarar CPFs.
 *              Mantém a lógica de formatação isolada e reutilizável.
 */
final class Cpf
{
    /**
     * Remove todos os caracteres não numéricos de um documento.
     *
     * Regras:
     * - Se `$doc` for null/empty, retorna null.
     * - Se após limpar não houver dígitos, retorna null.
     *
     * @param  string|null  $doc  CPF com ou sem máscara (ex.: "000.000.000-00" ou "00000000000")
     * @return string|null Apenas dígitos (ex.: "00000000000") ou null
     */
    public static function unmask(?string $doc): ?string
    {
        if (! $doc) {
            return null;
        }

        // remove tudo que não é dígito; se vazio, retorna null
        return preg_replace('/\D/', '', $doc) ?: null;
    }

    /**
     * Aplica a máscara padrão de CPF (XXX.XXX.XXX-XX).
     *
     * Regras:
     * - Se existir um helper global `mask_cpf`, delega para ele (mantém consistência do projeto).
     * - Fallback: se após retirar máscara houver **exatos 11 dígitos**, aplica a máscara.
     * - Caso contrário, retorna o valor original sem alterações.
     *
     * @param  string  $digits  CPF em qualquer formato (com ou sem máscara)
     * @return string CPF mascarado se tiver 11 dígitos; caso contrário, retorna o original
     */
    public static function mask(string $digits): string
    {
        // Se o projeto já tiver um helper padronizado, delegue para manter consistência
        if (function_exists('mask_cpf')) {
            return mask_cpf($digits);
        }

        // Fallback simples: formata apenas se houver 11 dígitos
        $d = self::unmask($digits) ?? '';
        if (strlen($d) === 11) {
            return substr($d, 0, 3).'.'.
                   substr($d, 3, 3).'.'.
                   substr($d, 6, 3).'-'.
                   substr($d, 9, 2);
        }

        // Se não for um CPF válido (11 dígitos), preserva o valor original
        return $digits;
    }
}
