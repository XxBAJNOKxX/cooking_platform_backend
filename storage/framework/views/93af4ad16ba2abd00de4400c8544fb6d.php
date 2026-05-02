<!DOCTYPE html>
<html lang="hu">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cookr — Hitelesítési kód</title>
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
            <td align="center" style="padding:4px 32px 24px;">
              <h1 style="margin:0; font-size:22px; font-weight:800; letter-spacing:-0.01em; color:#2f1e17;">
                Szia <?php echo e($username); ?>!
              </h1>
              <p style="margin:12px 0 0; font-size:15px; line-height:1.5; color:#6b5a51;">
                Ez a hitelesítési kódod. Írd be a Cookr alkalmazásban, hogy aktiváld a fiókodat.
              </p>
            </td>
          </tr>

          <!-- Code: single text block keeps it a single line in plain-text
               previews (push notifications, Gmail "peek") — visually still
               looks like separate digits thanks to letter-spacing. -->
          <tr>
            <td align="center" style="padding:8px 32px 16px;">
              <div style="display:inline-block; padding:18px 28px; background:#fff7ee; border:2px solid #e9692c; border-radius:12px;">
                <span style="font-family:'Courier New','Consolas',monospace; font-size:36px; font-weight:900; letter-spacing:14px; color:#2f1e17; white-space:nowrap; font-variant-numeric:tabular-nums;"><?php echo e($code); ?></span>
              </div>
            </td>
          </tr>

          <!-- Expiry -->
          <tr>
            <td align="center" style="padding:8px 32px 28px;">
              <p style="margin:0; font-size:13px; font-weight:600; color:#6b5a51;">
                A kód <strong style="color:#e9692c;"><?php echo e($expiresInMinutes); ?> percig</strong> érvényes.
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
                Ha nem te regisztráltál a Cookr-on, nyugodtan hagyd figyelmen kívül ezt az e-mailt — a fiókod nem aktiválódik kód nélkül.
              </p>
            </td>
          </tr>
        </table>

        <!-- Outer footer -->
        <p style="margin:20px 0 0; font-size:12px; color:#9a8c82; text-align:center;">
          © <?php echo e(date('Y')); ?> Cookr · Főzzünk együtt
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
<?php /**PATH C:\Users\danit\Desktop\cooking_platform_backend\resources\views/emails/otp.blade.php ENDPATH**/ ?>