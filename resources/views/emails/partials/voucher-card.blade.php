{{-- Email-safe (table based, inline styles) version of the restaurant voucher card. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-radius:16px;overflow:hidden;border:2px solid #e30326;">
    <tr>
        <td width="42%" valign="middle" style="background:#e30326;color:#ffffff;padding:22px 18px;border-right:3px dashed #ffffff;">
            <div style="font-size:12px;letter-spacing:3px;font-weight:bold;text-transform:uppercase;">{{ $voucher->heading }}</div>
            <div style="font-size:52px;line-height:54px;font-weight:bold;margin-top:6px;">{{ format_discount($voucher->discount_type, $voucher->discount_value, $voucher->currency) }}</div>
            <div style="font-size:28px;line-height:30px;font-weight:bold;color:#f1bc1b;">OFF</div>
            @if ($voucher->discount_description)<div style="font-size:12px;line-height:17px;margin-top:8px;">{{ $voucher->discount_description }}</div>@endif
        </td>
        <td valign="middle" style="background:#ffffff;padding:18px 18px;">
            <img src="{{ brand_asset('logo_path') }}" alt="{{ setting('restaurant_name') }}" height="36" style="height:36px;width:auto;display:block;border:0;margin-bottom:10px;">
            <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#6b6b6b;font-weight:bold;">Voucher code</div>
            <div style="font-family:'Courier New',Courier,monospace;font-size:20px;letter-spacing:2px;font-weight:bold;color:#141414;border:2px dashed #e30326;border-radius:8px;padding:8px 6px;text-align:center;margin:4px 0 10px;background:#fff7f8;">{{ $voucher->voucher_code }}</div>
            <div style="font-size:12px;line-height:18px;color:#2b2b2b;">
                @if (! empty($name))<strong>Issued to:</strong> {{ $name }}<br>@endif
                @if ($voucher->expires_at)<strong>Valid until:</strong> {{ $voucher->expires_at->format('j F Y') }}@endif
            </div>
        </td>
    </tr>
</table>
