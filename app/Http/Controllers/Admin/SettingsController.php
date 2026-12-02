<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CustomerVoucherMail;
use App\Models\Registration;
use App\Models\Voucher;
use App\Services\PdfService;
use App\Services\SettingsService;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SettingsController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    /* ---------------- General ---------------- */

    public function general(): View
    {
        return view('admin.settings.general', ['timezones' => \DateTimeZone::listIdentifiers()]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:100'],
            'restaurant_tagline' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'restaurant_address' => ['nullable', 'string', 'max:500'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())],
            'currency' => ['required', Rule::in(array_keys(config('launchpass.currencies')))],
            'data_retention_days' => ['required', 'integer', 'min:0', 'max:3650'],
            // Raster images only (no SVG, which could carry scripts). Max 2 MB.
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hero_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        foreach (['logo' => 'logo_path', 'hero_image' => 'hero_image_path'] as $field => $key) {
            if ($request->hasFile($field)) {
                $data[$key] = $this->storeUpload($request->file($field), $key);
            }
            unset($data[$field]);
        }
        foreach (['logo_path', 'hero_image_path'] as $key) {
            if ($request->boolean('reset_'.$key)) {
                $data[$key] = config('launchpass.defaults.'.$key);
            }
        }

        $this->settings->set($data);

        return back()->with('toast', 'General settings saved.');
    }

    /* ---------------- Launch ---------------- */

    public function launch(): View
    {
        return view('admin.settings.launch');
    }

    public function updateLaunch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_date' => ['required', 'date_format:Y-m-d'],
            'form_heading' => ['required', 'string', 'max:120'],
            'form_description' => ['required', 'string', 'max:500'],
            'announcement_text' => ['nullable', 'string', 'max:255'],
            'registration_closed_message' => ['required', 'string', 'max:1000'],
            'success_message' => ['required', 'string', 'max:1000'],
            'consent_text' => ['required', 'string', 'max:500'],
            'privacy_policy' => ['required', 'string', 'max:20000'],
            'terms_conditions' => ['required', 'string', 'max:20000'],
        ]);
        $data['registration_open'] = $request->boolean('registration_open');

        $oldOpening = setting('opening_date');
        $this->settings->set($data);

        // Vouchers valid until launch day follow the launch date when it moves.
        $moved = 0;
        if (setting('voucher_expiry_mode') !== 'custom' && $oldOpening !== $data['opening_date']) {
            $moved = app(VoucherService::class)->syncActiveExpiry();
        }

        return back()->with('toast', 'Launch settings saved. The public page now shows the updated details.'
            .($moved ? " {$moved} voucher(s) are now valid until the new launch date." : ''));
    }

    /* ---------------- Voucher ---------------- */

    public function voucher(): View
    {
        return view('admin.settings.voucher');
    }

    public function updateVoucher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'voucher_prefix' => ['required', 'string', 'max:6', 'regex:/^[A-Za-z0-9]+$/'],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed', 'free_item'])],
            'discount_value' => [Rule::requiredIf($request->discount_type !== 'free_item'), 'nullable', 'numeric', 'min:0.01', 'max:99999', Rule::when($request->discount_type === 'percentage', ['max:100'])],
            'free_item_name' => [Rule::requiredIf($request->discount_type === 'free_item'), 'nullable', 'string', 'max:60'],
            'voucher_expiry_mode' => ['required', Rule::in(['opening_date', 'custom'])],
            'voucher_expiry_date' => ['nullable', 'date_format:Y-m-d'],
            'voucher_format' => ['required', Rule::in(array_keys(config('launchpass.voucher_formats')))],
            'voucher_heading' => ['required', 'string', 'max:100'],
            'voucher_description' => ['nullable', 'string', 'max:255'],
            'voucher_instructions' => ['nullable', 'string', 'max:1000'],
            'voucher_terms' => ['nullable', 'string', 'max:3000'],
            'customer_email_subject' => ['required', 'string', 'max:150'],
            'customer_email_intro' => ['required', 'string', 'max:2000'],
            'customer_email_closing' => ['nullable', 'string', 'max:1000'],
        ], ['voucher_prefix.regex' => 'The prefix may only contain letters and numbers.']);
        $data['voucher_enabled'] = $request->boolean('voucher_enabled');
        $data['voucher_prefix'] = strtoupper($data['voucher_prefix']);
        // Keep the last % / £ amount and item name when they don't apply, so switching back is easy.
        $data = array_filter($data, fn ($v, $k) => ! (in_array($k, ['discount_value', 'free_item_name'], true) && ($v === null || $v === '')), ARRAY_FILTER_USE_BOTH);

        $this->settings->set($data);

        // "Valid until" applies to every active voucher straight away (other offer terms stay as issued).
        $updated = app(VoucherService::class)->syncActiveExpiry();
        $until = current_voucher_expiry_label();

        return back()->with('toast', 'Voucher settings saved. Vouchers are valid until '.$until
            .($updated ? " – {$updated} existing voucher(s) updated." : '.'));
    }

    /** Renders the real customer email with a sample customer and the current settings. */
    public function voucherPreview(string $format, VoucherService $vouchers): string
    {
        $registration = $this->sampleRegistration();
        $voucher = $vouchers->previewVoucher($format);

        return (new CustomerVoucherMail($registration, $voucher))->render();
    }

    public function voucherPreviewPdf(VoucherService $vouchers, PdfService $pdf): Response
    {
        $voucher = $vouchers->previewVoucher('card');
        $voucher->setRelation('registration', $this->sampleRegistration());

        return $pdf->voucher($voucher)->stream('voucher-preview.pdf');
    }

    private function sampleRegistration(): Registration
    {
        return new Registration([
            'full_name' => 'Alex Taylor',
            'email' => 'alex@example.com',
            'phone_country_code' => '+44',
            'phone' => '07700 900123',
            'visiting_time_label' => '1:00 PM – 2:00 PM',
            'registration_status' => 'new',
        ]);
    }

    private function storeUpload(UploadedFile $file, string $key): string
    {
        $name = Str::slug($key).'-'.Str::random(12).'.'.$file->extension();
        $file->move(public_path('uploads'), $name);

        return 'uploads/'.$name;
    }
}
