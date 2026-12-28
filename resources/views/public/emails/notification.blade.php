<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color:#0f172a; background:#f1f5f9; padding:24px;">
    <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;border:1px solid #e2e8f0;">
        <h2 style="margin-top:0;font-size:18px;">{{ $mailTitle }}</h2>
        <p style="line-height:1.55;color:#334155;white-space:pre-line">{{ $body }}</p>
        @if (! empty($actionUrl))
            <p><a href="{{ $actionUrl }}" style="display:inline-block;background:#2563eb;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Open dashboard</a></p>
        @endif
        <p style="font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0;padding-top:12px;">This is an automated message from {{ \App\Models\PlatformSetting::get('platform_name', config('app.name')) }}.</p>
    </div>
</body></html>
