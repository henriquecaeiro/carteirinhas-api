<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Confirmação de solicitação</title>
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                    style="max-width:620px;background:#ffffff;border-radius:10px;">
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 18px;font-size:22px;">Solicitação recebida</h1>
                            <p style="line-height:1.6;">Olá, {{ $nome }}.</p>
                            <p style="line-height:1.6;">
                                Recebemos a solicitação de emissão de carteira para
                                <strong>{{ $cargo }}</strong>, vinculada à entidade de
                                {{ $municipio }}/{{ $uf }}.
                            </p>
                            <p style="line-height:1.6;">
                                A solicitação seguirá para análise. Você poderá acompanhar o andamento pelo portal.
                            </p>
                            @if ($actionUrl)
                                <p style="margin:24px 0;">
                                    <a href="{{ $actionUrl }}" style="color:#0f766e;font-weight:700;">Acompanhar solicitação</a>
                                </p>
                            @endif
                            <p style="margin:28px 0 0;color:#6b7280;font-size:13px;">{{ $appName }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
