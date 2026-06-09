<?php

namespace App\Exceptions;

use DomainException;

class ExternalApiException extends DomainException
{
    public static function forOperation(string $operation, int $upstreamStatus): self
    {
        report(new \RuntimeException(
            "Falha na API externa durante {$operation}. HTTP {$upstreamStatus}."
        ));

        return new self(
            'Não foi possível concluir a comunicação com o serviço externo.',
            502
        );
    }
}
