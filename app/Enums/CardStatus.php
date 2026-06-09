<?php

namespace App\Enums;

enum CardStatus: string
{
    case NEW_REQUEST = 'Nova Solicitação';
    case EXTERNAL_REQUEST = 'Solicitação Externa';
    case COMPLETED = 'Concluído';
    case PENDING = 'Pendente';
    case PRINTED = 'Impresso';
    case BLOCKED = 'Bloqueado';
    case NON_CONTRIBUTOR = 'Não Contribuinte';
    case NOT_FILLED = 'Não Preenchido';
    case REJECTED = 'Recusado';

    /**
     * @return array<int, string>
     */
    public static function seedValues(): array
    {
        return [
            self::NEW_REQUEST->value,
            self::COMPLETED->value,
            self::PENDING->value,
            self::PRINTED->value,
            self::BLOCKED->value,
            self::NON_CONTRIBUTOR->value,
            self::NOT_FILLED->value,
        ];
    }
}
