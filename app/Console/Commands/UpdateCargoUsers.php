<?php

namespace App\Console\Commands;

use App\Helpers\CargosHelper;
use App\Models\Carteirinhas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class UpdateCargoUsers extends Command
{
    protected $signature = 'carteirinhas:update-cargo-users';

    protected $description = 'Insere o id do cargo na tabela de carteirinhas';

    public function handle(): int
    {
        $baseUrl = rtrim((string) config('services.people_api.base_url'), '/').'/pessoas/carteira/filtros';
        $token = (string) config('services.people_api.token');

        if ($baseUrl === '/pessoas/carteira/filtros' || $token === '') {
            $this->error('Configure PEOPLE_API_URL e PEOPLE_API_TOKEN antes de executar o comando.');

            return SymfonyCommand::FAILURE;
        }

        // CPFs distintos e não nulos
        $cpfs = Carteirinhas::whereNotNull('cpf')->distinct()->pluck('cpf');
        $total = $cpfs->count();

        if ($total === 0) {
            $this->info('Nada a atualizar.');

            return SymfonyCommand::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%%');
        $bar->start();

        $updated = 0;
        $failed = 0;
        $unknown = 0;

        foreach ($cpfs as $cpf) {
            $masked = function_exists('mask_cpf') ? mask_cpf($cpf) : $cpf;

            $resp = Http::withToken($token)
                ->timeout(15)
                ->retry(2, 200)
                ->get($baseUrl, ['cpf_cnpj' => $masked]);

            if (! $resp->successful()) {
                $failed++;
                $bar->advance();

                continue;
            }

            $cargoLabel = (string) data_get($resp->json(), 'data.0.cargo', '');
            if ($cargoLabel === '') {
                $unknown++;
                $bar->advance();

                continue;
            }

            $cargoId = CargosHelper::idFromLabel($cargoLabel);
            if (! $cargoId) {
                // rótulo que não bate com o enum
                $this->warn("Cargo desconhecido para CPF {$cpf}: '{$cargoLabel}'");
                $unknown++;
                $bar->advance();

                continue;
            }

            // Atualiza (ou cria) registrando o cargo_id
            Carteirinhas::updateOrInsert(
                ['cpf' => $cpf],
                ['cargo_id' => $cargoId]
            );

            $updated++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Atualizados: {$updated} | Falhas HTTP: {$failed} | Cargos desconhecidos: {$unknown} | Total: {$total}");

        return SymfonyCommand::SUCCESS;
    }
}
