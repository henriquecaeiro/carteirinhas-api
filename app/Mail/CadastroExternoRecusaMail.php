<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class CadastroExternoRecusaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nome,
    ) {}

    public function envelope(): Envelope
    {
        // Deixe igual ao do payload abaixo
        return new Envelope(
            subject: 'Solicitação de Carteira – Necessária Correção de Dados',
        );
    }

    /**
     * Envia via API do Brevo (Sendinblue).
     */
    public function sendViaBrevo(string $toEmail, ?string $toName = null): void
    {
        $html = view('emails.cadastroexternorecusa', [
            'nome' => $this->nome,
            'actionUrl' => config('services.notification_portal_url'),
            'appName' => config('app.name'),
        ])->render();

        $link = config('services.notification_portal_url');

        // Somente texto (sem tags HTML)
        $text = "Prezado(a) {$this->nome},\n\n"
              ."Recebemos a sua solicitação, porém foi identificada uma inconsistência nos dados informados.\n\n"
              ."Para dar continuidade ao processo, solicitamos que realize as devidas correções.\n\n"
              ."Acesse o link para efetuar as edições necessárias:\n{$link}\n\n"
              ."Após a atualização, sua solicitação retornará para análise da equipe responsável.\n\n"
            ."Atenciosamente,\n".config('app.name');

        $payload = [
            'sender' => [
                'email' => config('services.brevo.sender_email'),
                'name' => config('services.brevo.sender_name', config('app.name')),
            ],
            'to' => [[
                'email' => $toEmail,
                'name' => $toName ?? $this->nome,
            ]],
            'subject' => 'Solicitação de Carteira – Necessária Correção de Dados',
            'htmlContent' => $html,
            'textContent' => $text,
        ];

        $resp = Http::withHeaders([
            'api-key' => config('services.brevo.key'),
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ])->post(
            rtrim(config('services.brevo.url', 'https://api.brevo.com/v3'), '/').'/smtp/email',
            $payload
        );

        if (! $resp->successful()) {
            throw new \RuntimeException('Falha ao enviar e-mail transacional.');
        }
    }
}
