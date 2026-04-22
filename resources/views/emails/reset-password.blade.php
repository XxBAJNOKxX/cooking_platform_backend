<!DOCTYPE html>
<html lang="hu">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cookr — Jelszó visszaállítása</title>
</head>
<body style="margin:0; padding:0; background:#fff7ee; font-family:'Helvetica Neue', Arial, sans-serif; color:#2f1e17;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fff7ee; padding:40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px; background:#ffffff; border-radius:18px; box-shadow:0 6px 24px rgba(47,30,23,0.08); overflow:hidden;">

          <!-- Logo -->
          <tr>
            <td align="center" style="padding:36px 32px 12px;">
              <div style="font-size:40px; font-weight:900; color:#2f1e17; letter-spacing:-0.02em; line-height:1;">
                Cookr<span style="color:#e9692c;">.</span>
              </div>
            </td>
          </tr>

          <!-- Heading -->
          <tr>
            <td align="center" style="padding:4px 32px 16px;">
              <h1 style="margin:0; font-size:22px; font-weight:800; letter-spacing:-0.01em; color:#2f1e17;">
                Jelszó visszaállítása
              </h1>
              <p style="margin:12px 0 0; font-size:15px; line-height:1.5; color:#6b5a51;">
                Kaptunk egy kérést a jelszavad visszaállítására. Ha te voltál, kattints az alábbi gombra.
              </p>
            </td>
          </tr>

          <!-- CTA button -->
          <tr>
            <td align="center" style="padding:16px 32px 20px;">
              <a href="{{ $resetUrl }}" style="display:inline-block; padding:14px 32px; background:#e9692c; color:#ffffff; font-size:15px; font-weight:800; text-decoration:none; border-radius:10px;">
                Új jelszó beállítása
              </a>
            </td>
          </tr>

          <!-- Expiry -->
          <tr>
            <td align="center" style="padding:0 32px 24px;">
              <p style="margin:0; font-size:13px; color:#6b5a51;">
                A link <strong style="color:#e9692c;">{{ $expiresInMinutes }} percig</strong> érvényes.
              </p>
            </td>
          </tr>

          <!-- Fallback URL -->
          <tr>
            <td style="padding:0 32px 24px;">
              <p style="margin:0; font-size:12px; line-height:1.5; color:#9a8c82; text-align:center;">
                Ha a gomb nem működik, másold a böngésződbe ezt a linket:
              </p>
              <p style="margin:8px 0 0; font-size:11px; color:#6b5a51; word-break:break-all; text-align:center;">
                {{ $resetUrl }}
              </p>
            </td>
          </tr>

          <!-- Divider -->
          <tr>
            <td style="padding:0 32px;">
              <div style="height:1px; background:#f3e6d8;"></div>
            </td>
          </tr>

          <!-- Footer note -->
          <tr>
            <td style="padding:20px 32px 32px;">
              <p style="margin:0; font-size:12px; line-height:1.6; color:#9a8c82; text-align:center;">
                Ha nem te kérted a visszaállítást, nyugodtan hagyd figyelmen kívül ezt az e-mailt — a fiókod változatlan marad.
              </p>
            </td>
          </tr>
        </table>

        <p style="margin:20px 0 0; font-size:12px; color:#9a8c82; text-align:center;">
          © {{ date('Y') }} Cookr · Főzzünk együtt
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
