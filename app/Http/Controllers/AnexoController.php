<?php

namespace App\Http\Controllers;

use App\DTOs\Anexo\DeleteDTO;
use App\DTOs\Anexo\PublicDTO;
use App\DTOs\Anexo\ShowDTO;
use App\DTOs\Anexo\StoreDTO;
use App\DTOs\Anexo\UpdateDTO;
use App\Http\Requests\Anexo\DeleteRequest;
use App\Http\Requests\Anexo\PublicRequest;
use App\Http\Requests\Anexo\ShowRequest;
use App\Http\Requests\Anexo\StoreRequest;
use App\Http\Requests\Anexo\UpdateRequest;
use App\Http\Resources\Anexo\DeleteResource;
use App\Http\Resources\Anexo\PublicResource;
use App\Http\Resources\Anexo\ShowResource;
use App\Http\Resources\Anexo\StoreResource;
use App\Http\Resources\Anexo\UpdateResource;
use App\Services\AnexoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AnexoController extends Controller
{
    /**
     * Cria um novo anexo:
     * - Salva o caminho do arquivo;
     * - Salva a descrição (opcional);
     * - Salva o nome do arquivo e;
     * - Salva o tipo arquivo (foto/anexo);
     *
     * @throws DomainException Quando não encontrado ou inválido (mapeado para 404+)
     */
    public function store(
        StoreRequest $request,
        AnexoService $service,
    ): JsonResponse {
        // 1) Request → DTO (tipado e normalizado)
        $dto = StoreDTO::fromRequest($request);

        try {
            $service->store($dto);

            return StoreResource::saved()
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);

        } catch (DomainException $e) {
            $status = (is_int($e->getCode()) && $e->getCode() >= 400)
                ? $e->getCode()
                : Response::HTTP_BAD_REQUEST;

            return StoreResource::error($e->getMessage())
                ->response()
                ->setStatusCode($status);

        } catch (Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Retorna a URL pública de um anexo.
     *
     * @param  ShowRequest  $request  Request validado (rotas, parâmetros, etc.)
     * @param  AnexoService  $service  Serviço de domínio para anexos
     *
     * @throws DomainException Quando não encontrado ou inválido (mapeado para 404+)
     */
    public function show(ShowRequest $request, AnexoService $service): JsonResponse
    {

        $validated = $request->validated();
        $id = $validated['id'];
        // Controller cria um DTO a partir do parâmetro de rota.
        $dto = ShowDTO::fromRoute($id);

        try {
            // Delegação total ao Service.
            $payload = $service->getPublicUrl($dto);

            // Resource padroniza o shape de saída; wrapper singular "item".
            return (new ShowResource($payload))
                ->additional([
                    'success' => true,
                    'message' => 'URL do anexo obtida com sucesso.',
                ])
                ->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\DomainException $e) {
            // Erros de negócio ou de busca (ex.: anexo inexistente ou excluído)
            $status = ($e->getCode() >= 400 && $e->getCode() <= 599)
                ? $e->getCode()
                : Response::HTTP_NOT_FOUND;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Arquivo não encontrado.',
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Atualiza o arquivo físico de um anexo existente.
     *
     * Observação: o ID vem do request validado e é encaminhado via DTO.
     *
     * @param  UpdateRequest  $request  Request com validação do arquivo e do id
     * @param  AnexoService  $service  Serviço de domínio para anexos
     *
     * @throws DomainException Erros de negócio (ex.: anexo não encontrado), mapeados para 4xx
     */
    public function update(UpdateRequest $request, AnexoService $service): JsonResponse
    {
        // Extrai dados já validados (inclui id e arquivo).
        $validated = $request->validated();

        // Cria o DTO com tipos fortes.
        $dto = UpdateDTO::fromValidated(
            id: (int) $validated['id'],
            file: $request->file('arquivo'),
            userUuid: $validated['user_uuid'] ?? null
        );

        try {
            // Orquestra a atualização via Service.
            $payload = $service->updateFile($dto);

            // Serializa a resposta com wrapper singular "item".
            return (new UpdateResource($payload))
                ->additional([
                    'success' => true,
                    'message' => 'Anexo atualizado com sucesso.',
                ])
                ->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\DomainException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() <= 599)
                ? $e->getCode()
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Exclusão lógica de um anexo (marca como excluído).
     *
     * Observação: o ID é obtido do request validado e encaminhado via DTO.
     *
     * @param  DeleteRequest  $request  Request validado (traz o id da rota)
     * @param  AnexoService  $service  Serviço de domínio para anexos
     *
     * @throws \DomainException Quando o anexo não é encontrado (mapeado para 404)
     */
    public function delete(DeleteRequest $request, AnexoService $service): JsonResponse
    {
        // Extrai dados já validados (inclui id).
        $validated = $request->validated();

        // Cria DTO com tipos fortes.
        $dto = DeleteDTO::fromValidated(
            id: (int) $validated['id'],
            userUuid: $validated['user_uuid'] ?? null
        );

        try {
            // Orquestra a exclusão via Service.
            $payload = $service->softDelete($dto);

            // Serializa resposta com wrapper singular "item".
            return (new DeleteResource($payload))
                ->additional([
                    'success' => true,
                    'message' => 'Anexo excluído com sucesso.',
                ])
                ->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (\DomainException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() <= 599)
                ? $e->getCode()
                : Response::HTTP_NOT_FOUND;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Anexo não encontrado.',
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }

    /**
     * Retorna metadados e URL pública de um arquivo do storage.
     *
     * Caso de uso:
     * - Servir informações de um arquivo em "public/storage" com base em {folder} e {filename}.
     * - Tenta caminhos alternativos conforme convenções do projeto.
     *
     * Observação:
     * - Controller fino: valida (Request) → cria DTO → delega ao Service → retorna Resource JSON.
     *
     * @param  PublicRequest  $request  Request validado com folder/filename
     * @param  AnexoService  $service  Serviço que resolve o caminho público
     *
     * @throws DomainException Quando o arquivo não é encontrado (mapeado para 404)
     */
    public function publicAnexo(PublicRequest $request, AnexoService $service): JsonResponse
    {
        // Dados já validados pelo FormRequest
        $validated = $request->validated();

        // DTO com sanitização de filename (basename)
        $dto = PublicDTO::fromRoute(
            folder: (string) $validated['folder'],
            filename: (string) $validated['filename']
        );

        try {
            // Resolve o caminho físico seguro (pode testar múltiplos candidatos)
            $path = $service->resolvePublicPath($dto);

            // Monta metadados para o Resource
            $relative = ltrim(str_replace(public_path(), '', $path), DIRECTORY_SEPARATOR);
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative); // normaliza separadores
            $url = asset($relative);
            $mime = @mime_content_type($path) ?: null;
            $size = @filesize($path) ?: null;

            return (new PublicResource([
                'folder' => $validated['folder'],
                'filename' => $validated['filename'],
                'url' => $url,
                'mime' => $mime,
                'size' => $size,
            ]))
                ->additional([
                    'success' => true,
                    'message' => 'Arquivo localizado.',
                ])
                ->response();

        } catch (DomainException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() <= 599)
                ? $e->getCode()
                : \Symfony\Component\HttpFoundation\Response::HTTP_NOT_FOUND;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Arquivo não encontrado',
            ], $status);

        } catch (\Throwable $e) {
            return $this->internalServerError($e);
        }
    }
}
