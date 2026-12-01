<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Undangan workspace</title>
    </head>

    <body style="margin:0;padding:0;background:#f4f5f7;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;color:#111827;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f5f7;padding:32px 16px;">
            <tr>
                <td align="center">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:16px;border:1px solid #e5e7eb;overflow:hidden;">
                        <tr>
                            <td style="padding:28px 28px 8px;">
                                <p style="margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:0.14em;text-transform:uppercase;color:#6b7280;">UsahaFlow</p>
                                <h1 style="margin:0;font-size:24px;line-height:1.25;font-weight:800;color:#111827;">Anda diundang ke {{ $workspaceName }}</h1>
                            </td>
                        </tr>

                        <tr>
                            <td style="padding:8px 28px 0;font-size:14px;line-height:1.7;color:#374151;">
                                <p style="margin:0 0 12px;">
                                    {{ $inviterName }} mengundang Anda bergabung ke workspace
                                    <strong>{{ $workspaceName }}</strong> sebagai <strong>{{ $roleLabel }}</strong>.
                                </p>

                                <p style="margin:0 0 20px;">
                                    Buka tautan di bawah untuk menerima undangan. Tautan hanya berlaku untuk
                                    alamat email ini dan kedaluwarsa pada {{ $expiresAt }}.
                                </p>

                                <p style="margin:0 0 24px;">
                                    <a href="{{ $acceptUrl }}" style="display:inline-block;background:#111827;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 20px;border-radius:10px;">
                                        Terima undangan
                                    </a>
                                </p>

                                <p style="margin:0 0 8px;font-size:12px;color:#6b7280;">
                                    Jika tombol tidak berfungsi, salin tautan berikut ke browser:
                                </p>

                                <p style="margin:0 0 24px;font-size:12px;word-break:break-all;">
                                    <a href="{{ $acceptUrl }}" style="color:#2563eb;">{{ $acceptUrl }}</a>
                                </p>

                                <p style="margin:0;padding-top:16px;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.6;color:#6b7280;">
                                    Anda menerima email ini karena ada yang mengundang alamat ini ke UsahaFlow.
                                    Jika Anda tidak mengenal pengirimnya, abaikan email ini.
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <td style="padding:20px 28px 28px;font-size:11px;color:#9ca3af;">
                                UsahaFlow — ruang kerja operasional usaha.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
