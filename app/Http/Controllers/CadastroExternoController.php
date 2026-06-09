<?php

namespace App\Http\Controllers;

use App\DTOs\CadastroExterno\AcceptDTO;
use App\DTOs\CadastroExterno\DestroyDTO;
use App\DTOs\CadastroExterno\IndexDTO;
use App\DTOs\CadastroExterno\ShowByIdDTO;
use App\DTOs\CadastroExterno\ShowDTO;
use App\DTOs\CadastroExterno\StoreDTO;
use App\DTOs\CadastroExterno\UpdateDTO;
use App\Http\Requests\CadastroExterno\AcceptRequest;
use App\Http\Requests\CadastroExterno\DestroyRequest;
use App\Http\Requests\CadastroExterno\IndexRequest;
use App\Http\Requests\CadastroExterno\ShowByIdRequest;
use App\Http\Requests\CadastroExterno\ShowRequest;
use App\Http\Requests\CadastroExterno\StoreRequest;
use App\Http\Requests\CadastroExterno\UpdateRequest;
use App\Http\Resources\CadastroExterno\AcceptResource;
use App\Http\Resources\CadastroExterno\DeleteResource;
use App\Http\Resources\CadastroExterno\IndexResource;
use App\Http\Resources\CadastroExterno\ShowResource;
use App\Http\Resources\CadastroExterno\StoreResource;
use App\Http\Resources\CadastroExterno\UpdateResource;
use App\Services\CadastroExternoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Orquestra o cadastro externo, da solicitação pública à aprovação.
 */
class CadastroExternoController extends Controller
{
    /**
     * Lista solicitações não excluídas com paginação e filtro de status.
     */
    public function index(IndexRequest $request, CadastroExternoService $service): JsonResponse
    {
        $dto = IndexDTO::fromRequest($request);
        $paginator = $service->index($dto);

        return IndexResource::collection($paginator->items())
            ->additional([
                'success' => true,
                'message' => 'Registros retornados com sucesso.',
                'meta' => [
                    'page' => $paginator->currentPage(),
                    'perPage' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'lastPage' => $paginator->lastPage(),
                ],
            ])->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Registra uma solicitação externa e seus arquivos.
     */
    public function store(StoreRequest $request, CadastroExternoService $service): JsonResponse
    {
        $dto = StoreDTO::fromRequest($request);

        try {
            $result = $service->store($dto);

            return (new StoreResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Cadastro realizado com sucesso',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : Response::HTTP_BAD_REQUEST;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Exibe uma solicitação não excluída pelo CPF.
     */
    public function show(ShowRequest $request, CadastroExternoService $service): JsonResponse
    {
        $dto = ShowDTO::fromRequest($request);

        try {
            $result = $service->show($dto);

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cadastro não encontrado.',
                ], Response::HTTP_NOT_FOUND);
            }

            return (new ShowResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Cadastro encontrado com sucesso.',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Exibe uma solicitação não excluída pelo ID.
     */
    public function showById(
        ShowByIdRequest $request,
        CadastroExternoService $service
    ): JsonResponse {
        $dto = ShowByIdDTO::fromRequest($request);

        try {
            $result = $service->showById($dto);

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cadastro não encontrado.',
                ], Response::HTTP_NOT_FOUND);
            }

            return (new ShowResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Cadastro encontrado com sucesso.',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Atualiza parcialmente uma solicitação e substitui arquivos quando enviados.
     */
    public function update(
        UpdateRequest $request,
        CadastroExternoService $service
    ): JsonResponse {
        $dto = UpdateDTO::fromRequest($request);

        try {
            $result = $service->update($dto);

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cadastro não encontrado para o CPF informado.',
                ], Response::HTTP_NOT_FOUND);
            }

            return (new UpdateResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Cadastro atualizado com sucesso.',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : Response::HTTP_BAD_REQUEST;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Marca uma solicitação como excluída sem remover seus dados.
     */
    public function destroy(
        DestroyRequest $request,
        CadastroExternoService $service
    ): JsonResponse {
        $dto = DestroyDTO::fromRequest($request);

        try {
            $result = $service->destroyById($dto);

            if ($result === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Registro não encontrado.',
                ], Response::HTTP_NOT_FOUND);
            }

            return (new DeleteResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Registro excluído com sucesso.',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Aprova a solicitação e sincroniza pessoa, carteirinha, status e anexos.
     */
    public function accept(
        AcceptRequest $request,
        CadastroExternoService $service
    ): JsonResponse {
        $dto = AcceptDTO::fromRequest($request);

        try {
            $result = $service->accept($dto);

            return (new AcceptResource($result))
                ->additional([
                    'success' => true,
                    'message' => 'Carteirinha salva com sucesso',
                ])->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400) ? $e->getCode() : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }
}
