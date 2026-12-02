@php
    $settings = app(\App\Services\SettingsService::class);
    $vars = [
        'name' => $registration->full_name,
        'first_name' => \Illuminate\Support\Str::before($registration->full_name, ' '),
        'voucher_code' => $voucher?->voucher_code ?? '',
        'visiting_time' => $registration->visiting_time_label,
    ];
    $intro = $settings->render((string) setting('customer_email_intro'), $vars);
    $closing = str_replace('\n', "\n", $settings->render((string) setting('customer_email_closing'), $vars));
    $discount = $voucher ? format_discount($voucher->discount_type, $voucher->discount_value, $voucher->currency) : null;
@endphp
<x-mail-layout :title="setting('customer_email_subject')"
               :preheader="$voucher ? 'Your '.$discount.' off launch voucher: '.$voucher->voucher_code : 'You are registered for our launch!'"
               footer-note="You are receiving this email because you registered your interest in our new location. Your expected visiting time is not a reservation.">
    <tr>
        <td style="background:#e30326;padding:26px 28px;color:#ffffff;" align="center">
            <div style="font-size:12px;letter-spacing:3px;text-transform:uppercase;font-weight:bold;">Registration confirmed</div>
            <div style="font-size:30px;line-height:34px;font-weight:bold;margin-top:6px;">See you on {{ opening_date_label('j F') }}!</div>
        </td>
    </tr>
    <tr>
        <td style="padding:28px 28px 10px;font-size:15px;line-height:23px;">
            <p style="margin:0 0 14px;">Hi {{ $vars['first_name'] }},</p>
            <p style="margin:0 0 14px;">{!! nl2br(e($intro)) !!}</p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff8f0;border-radius:12px;margin:6px 0 4px;">
                <tr>
                    <td style="padding:14px 16px;font-size:14px;line-height:22px;">
                        <strong>Opening date:</strong> {{ opening_date_label() }}<br>
                        <strong>Your expected visiting time:</strong> {{ $registration->visiting_time_label }}<br>
                        @if (setting('restaurant_address'))<strong>Address:</strong> {{ setting('restaurant_address') }}@endif
                    </td>
                </tr>
            </table>
            <p style="margin:8px 0 0;font-size:12px;color:#6b6b6b;">Your visiting time helps us prepare — it is not a table reservation or guaranteed seating.</p>
        </td>
    </tr>

    @if ($voucher)
        @if ($voucher->showsCard())
            <tr>
                <td style="padding:18px 28px 6px;">
                    @include('emails.partials.voucher-card', ['voucher' => $voucher, 'name' => $registration->full_name])
                </td>
            </tr>
            <tr>
                <td align="center" style="padding:10px 28px 4px;font-size:13px;">
                    @if ($voucher->exists)
                        <a href="{{ $voucher->publicUrl() }}" style="display:inline-block;background:#141414;color:#ffffff;text-decoration:none;font-weight:bold;padding:11px 20px;border-radius:10px;margin:4px;">View voucher online</a>
                        <a href="{{ $voucher->pdfUrl() }}" style="display:inline-block;background:#e30326;color:#ffffff;text-decoration:none;font-weight:bold;padding:11px 20px;border-radius:10px;margin:4px;">Download PDF</a>
                        <div style="color:#6b6b6b;font-size:12px;margin-top:6px;">Your voucher is also attached to this email as a PDF.</div>
                    @else
                        <span style="color:#6b6b6b;">[Preview] "View voucher online" and "Download PDF" buttons appear here, and the PDF is attached.</span>
                    @endif
                </td>
            </tr>
        @endif

        @if ($voucher->showsSimple())
            <tr>
                <td style="padding:18px 28px 6px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px dashed #e30326;border-radius:14px;background:#fff7f8;">
                        <tr>
                            <td align="center" style="padding:20px 16px;">
                                <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#6b6b6b;font-weight:bold;">
                                    {{ $voucher->showsCard() ? 'Your voucher code' : $voucher->heading }}
                                </div>
                                <div style="font-size:26px;font-weight:bold;color:#e30326;margin:6px 0 2px;">{{ $discount }} OFF</div>
                                @if ($voucher->discount_description)<div style="font-size:13px;color:#2b2b2b;">{{ $voucher->discount_description }}</div>@endif
                                <div style="font-family:'Courier New',Courier,monospace;font-size:30px;letter-spacing:3px;font-weight:bold;color:#141414;margin:14px 0 6px;background:#ffffff;display:inline-block;padding:10px 18px;border-radius:8px;">{{ $voucher->voucher_code }}</div>
                                @if ($voucher->expires_at)<div style="font-size:13px;color:#6b6b6b;">Valid until {{ $voucher->expires_at->format('j F Y') }}</div>@endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @endif

        <tr>
            <td style="padding:14px 28px 4px;font-size:14px;line-height:21px;">
                @if ($voucher->instructions)
                    <p style="margin:0 0 10px;"><strong>How to use your voucher:</strong> {{ $voucher->instructions }}</p>
                @endif
                @if ($voucher->terms)
                    <p style="margin:0;font-size:12px;line-height:18px;color:#6b6b6b;"><strong>Terms &amp; conditions:</strong> {{ $voucher->terms }}</p>
                @endif
            </td>
        </tr>
    @endif

    <tr>
        <td style="padding:18px 28px 28px;font-size:15px;line-height:23px;">
            {!! nl2br(e($closing)) !!}
        </td>
    </tr>
</x-mail-layout>
