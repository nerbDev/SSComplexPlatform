<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin:0;padding:0;background:#f3fbf7;font-family:Arial,Helvetica,sans-serif;color:#0e1c17;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3fbf7;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e4ece8;">
            <tr><td style="background:#07231a;padding:20px 24px;color:#ffffff;font-size:16px;font-weight:bold;">Subic Sports Complex</td></tr>
            <tr><td style="padding:26px 24px;">
                <p style="margin:0 0 12px;font-size:16px;">Hi {{ $user->first_name ?? 'there' }},</p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.55;">Use this code to reset your SSC password:</p>
                <div style="text-align:center;margin:0 0 18px;">
                    <span style="display:inline-block;font-size:34px;font-weight:bold;letter-spacing:10px;background:#e8f7ef;color:#146245;border:1px solid #cdeedd;border-radius:12px;padding:14px 22px;">{{ $code }}</span>
                </div>
                <p style="margin:0 0 8px;font-size:13px;color:#34443d;line-height:1.55;">The code expires in <strong>{{ $minutes }} minutes</strong> and can be used once.</p>
                <p style="margin:0;font-size:13px;color:#34443d;line-height:1.55;">Didn't ask for this? You can ignore this email — your password stays the same. Never share this code with anyone, including SSC staff.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>