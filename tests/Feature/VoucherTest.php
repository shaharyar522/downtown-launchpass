<?php

namespace Tests\Feature;

use App\Mail\CustomerVoucherMail;
use App\Models\Registration;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSlots();
        Mail::fake();
    }

    private function register(array $overrides = []): Registration
    {
        $this->post('/register', $this->registrationData($overrides));

        return Registration::with('voucher')->latest('id')->first();
    }

    public function test_codes_are_unique_and_readable(): void
    {
        $service = app(VoucherService::class);
        $codes = collect(range(1, 300))->map(fn () => $service->generateCode());

        $this->assertCount(300, $codes->unique());
        $codes->each(fn ($c) => $this->assertMatchesRegularExpression('/^DT-DEC26-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{5}$/', $c));
    }

    public function test_percentage_discount(): void
    {
        $this->setSettings(['discount_type' => 'percentage', 'discount_value' => '15']);
        $v = $this->register()->voucher;

        $this->assertSame('percentage', $v->discount_type);
        $this->assertSame('15% OFF', $v->discount_label);
    }

    public function test_fixed_discount_uses_configured_currency(): void
    {
        $this->setSettings(['discount_type' => 'fixed', 'discount_value' => '5', 'currency' => 'GBP']);
        $this->assertSame('£5 OFF', $this->register()->voucher->discount_label);

        $this->setSettings(['discount_value' => '7.5', 'currency' => 'EUR']);
        $this->assertSame('€7.50 OFF', $this->register(['email' => 'b@example.com', 'phone' => '07700900999'])->voucher->discount_label);
    }

    public function test_free_item_offer(): void
    {
        $this->setSettings(['discount_type' => 'free_item', 'free_item_name' => 'Burger', 'voucher_format' => 'both']);

        $this->get('/register')->assertSee('Claim your free Burger')->assertSee('100% FREE');

        $r = $this->register();
        $v = $r->voucher;
        $this->assertSame('free_item', $v->discount_type);
        $this->assertSame('Burger', $v->offer_item);
        $this->assertSame('1 FREE BURGER', $v->discount_label);

        $html = (new CustomerVoucherMail($r))->render();
        $this->assertStringContainsString('1 FREE BURGER', $html);
        $this->assertStringContainsString('>BURGER<', $html);
        $this->assertStringNotContainsString(' OFF', $html);

        // Switching the offer later keeps the burger on this voucher.
        $this->setSettings(['discount_type' => 'percentage', 'discount_value' => '20']);
        $this->assertSame('1 FREE BURGER', $v->fresh()->discount_label);

        $pdf = $this->get($v->pdfUrl());
        $pdf->assertOk();
    }

    public function test_vouchers_are_valid_until_the_launch_date_by_default(): void
    {
        $this->setSettings(['opening_date' => '2026-12-10']);
        $v = $this->register()->voucher;
        $this->assertSame('2026-12-10', $v->expires_at->toDateString());
        $this->get($v->publicUrl())->assertSee('Launch date:</strong> 10 December 2026', false)->assertDontSee('Valid until:');

        // Moving the launch date moves active vouchers with it (but not redeemed ones).
        $redeemed = $this->register(['email' => 'r@example.com', 'phone' => '07700900777'])->voucher;
        $redeemed->update(['status' => 'redeemed']);

        $this->actingAs($this->admin())->put(route('admin.settings.launch.update'), [
            'opening_date' => '2026-12-17', 'form_heading' => 'H', 'form_description' => 'D', 'registration_open' => '1',
            'registration_closed_message' => 'C', 'success_message' => 'S', 'consent_text' => 'I agree', 'privacy_policy' => 'P', 'terms_conditions' => 'T',
        ])->assertSessionHas('toast');

        $this->assertSame('2026-12-17', $v->fresh()->expires_at->toDateString());
        $this->assertSame('2026-12-10', $redeemed->fresh()->expires_at->toDateString());
        $this->assertSame('2026-12-17', $this->register(['email' => 'n@example.com', 'phone' => '07700900666'])->voucher->expires_at->toDateString());
    }

    public function test_changing_valid_until_updates_existing_vouchers_immediately(): void
    {
        $this->setSettings(['opening_date' => '2026-12-10']);
        $v = $this->register()->voucher;
        $this->assertSame('2026-12-10', $v->expires_at->toDateString());

        $base = ['voucher_prefix' => 'DT', 'discount_type' => 'percentage', 'discount_value' => '10', 'voucher_format' => 'both',
            'voucher_heading' => 'H', 'customer_email_subject' => 'S', 'customer_email_intro' => 'I', 'voucher_enabled' => '1'];
        $this->actingAs($this->admin());

        $this->put(route('admin.settings.voucher.update'), $base + ['voucher_expiry_mode' => 'custom', 'voucher_expiry_date' => '2026-12-17'])
            ->assertSessionHas('toast', fn ($t) => str_contains($t, '17 December 2026'));
        $this->assertSame('2026-12-17', $v->fresh()->expires_at->toDateString());
        $this->get($v->publicUrl())->assertDontSee('Valid until:')->assertSee('Launch date:</strong> 10 December 2026', false);
        $this->assertStringNotContainsString('Valid until 17', (new CustomerVoucherMail($v->fresh()->registration))->render());

        // Back to launch date.
        $this->put(route('admin.settings.voucher.update'), $base + ['voucher_expiry_mode' => 'opening_date', 'voucher_expiry_date' => '2026-12-17']);
        $this->assertSame('2026-12-10', $v->fresh()->expires_at->toDateString());
    }

    public function test_custom_expiry_date_can_still_be_used(): void
    {
        $this->setSettings(['voucher_expiry_mode' => 'custom', 'voucher_expiry_date' => '2027-03-01']);
        $this->assertSame('2027-03-01', $this->register()->voucher->expires_at->toDateString());
    }

    public function test_free_item_settings_validation(): void
    {
        $this->actingAs($this->admin());
        $base = ['voucher_prefix' => 'DT', 'voucher_expiry_mode' => 'opening_date', 'voucher_format' => 'both', 'voucher_heading' => 'H',
            'customer_email_subject' => 'S', 'customer_email_intro' => 'I', 'voucher_enabled' => '1'];

        $this->put(route('admin.settings.voucher.update'), $base + ['discount_type' => 'free_item', 'free_item_name' => ''])
            ->assertSessionHasErrors('free_item_name');
        $this->put(route('admin.settings.voucher.update'), $base + ['discount_type' => 'free_item', 'free_item_name' => 'Chicken Burger'])
            ->assertSessionHasNoErrors();

        $this->assertSame('free_item', setting('discount_type'));
        $this->assertSame('1 FREE CHICKEN BURGER', current_offer()['label']);
        $this->assertSame('10', setting('discount_value')); // previous % kept for switching back
    }

    public function test_issued_vouchers_keep_their_terms_when_settings_change(): void
    {
        $this->setSettings(['discount_value' => '10', 'voucher_expiry_mode' => 'custom', 'voucher_expiry_date' => '2027-01-31', 'voucher_format' => 'card']);
        $first = $this->register()->voucher;

        $this->setSettings(['discount_value' => '25', 'voucher_expiry_date' => '2027-06-30', 'voucher_format' => 'simple']);
        $second = $this->register(['email' => 'two@example.com', 'phone' => '07700900888'])->voucher;

        $first->refresh();
        $this->assertSame('10% OFF', $first->discount_label);
        $this->assertSame('2027-01-31', $first->expires_at->toDateString());
        $this->assertSame('card', $first->display_format);
        $this->assertSame('25% OFF', $second->discount_label);
        $this->assertSame('simple', $second->display_format);
    }

    public function test_card_format_email_contains_card_and_pdf_attachment(): void
    {
        $this->setSettings(['voucher_format' => 'card']);
        $r = $this->register();
        $mail = new CustomerVoucherMail($r);
        $html = $mail->render();

        $this->assertStringContainsString('Download PDF', $html);
        $this->assertStringContainsString($r->voucher->voucher_code, $html);
        $this->assertStringNotContainsString('Your voucher code', $html);
        $this->assertCount(1, $mail->attachments());
    }

    public function test_simple_format_email_has_highlighted_code_and_no_card(): void
    {
        $this->setSettings(['voucher_format' => 'simple']);
        $r = $this->register();
        $mail = new CustomerVoucherMail($r);
        $html = $mail->render();

        $this->assertStringContainsString($r->voucher->voucher_code, $html);
        $this->assertStringNotContainsString('Download PDF', $html);
        $this->assertCount(0, $mail->attachments());
    }

    public function test_both_format_shows_card_and_code_with_the_same_single_voucher(): void
    {
        $this->setSettings(['voucher_format' => 'both']);
        $r = $this->register();
        $html = (new CustomerVoucherMail($r))->render();

        $this->assertStringContainsString('Download PDF', $html);
        $this->assertStringContainsString('Your voucher code', $html);
        $this->assertSame(1, Voucher::count());
        preg_match_all('/DT-DEC26-[A-Z0-9]{5}/', $html, $m);
        $this->assertSame([$r->voucher->voucher_code], array_values(array_unique($m[0])));
    }

    public function test_voucher_generation_can_be_disabled(): void
    {
        $this->setSettings(['voucher_enabled' => false]);
        $r = $this->register();

        $this->assertNull($r->voucher);
        $this->assertSame('sent', $r->customer_email_status);
        Mail::assertSent(CustomerVoucherMail::class);
    }

    public function test_expired_vouchers_show_as_expired(): void
    {
        $v = $this->register()->voucher;
        $v->update(['expires_at' => now()->subDays(2)->toDateString()]);
        $this->assertSame('expired', $v->fresh()->effective_status);

        $this->artisan('vouchers:expire')->assertSuccessful();
        $this->assertSame('expired', $v->fresh()->status);
    }

    public function test_resend_reuses_original_code(): void
    {
        $r = $this->register();
        $code = $r->voucher->voucher_code;

        $this->actingAs($this->admin())->post(route('admin.registrations.resend', $r))->assertSessionHas('toast');

        $this->assertSame($code, $r->voucher->fresh()->voucher_code);
        $this->assertSame(1, Voucher::count());
        Mail::assertSent(CustomerVoucherMail::class, 2);
    }

    public function test_admin_can_explicitly_replace_code(): void
    {
        $r = $this->register();
        $old = $r->voucher->voucher_code;

        $this->actingAs($this->admin())->post(route('admin.registrations.voucher', $r), ['new_code' => '1'])->assertSessionHas('toast');

        $this->assertNotSame($old, $r->voucher->fresh()->voucher_code);
        $this->assertSame(1, Voucher::count());
    }

    public function test_status_can_be_marked_redeemed_and_cancelled(): void
    {
        $v = $this->register()->voucher;
        $this->actingAs($this->admin());

        $this->patch(route('admin.vouchers.status', $v), ['status' => 'redeemed']);
        $this->assertSame('redeemed', $v->fresh()->status);
        $this->assertNotNull($v->fresh()->redeemed_at);

        $this->patch(route('admin.vouchers.status', $v), ['status' => 'cancelled']);
        $this->assertSame('cancelled', $v->fresh()->status);
        $this->assertNull($v->fresh()->redeemed_at);

        $this->patch(route('admin.vouchers.status', $v), ['status' => 'bogus'])->assertSessionHasErrors('status');
    }

    public function test_public_voucher_page_and_pdf_require_valid_signature(): void
    {
        $v = $this->register()->voucher;

        $this->get($v->publicUrl())->assertOk()->assertSee($v->voucher_code);
        $this->get('/voucher/'.$v->voucher_code)->assertForbidden();

        $pdf = $this->get($v->pdfUrl());
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
