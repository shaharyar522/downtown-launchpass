@php($local = local_time($registration->created_at))
<x-mail-layout :title="setting('admin_email_subject')" :preheader="'New registration: '.$registration->full_name">
    <tr>
        <td style="background:#141414;padding:20px 28px;color:#ffffff;">
            <div style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#f1bc1b;font-weight:bold;">New launch registration</div>
            <div style="font-size:22px;font-weight:bold;margin-top:4px;">{{ $registration->full_name }}</div>
        </td>
    </tr>
    <tr>
        <td style="padding:22px 28px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:20px;">
                @foreach ([
                    'Customer name' => $registration->full_name,
                    'Email address' => $registration->email,
                    'Phone number' => $registration->full_phone,
                    'Expected visiting time' => $registration->visiting_time_label,
                    'Voucher code' => $registration->voucher?->voucher_code ?? 'No voucher issued',
                    'Voucher discount' => $registration->voucher?->discount_label ?? '—',
                    'Registered at' => $local->format('j M Y, g:i A').' ('.$local->format('T').')',
                ] as $label => $value)
                    <tr>
                        <td style="padding:9px 0;border-bottom:1px solid #eeeeee;color:#6b6b6b;width:42%;">{{ $label }}</td>
                        <td style="padding:9px 0;border-bottom:1px solid #eeeeee;font-weight:bold;color:#141414;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
            <p style="margin:22px 0 0;" align="center">
                <a href="{{ route('admin.registrations.show', $registration) }}" style="display:inline-block;background:#e30326;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:10px;">View in admin panel</a>
            </p>
        </td>
    </tr>
</x-mail-layout>
