<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin:0;padding:0;background:#f3fbf7;font-family:Arial,Helvetica,sans-serif;color:#0e1c17;">
@php
    $a = $appointment;
    $name = $a->client->first_name ?? 'there';
    $tones = ['good' => ['#e8f7ef', '#146245', '#cdeedd'], 'info' => ['#e6f0fb', '#2b5d9b', '#c9ddf3'], 'warn' => ['#fdece0', '#a85b1f', '#f3cfb1']];
    [$bg, $fg, $bd] = $tones[$c['tone']] ?? $tones['info'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3fbf7;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e4ece8;">
            <tr><td style="background:#07231a;padding:20px 24px;color:#ffffff;font-size:16px;font-weight:bold;">Subic Sports Complex</td></tr>
            <tr><td style="padding:26px 24px;">
                <p style="margin:0 0 14px;font-size:15px;">Hi {{ $name }},</p>

                <div style="display:inline-block;background:{{ $bg }};color:{{ $fg }};border:1px solid {{ $bd }};border-radius:999px;padding:6px 14px;font-size:12px;font-weight:bold;margin-bottom:14px;">
                    @if($labels[0]){{ $labels[0] }} → @endif{{ $labels[1] }}
                </div>

                <h2 style="margin:0 0 10px;font-size:20px;line-height:1.25;">{{ $c['headline'] }}</h2>
                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">{{ $c['body'] }}</p>
                @if($c['next'])<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#34443d;"><strong>{{ $c['next'] }}</strong></p>@endif

                <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#f3fbf7;border-radius:12px;margin:0 0 20px;"><tr><td style="padding:14px 16px;font-size:13px;line-height:1.7;color:#34443d;">
                    <strong>Booking #{{ $a->id }}</strong><br>
                    {{ $a->activity_title }}<br>
                    {{ $a->facility->name ?? '' }} · {{ $a->event_date->format('M j, Y') }}<br>
                    {{ \Carbon\Carbon::parse($a->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($a->end_time)->format('g:i A') }}
                </td></tr></table>

                <a href="{{ route('client.appointments.index') }}" style="display:inline-block;background:#178a5e;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:10px;">View my booking</a>
            </td></tr>
            <tr><td style="padding:14px 24px;background:#f3fbf7;font-size:11px;color:#93a29c;">You're getting this because you have a booking with the Subic Sports Complex. Please don't reply to this automated email.</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>