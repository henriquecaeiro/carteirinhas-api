<?php

namespace App\Http\Controllers;

use App\DTOs\Carteirinha\BulkDTO;
use App\DTOs\Carteirinha\DestroyDTO;
use App\DTOs\Carteirinha\ExternaDTO;
use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\GetByUuidDTO;
use App\DTOs\Carteirinha\GetPhotoDTO;
use App\DTOs\Carteirinha\PaginationDTO;
use App\DTOs\Carteirinha\PrintDTO;
use App\DTOs\Carteirinha\ShowDTO;
use App\DTOs\Carteirinha\StoreDTO;
use App\DTOs\Carteirinha\UpdateDTO;
use App\Http\Requests\Carteirinha\BulkRequest;
use App\Http\Requests\Carteirinha\DestroyRequest;
use App\Http\Requests\Carteirinha\ExternaRequest;
use App\Http\Requests\Carteirinha\GetByUuidRequest;
use App\Http\Requests\Carteirinha\IndexRequest;
use App\Http\Requests\Carteirinha\PhotoRequest;
use App\Http\Requests\Carteirinha\PrintRequest;
use App\Http\Requests\Carteirinha\ShowRequest;
use App\Http\Requests\Carteirinha\StoreRequest;
use App\Http\Requests\Carteirinha\UpdateRequest;
use App\Http\Resources\Carteirinha\BulkCollection;
use App\Http\Resources\Carteirinha\DeleteResource;
use App\Http\Resources\Carteirinha\ExternaResource;
use App\Http\Resources\Carteirinha\IndexCollection;
use App\Http\Resources\Carteirinha\PhotoResource;
use App\Http\Resources\Carteirinha\PrintResource;
use App\Http\Resources\Carteirinha\ShowResource;
use App\Http\Resources\Carteirinha\StoreResource;
use App\Http\Resources\Carteirinha\UpdateResource;
use App\Services\CarteirinhaService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orquestra os casos de uso de carteirinhas e formata as respostas HTTP.
 */
class CarteirinhaController extends Controller
{
    /**
     * Lista carteirinhas combinando filtros locais e da API de pessoas.
     */
    public function index(
        IndexRequest $request,
        CarteirinhaService $service
    ): JsonResponse {
        $token = (string) $request->bearerToken();
        $filters = FilterDTO::fromQuery($request->query());
        $pagination = PaginationDTO::fromRequest($request);
        $userUuid = $request->input('user_uuid');
        $result = $service->index($filters, $pagination, $token, $userUuid);

        return (new IndexCollection($result->items()))
            ->additional([
                'success' => true,
                'message' => 'Usuários retornados com sucesso',
                'meta' => [
                    'page' => $result->currentPage,
                    'perPage' => $result->perPage,
                    'total' => $result->total,
                    'lastPage' => $result->lastPage,
                ],
            ])->response();
    }

    /**
     * Cria/atualiza a pessoa na API externa, ativa a carteira,
     * cria/atualiza a carteirinha local, registra status e salva foto.
     */
    public function store(StoreRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = StoreDTO::fromRequest($request);

        try {
            $result = $service->store($dto);

            return (new StoreResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Usuário salvo com sucesso',
                ])->response();

        } catch (\DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : 400;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Formato de data inválido (esperado d/m/Y).',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Detalhe de uma carteirinha por CPF (sem máscara) ou ID.
     *
     * @param  ShowRequest  $request  Dados já validados
     */
    public function show(ShowRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = ShowDTO::fromRequest($request);
        $item = $service->show($dto);

        return (new ShowResource($item))
            ->additional([
                'success' => true,
                'message' => 'Usuário encontrado com sucesso.',
            ])->response();
    }

    /**
     * Retorna a URL pública da foto associada ao CPF.
     */
    public function getPhoto(PhotoRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = GetPhotoDTO::fromRequest($request);
        $url = $service->getPhoto($dto);

        return (new PhotoResource(['url' => $url]))
            ->additional([
                'success' => true,
                'message' => 'Foto encontrada com sucesso.',
            ])->response();
    }

    /**
     * Retorna foto (URL) e emissao (dd/mm/aaaa) via CPF.
     */
    public function externa(ExternaRequest $request, string $cpf, CarteirinhaService $service): JsonResponse
    {
        $dto = ExternaDTO::fromRequest($request);

        try {
            $payload = $service->externa($dto);

            return (new ExternaResource($payload))
                ->additional([
                    'success' => true,
                    'message' => 'Carteirinha encontrada com sucesso.',
                ])->response();
        } catch (\DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : 400;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Lista em lote carteirinhas "impressas" da API externa,
     * filtrando por status local (ou "todos") e retornando com wrapper "items".
     */
    public function bulk(BulkRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = BulkDTO::fromRequest($request);
        $result = $service->bulk($dto);

        return (new BulkCollection($result->items))
            ->additional([
                'success' => true,
                'message' => 'Usuários encontrados com sucesso',
                'meta' => [
                    'page' => $result->currentPage,
                    'perPage' => $result->perPage,
                    'total' => $result->total,
                    'lastPage' => $result->lastPage,
                ],
            ])->response();
    }

    /**
     * Marca a carteirinha como "Impresso" (se ainda não estiver) para um CPF.
     */
    public function print(PrintRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = PrintDTO::fromRequest($request);

        try {
            $result = $service->print($dto);

            $message = $result['updated']
                ? 'Carteirinha atualizada para "Impresso" com sucesso.'
                : 'Carteirinha já estava marcada como "Impresso". Nenhuma alteração realizada.';

            return (new PrintResource($result))
                ->additional([
                    'success' => true,
                    'message' => $message,
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\DomainException $e) {
            $status = is_int($e->getCode()) && $e->getCode() >= 400 ? $e->getCode() : 400;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Atualiza os dados da pessoa/carteirinha (API externa + base local).
     */
    public function update(UpdateRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = UpdateDTO::fromRequest($request);

        try {
            $result = $service->update($dto);

            return (new UpdateResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Usuário atualizado com sucesso',
                ])->response();

        } catch (\DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : 400;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Retorna a pessoa e a carteirinha pelo UUID da API externa.
     */
    public function getByUuid(GetByUuidRequest $request, string $uuid, CarteirinhaService $service): JsonResponse
    {
        $dto = GetByUuidDTO::fromRequest($request, $uuid);
        $item = $service->getByUuid($dto);

        return (new ShowResource($item))
            ->additional([
                'success' => true,
                'message' => 'Usuário encontrado com sucesso',
            ])->response();
    }

    /**
     * Marca a carteirinha como excluída (soft delete: campo "excluido" = true).
     * Não remove dados físicos.
     */
    public function destroy(DestroyRequest $request, CarteirinhaService $service): JsonResponse
    {
        $dto = DestroyDTO::fromRequest($request);

        try {
            $result = $service->destroy($dto);

            $message = match (true) {
                ! $result['existed'] => 'Registro nao encontrado para o ID informado.',
                $result['alreadyExcluded'] => 'Registro já estava excluído. Nenhuma alteração realizada.',
                default => 'Registro excluído com sucesso.',
            };

            return (new DeleteResource($result))
                ->additional([
                    'success' => $result['existed'],
                    'message' => $message,
                ])->response()
                ->setStatusCode($result['existed'] ? Response::HTTP_OK : Response::HTTP_NOT_FOUND);

        } catch (\Throwable $e) {
            return $this->internalServerError($e, 'Erro ao excluir registro.');
        }
    }
}
