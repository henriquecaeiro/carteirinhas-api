<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Correção de dados necessária</title>
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                    style="max-width:620px;background:#ffffff;border-radius:10px;">
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 18px;font-size:22px;">Correção necessária</h1>
                            <p style="line-height:1.6;">Olá, {{ $nome }}.</p>
                            <p style="line-height:1.6;">
                                A solicitação precisa de ajustes nos dados informados antes de seguir para aprovação.
                                Após a atualização, ela retornará para análise.
                            </p>
                            @if ($actionUrl)
                                <p style="margin:24px 0;">
                                    <a href="{{ $actionUrl }}" style="color:#0f766e;font-weight:700;">Revisar solicitação</a>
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
