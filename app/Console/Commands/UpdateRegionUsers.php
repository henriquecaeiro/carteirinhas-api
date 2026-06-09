<?php

namespace App\Console\Commands;

use App\Models\Carteirinhas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class UpdateRegionUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'carteirinhas:update-region-users
                            {--missing-only=1 : Atualiza só registros sem uf_id/municipio_id} 
                            {--limit=0 : Limite de registros}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincroniza uf_id e municipio_id das carteirinhas a partir da API externa';

    /**
     * Função para inserir as uf´s e municípios no banco
     */
    public function handle(): int
    {
        $baseUrl = rtrim((string) config('services.people_api.base_url'), '/');
        $token = (string) config('services.people_api.token');

        if ($baseUrl === '' || $token === '') {
            $this->error('Configure PEOPLE_API_URL e PEOPLE_API_TOKEN antes de executar o comando.');

            return SymfonyCommand::FAILURE;
        }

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

        foreach ($cpfs as $cpf) {
            $masked = mask_cpf($cpf);

            $response = Http::withToken($token)
                ->timeout(15)
                ->retry(2, 200)
                ->get("{$baseUrl}/pessoas/carteira/filtros", ['cpf_cnpj' => $masked]);

            if (! $response->successful()) {
                $failed++;
                $bar->advance();

                continue;
            }

            $ufId = data_get($response->json(), 'data.0.estado.id');
            $municipioId = data_get($response->json(), 'data.0.municipio.id');

            if (! $ufId || ! $municipioId) {
                $failed++;
                $bar->advance();

                continue;
            }

            Carteirinhas::updateOrInsert(
                ['cpf' => $cpf],
                ['uf_id' => $ufId, 'municipio_id' => $municipioId]
            );
            $updated++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Atualizados: {$updated} | Falhas: {$failed} | Total: {$total}");

        return SymfonyCommand::SUCCESS;
    }
}
