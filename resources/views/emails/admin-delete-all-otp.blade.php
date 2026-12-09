<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f3f6f4;font-family:'Segoe UI',Arial,sans-serif;color:#0e1c17;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #dfe8e3;border-radius:14px;padding:28px;">
        <div style="font-size:13px;font-weight:700;color:#0f6b4b;">Subic Sports Complex</div>
        <h2 style="margin:6px 0 14px;font-size:19px;">Confirm deleting all appointments</h2>

        <p style="font-size:14px;line-height:1.55;margin:0 0 6px;">Hi {{ $adminName }},</p>
        <p style="font-size:14px;line-height:1.55;margin:0;">
            Use this code to confirm deleting all <strong>{{ $total }}</strong> appointments:
        </p>

        <div style="font-size:32px;letter-spacing:10px;font-weight:800;text-align:center;background:#eef5f1;border-radius:12px;padding:16px 0 16px 10px;margin:18px 0;">
            {{ $otp }}
        </div>

        <p style="font-size:13px;line-height:1.55;margin:0 0 10px;">
            The code expires in {{ $minutes }} minutes and works once. Deleting cannot be undone.
        </p>
        <p style="font-size:12.5px;line-height:1.55;color:#5a6a63;margin:0;">
            Didn't ask for this? Ignore this email and change your password &mdash; nothing is deleted without the code.
        </p>
    </div>
</body>
</html>