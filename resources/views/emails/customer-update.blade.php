<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $mailSubject }}</title>
</head>
<body style="font-family:Arial,Helvetica,sans-serif;background:#f6f8f7;color:#0f172a;margin:0;padding:24px;">
<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8e4;border-radius:14px;overflow:hidden;">
    <div style="background:#0f172a;color:#ffffff;padding:20px 24px;">
        <div style="font-size:18px;font-weight:700;">{{ $profile?->business_name ?? 'BizPilot' }}</div>
        <div style="font-size:12px;color:#c7d2fe;margin-top:4px;">{{ $heading }}</div>
    </div>
    <div style="padding:24px;">
        <p style="margin-top:0;">Hello <strong>{{ $greetingName }}</strong>,</p>
        <div style="white-space:pre-wrap;line-height:1.6;color:#334155;">{{ $bodyText }}</div>
        @if($actionUrl && $actionLabel)
            <p style="text-align:center;margin:24px 0;">
                <a href="{{ $actionUrl }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;">
                    {{ $actionLabel }}
                </a>
            </p>
        @endif
        <p style="font-size:12px;color:#64748b;margin-bottom:0;">— {{ $profile?->business_name ?? 'BizPilot Team' }}</p>
    </div>
</div>
</body>
</html>
