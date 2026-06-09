<?php

namespace App\Repositories;

use App\DTOs\Anexo\PublicDTO;
use App\Models\Anexos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Repositório para operações de persistência de anexos.
 *
 * Esta classe é responsável por interagir com a tabela `anexos` no banco de dados,
 * fornecendo métodos para inserir ou atualizar registros de fotos e termos
 * associados a uma carteirinha.
 */
final class AnexosRepository
{
    /**
     * Cria um novo anexo no banco
     *
     * @param  int  $carteirinhaId  O ID da carteirinha.
     * @param  string  $path  O caminho do arquivo do termo no storage.
     * @param  ?string  $descricao  a descricao do anexo.
     * @param  string  $nome  o nome do anexo.
     * @param  string  $tipo  o tipo do anexo.
     * @param  ?string  $userUuid  O UUID do usuário logado para auditoria (opcional).
     */
    public function createAnexo(
        int $carteirinhaId,
        string $path,
        string $nome,
        string $tipo,
        ?string $descricao = null,
        ?string $userUuid = null
    ): void {
        Anexos::create([
            'id_carteirinha' => $carteirinhaId,
            'caminho' => $path,
            'descricao' => $descricao,
            'nome' => $nome,
            'tipo' => $tipo,
            'id_usuario_logado' => $userUuid,
        ]);
    }

    /**
     * Insere ou atualiza o caminho de uma foto para uma carteirinha específica.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha.
     * @param  string  $path  O caminho do arquivo da foto no storage.
     * @param  ?string  $userUuid  O UUID do usuário logado para auditoria (opcional).
     */
    public function upsertPhoto(int $carteirinhaId, string $path, ?string $userUuid = null): void
    {
        DB::table('anexos')->updateOrInsert(
            ['id_carteirinha' => $carteirinhaId, 'tipo' => 'foto'],
            [
                'caminho' => $path,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Insere ou atualiza o caminho de um termo para uma carteirinha específica.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha.
     * @param  string  $path  O caminho do arquivo do termo no storage.
     * @param  ?string  $userUuid  O UUID do usuário logado para auditoria (opcional).
     */
    public function upsertTermo(int $carteirinhaId, string $path, ?string $userUuid = null): void
    {
        DB::table('anexos')->updateOrInsert(
            ['id_carteirinha' => $carteirinhaId, 'tipo' => 'termo'],
            [
                'caminho' => $path,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Retorna um registro ativo (não excluído) como array,
     * ou null se não encontrado.
     *
     * @return array<string,mixed>|null
     */
    public function findActiveById(int $id): ?array
    {
        $row = DB::table('anexos')
            ->where('id', $id)
            ->where(function ($q) {
                $q->whereNull('excluido')
                    ->orWhere('excluido', false);
            })
            ->first();

        return $row ? (array) $row : null;
    }

    /**
     * Verifica se um caminho existe no disco "public".
     */
    public function existsOnPublicDisk(string $path): bool
    {
        return Storage::disk('public')->exists($path);
    }

    /**
     * Constrói a URL pública (ex.: /storage/...) a partir de um caminho no disco.
     */
    public function publicUrlFromPath(string $path): string
    {
        // Inline comment (útil): asset() + Storage::url() garantem URL pública correta
        // respeitando config de filesystems e symlink /storage.
        return asset(Storage::url($path));
    }

    /**
     * Substitui o arquivo no disco público e atualiza o caminho no banco.
     *
     * Regras:
     * - Remove o arquivo antigo, quando existir.
     * - Armazena o novo em "files" no disco "public".
     * - Atualiza 'caminho' e auditoria.
     *
     * @return array<string,mixed> Registro já atualizado
     */
    public function replaceFile(
        int $id,
        UploadedFile $file,
        ?string $userUuid = null,
        string $disk = 'public',
        string $dir = 'files'
    ): array {
        // Obtém estado atual (para apagar arquivo antigo, se houver).
        $current = DB::table('anexos')->where('id', $id)->first();
        $oldPath = $current?->caminho ?? null;

        // Remove arquivo antigo do disco, se existir.
        if ($oldPath && Storage::disk($disk)->exists($oldPath)) {
            Storage::disk($disk)->delete($oldPath);
        }

        // Armazena novo arquivo (ex.: storage/app/public/files/xxx.ext).
        $newPath = $file->store($dir, $disk);

        // Atualiza linha no banco com novo caminho e auditoria.
        DB::table('anexos')
            ->where('id', $id)
            ->update([
                'caminho' => $newPath,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
            ]);

        // Retorna o registro atualizado.
        $updated = DB::table('anexos')->where('id', $id)->first();

        return (array) $updated;
    }

    /**
     * Realiza soft delete (marca 'excluido' = true) no registro informado.
     *
     * @return bool true quando houve update; false caso contrário
     */
    public function softDeleteById(int $id, ?string $userUuid = null): bool
    {
        $affected = DB::table('anexos')
            ->where('id', $id)
            ->update([
                'excluido' => true,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
            ]);

        return $affected > 0;
    }

    /**
     * Busca registro por ID (inclui registros excluídos).
     *
     * @return array<string,mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = DB::table('anexos')
            ->where('id', $id)
            ->first();

        return $row ? (array) $row : null;
    }

    /**
     * Monta a lista de caminhos **relativos** candidatos no "public/".
     *
     * Convenções do projeto:
     * - "storage/{folder}/{filename}"
     * - "storage/files/{folder}/{filename}" (fallback)
     *
     * @param  \App\DTOs\PublicDTO  $dto
     * @return array<int, string> Lista de caminhos relativos
     */
    public function relativeCandidates(PublicDTO $dto): array
    {
        return [
            "storage/{$dto->folder}/{$dto->filename}",
            "storage/files/{$dto->folder}/{$dto->filename}",
        ];
    }

    /**
     * Transforma relativos em **absolutos** usando public_path().
     *
     * @return array<int, string> Lista de caminhos absolutos
     */
    public function candidatePaths(PublicDTO $dto): array
    {
        return array_map(
            static fn (string $rel) => public_path($rel),
            $this->relativeCandidates($dto)
        );
    }

    /**
     * Retorna o **primeiro** caminho que existir no filesystem.
     *
     * @param  array<int, string>  $absolutePaths  Caminhos absolutos
     * @return string|null Caminho existente ou null se nenhum existir
     */
    public function firstExistingPath(array $absolutePaths): ?string
    {
        foreach ($absolutePaths as $path) {
            if (is_string($path) && $path !== '' && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
