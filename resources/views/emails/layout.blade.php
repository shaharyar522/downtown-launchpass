<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $title ?? setting('restaurant_name') }}</title>
</head>
<body style="margin:0;padding:0;background:#f4ede6;font-family:Arial,Helvetica,sans-serif;color:#2b2b2b;">
@if (! empty($preheader))
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4ede6;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;">
                <tr>
                    <td align="center" style="padding:22px 24px;border-bottom:4px solid #e30326;background:#ffffff;">
                        <img src="{{ brand_asset('logo_path') }}" alt="{{ setting('restaurant_name') }}" height="56" style="height:56px;width:auto;display:block;border:0;">
                    </td>
                </tr>
                {{ $slot }}
                <tr>
                    <td style="background:#141414;color:#cfcfcf;padding:22px 28px;font-size:12px;line-height:18px;" align="center">
                        <strong style="color:#ffffff;font-size:14px;">{{ setting('restaurant_name') }}</strong>
                        @if (setting('restaurant_tagline')) · {{ setting('restaurant_tagline') }}@endif<br>
                        @if (setting('restaurant_address')){{ setting('restaurant_address') }}<br>@endif
                        @if (setting('contact_phone'))Tel: {{ setting('contact_phone') }}@endif
                        @if (setting('contact_email')) · <a href="mailto:{{ setting('contact_email') }}" style="color:#ffffff;">{{ setting('contact_email') }}</a>@endif
                        @if (! empty($footerNote))<br><br><span style="color:#9a9a9a;">{{ $footerNote }}</span>@endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
