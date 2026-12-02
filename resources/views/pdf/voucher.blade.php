<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; color: #2b2b2b; background: #fff8f0; }
        .wrap { padding: 34px 38px; }
        .card { width: 100%; border: 3px solid #e30326; border-radius: 18px; border-collapse: separate; background: #ffffff; }
        .left { width: 42%; background: #e30326; color: #ffffff; padding: 30px 26px; border-right: 3px dashed #ffffff; border-radius: 15px 0 0 15px; vertical-align: middle; }
        .right { padding: 26px 26px; vertical-align: middle; }
        .heading { font-size: 13px; letter-spacing: 4px; font-weight: bold; text-transform: uppercase; }
        .discount { font-size: 78px; line-height: 80px; font-weight: bold; margin-top: 8px; }
        .off { font-size: 40px; line-height: 42px; font-weight: bold; color: #f1bc1b; }
        .desc { font-size: 12px; margin-top: 10px; line-height: 16px; }
        .brand { font-size: 34px; font-weight: bold; color: #e30326; margin-bottom: 14px; }
        .label { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; color: #6b6b6b; font-weight: bold; }
        .code { font-family: Courier, monospace; font-size: 24px; font-weight: bold; letter-spacing: 2px; color: #141414; border: 2px dashed #e30326; border-radius: 8px; padding: 10px 6px; text-align: center; margin: 5px 0 14px; background: #fff7f8; }
        .meta { font-size: 11px; line-height: 17px; }
        .muted { color: #6b6b6b; }
        .footer { margin-top: 16px; font-size: 9.5px; line-height: 14px; color: #6b6b6b; }
    </style>
</head>
<body>
<div class="wrap">
    <table class="card" cellpadding="0" cellspacing="0">
        <tr>
            <td class="left">
                <div class="heading">{{ $voucher->heading }}</div>
                <div class="discount">{{ format_discount($voucher->discount_type, $voucher->discount_value, $voucher->currency) }}</div>
                <div class="off">OFF</div>
                @if ($voucher->discount_description)<div class="desc">{{ $voucher->discount_description }}</div>@endif
            </td>
            <td class="right">
                @if ($logo)
                    <img src="{{ $logo }}" style="height:52px;margin-bottom:12px;" alt="">
                @else
                    <div class="brand">{{ setting('restaurant_name') }}</div>
                @endif
                <div class="label">Voucher code</div>
                <div class="code">{{ $voucher->voucher_code }}</div>
                <div class="meta">
                    @if ($registration?->full_name)<strong>Issued to:</strong> {{ $registration->full_name }}<br>@endif
                    @if ($voucher->expires_at)<strong>Valid until:</strong> {{ $voucher->expires_at->format('j F Y') }}<br>@endif
                    <strong>Opening:</strong> {{ opening_date_label() }}
                </div>
                @if ($voucher->instructions)<div class="meta muted" style="margin-top:8px;">{{ $voucher->instructions }}</div>@endif
            </td>
        </tr>
    </table>
    <div class="footer">
        @if ($voucher->terms)<strong>Terms &amp; conditions:</strong> {{ $voucher->terms }}<br>@endif
        {{ setting('restaurant_name') }} · {{ setting('restaurant_address') }} · {{ setting('contact_phone') }} · {{ setting('contact_email') }}
    </div>
</div>
</body>
</html>
