<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Verifica tu correo</title>
</head>
<body style="margin:0; padding:0; background:#f3f5fa; font-family:'Segoe UI', Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:16px; overflow:hidden; max-width:100%;">
                    <tr>
                        <td style="background:#ff8c42; padding:24px 32px;">
                            <span style="color:#fff; font-size:20px; font-weight:700;">El Pirry</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="font-size:20px; color:#1f2430; margin:0 0 16px;">Hola {{ $nombre }},</h1>
                            <p style="font-size:14.5px; color:#4b5563; line-height:1.6; margin:0 0 24px;">
                                Usa este código para verificar tu correo. Es válido por {{ $minutos }} minutos.
                            </p>
                            <div style="text-align:center; margin:0 0 24px;">
                                <span style="display:inline-block; padding:14px 28px; background:#fff4ec; border:2px dashed #ff8c42; border-radius:12px; font-size:32px; font-weight:700; letter-spacing:8px; color:#e6702a;">{{ $codigo }}</span>
                            </div>
                            <p style="font-size:12.5px; color:#9ca3af; line-height:1.6; margin:0;">
                                Si tú no creaste una cuenta en El Pirry, ignora este mensaje.
                                Nunca compartas este código con nadie.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
