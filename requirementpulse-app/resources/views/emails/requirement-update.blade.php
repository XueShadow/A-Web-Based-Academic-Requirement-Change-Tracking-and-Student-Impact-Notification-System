<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $version->requirement->title }} - RequirementPulse</title>
</head>
<body style="margin:0;padding:24px;background:#10051F;font-family:Arial,sans-serif;color:#F8FAFC;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:auto;background:#211044;border:1px solid #7C3AED;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="padding:28px;border-bottom:1px solid rgba(167,139,250,.35);">
                <div style="font-size:22px;font-weight:700;color:#A78BFA;">RequirementPulse</div>
                <div style="margin-top:8px;font-size:13px;color:#A1A1AA;">Academic requirement update</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <div style="display:inline-block;margin-bottom:12px;padding:6px 10px;border-radius:999px;background:#7C3AED;color:#FFFFFF;font-size:12px;font-weight:700;">VERSION {{ $version->version_no }}</div>
                <h1 style="margin:0 0 12px;color:#F8FAFC;font-size:26px;line-height:1.25;">{{ $version->requirement->title }}</h1>
                <p style="margin:0 0 20px;color:#A1A1AA;line-height:1.6;">Published or updated by <strong style="color:#F8FAFC;">{{ $version->editor?->full_name ?? 'Requirement instructor' }}</strong>.</p>
                @if ($version->description)
                    <p style="color:#F8FAFC;line-height:1.6;"><strong>Description:</strong><br>{{ $version->description }}</p>
                @endif
                <p style="color:#F8FAFC;line-height:1.6;"><strong>Instructions:</strong><br>{{ $version->instructions }}</p>
                @if ($version->change_reason)
                    <p style="color:#F8FAFC;line-height:1.6;"><strong>Modification reason:</strong><br>{{ $version->change_reason }}</p>
                @endif
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0;border-collapse:collapse;">
                    <tr><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#A1A1AA;">Deadline</td><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#F8FAFC;font-weight:700;">{{ $version->deadline->format('F j, Y \a\t g:i A') }}</td></tr>
                    <tr><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#A1A1AA;">Submission format</td><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#F8FAFC;">{{ $version->submission_format }}</td></tr>
                    <tr><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#A1A1AA;">Submission method</td><td style="padding:10px;border-bottom:1px solid rgba(167,139,250,.20);color:#F8FAFC;">{{ $version->submission_method ?: 'Not specified' }}</td></tr>
                    @if ($targetLabels)
                        <tr><td style="padding:10px;color:#A1A1AA;">Affected section/group</td><td style="padding:10px;color:#F8FAFC;">{{ implode(', ', $targetLabels) }}</td></tr>
                    @endif
                </table>
                <p style="color:#F8FAFC;line-height:1.6;"><strong>Please review this update and acknowledge it in RequirementPulse.</strong></p>
                <p style="margin-top:22px;"><a href="{{ rtrim((string) config('app.url'), '/') }}/#/requirements/{{ $version->requirement_id }}" style="display:inline-block;padding:14px 18px;border-radius:10px;background:#7C3AED;color:#FFFFFF;text-decoration:none;font-weight:700;">View Requirement</a></p>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 28px;border-top:1px solid rgba(167,139,250,.35);color:#A1A1AA;font-size:12px;">RequirementPulse · Every Change. Every Update. Everyone Informed.</td>
        </tr>
    </table>
</body>
</html>
