<?php

if (! function_exists('unmask_cpf')) {
    /**
     * Remove mask from CPF (ex: 000.000.000-00 → 00000000000).
     */
    function unmask_cpf(string $cpf): string
    {
        return preg_replace('/[^0-9]/', '', $cpf);
    }
}

if (! function_exists('mask_cpf')) {
    /**
     * Apply CPF mask (ex: 00000000000 → 000.000.000-00).
     */
    function mask_cpf(string $cpf): string
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);

        if (strlen($cpf) !== 11) {
            return $cpf;
        }

        return substr($cpf, 0, 3).'.'.
            substr($cpf, 3, 3).'.'.
            substr($cpf, 6, 3).'-'.
            substr($cpf, 9, 2);
    }
}
