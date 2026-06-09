<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class CadastroExternoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nome,
        public string $cargo,
        public string $municipio,
        public string $uf,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirmação de solicitação de emissão de carteira',
        );
    }

    /**
     * Envia via API do Brevo (Sendinblue).
     * Lê a view Blade, injeta variáveis e embute a imagem como CID.
     */
    public function sendViaBrevo(string $toEmail, ?string $toName = null): void
    {
        $html = view('emails.cadastroexterno', [
            'nome' => $this->nome,
            'cargo' => $this->cargo,
            'municipio' => $this->municipio,
            'uf' => $this->uf,
            'actionUrl' => config('services.notification_portal_url'),
            'appName' => config('app.name'),
        ])->render();

        $text = "Olá,\n\n"
            ."Recebemos sua solicitação de emissão de carteira para: {$this->nome}, {$this->cargo} do Município de {$this->municipio}/{$this->uf}.\n\n"
            .'Acompanhe em: '.config('services.notification_portal_url')."\n\n"
            .config('app.name');

        $payload = [
            'sender' => [
                'email' => config('services.brevo.sender_email'),
                'name' => config('services.brevo.sender_name', config('app.name')),
            ],
            'to' => [['email' => $toEmail, 'name' => $toName ?? $this->nome]],
            'subject' => 'Confirmação de solicitação de emissão de carteira',
            'htmlContent' => $html,
            'textContent' => $text,
        ];

        $resp = Http::withHeaders([
            'api-key' => config('services.brevo.key'),
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ])->post(rtrim(config('services.brevo.url', 'https://api.brevo.com/v3'), '/').'/smtp/email', $payload);

        if (! $resp->successful()) {
            throw new \RuntimeException('Falha ao enviar e-mail transacional.');
        }
    }
}
