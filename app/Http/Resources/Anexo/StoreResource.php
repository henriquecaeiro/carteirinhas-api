<?php

namespace App\Http\Resources\Anexo;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da criação de um novo anexo.
 *
 * @property array{
 *   success: bool,
 *   message: string,
 * } $resource
 */
final class StoreResource extends JsonResource
{
    private bool $success;

    private string $message;

    /**
     * @param  bool  $success  status da operação
     * @param  string  $message  Mensagem de sucesso ou erro
     */
    public function __construct(bool $success, string $message)
    {
        parent::__construct(null);
        $this->success = $success;
        $this->message = $message;
    }

    /** {@inheritDoc} */
    public function toArray($request): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
        ];
    }

    /** factory de conveniência: caso de sucesso com uma mensagem padrão */
    public static function saved(): self
    {
        return new self(true, 'O anexo foi salvo com sucesso.');
    }

    /** factory de conveniência: caso de erro com a mensagem do erro */
    public static function error(string $message): self
    {
        return new self(false, $message);
    }
}
