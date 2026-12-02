<?php

namespace Tests\Feature;

use App\Mail\AdminRegistrationMail;
use App\Mail\CustomerVoucherMail;
use App\Mail\TestMail;
use App\Models\EmailLog;
use App\Models\Registration;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSlots();
    }

    /** Point SMTP at a closed local port so delivery fails immediately. */
    private function breakSmtp(): void
    {
        $this->setSettings(['smtp_host' => '127.0.0.1', 'smtp_port' => '1', 'smtp_encryption' => 'none', 'smtp_password' => 'SuperSecretPw1']);
    }

    public function test_customer_email_content(): void
    {
        $this->setSettings(['opening_date' => '2027-02-14']);
        Mail::fake();
        $this->post('/register', $this->registrationData());
        $r = Registration::with('voucher')->sole();

        $mail = new CustomerVoucherMail($r);
        $mail->assertHasSubject('Your Downtown Launch Discount Voucher!');
        $html = $mail->render();
        foreach (['Sarah', $r->voucher->voucher_code, '12:00 PM – 1:00 PM', '10%', '312 Bradford Road'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString('14 February 2027', $html); // vouchers carry no dates
    }

    public function test_admin_notification_content_and_no_duplicates(): void
    {
        Mail::fake();
        $this->setSettings(['admin_notification_email' => 'a@test.local, b@test.local']);
        $this->post('/register', $this->registrationData());
        $r = Registration::with('voucher')->sole();

        Mail::assertSent(AdminRegistrationMail::class, 2);
        $html = (new AdminRegistrationMail($r))->render();
        foreach (['Sarah Ahmed', 'sarah@example.com', '+44 7700 900123', '12:00 PM – 1:00 PM', $r->voucher->voucher_code] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        (new AdminRegistrationMail($r))->assertHasSubject('New Restaurant Launch Registration - Downtown');

        // Not sent again unless forced.
        app(EmailService::class)->sendAdminNotification($r->fresh());
        Mail::assertSent(AdminRegistrationMail::class, 2);
    }

    public function test_admin_email_can_be_left_blank(): void
    {
        Mail::fake();
        $this->post('/register', $this->registrationData())->assertRedirect('/register/success');
        Mail::assertNotSent(AdminRegistrationMail::class);
        $this->assertNull(Registration::sole()->admin_notified_at);
    }

    public function test_failed_email_is_logged_and_registration_is_kept(): void
    {
        $this->breakSmtp();

        $this->post('/register', $this->registrationData())->assertRedirect('/register/success');

        $r = Registration::with('voucher')->sole();
        $this->assertSame('failed', $r->customer_email_status);
        $this->assertSame('generated', $r->voucher->status);
        $log = EmailLog::sole();
        $this->assertSame('failed', $log->status);
        $this->assertNotEmpty($log->error_message);
        $this->assertStringNotContainsString('SuperSecretPw1', $log->error_message);

        $this->get('/register/success')->assertOk()->assertSee($r->voucher->voucher_code)->assertSee("couldn't email your voucher", false);
    }

    public function test_failed_emails_can_be_retried_with_the_same_code(): void
    {
        $this->breakSmtp();
        $this->post('/register', $this->registrationData());
        $r = Registration::with('voucher')->sole();
        $code = $r->voucher->voucher_code;

        $this->setSettings(['smtp_host' => '']);
        Mail::fake();
        $this->actingAs($this->admin())->post(route('admin.settings.email.retry'))->assertSessionHas('toast');

        $this->assertSame('sent', $r->fresh()->customer_email_status);
        $this->assertSame($code, $r->voucher->fresh()->voucher_code);
        Mail::assertSent(CustomerVoucherMail::class, 1);
    }

    public function test_test_email_success_and_smtp_error_reporting(): void
    {
        $this->actingAs($this->admin());

        Mail::fake();
        $this->post(route('admin.settings.email.test'), ['test_recipient' => 'me@test.local'])->assertSessionHas('toast');
        Mail::assertSent(TestMail::class);
    }

    public function test_smtp_configuration_error_is_reported(): void
    {
        $this->breakSmtp();
        $this->actingAs($this->admin())
            ->post(route('admin.settings.email.test'), ['test_recipient' => 'me@test.local'])
            ->assertSessionHas('toast_error');
        $this->assertSame('failed', EmailLog::sole()->status);
    }

    public function test_smtp_password_is_encrypted_and_never_shown(): void
    {
        $this->actingAs($this->admin())->put(route('admin.settings.email.update'), [
            'smtp_host' => 'smtp.example.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
            'smtp_username' => 'user', 'smtp_password' => 'MyPlainPassword9', 'admin_email_subject' => 'New registration',
        ])->assertSessionHasNoErrors();

        $raw = \App\Models\Setting::where('key', 'smtp_password')->value('value');
        $this->assertNotSame('MyPlainPassword9', $raw);
        $this->assertSame('MyPlainPassword9', setting('smtp_password'));
        $this->get(route('admin.settings.email'))->assertOk()->assertDontSee('MyPlainPassword9');

        // Blank field keeps the saved password.
        $this->put(route('admin.settings.email.update'), ['smtp_host' => 'smtp.example.com', 'admin_email_subject' => 'x', 'smtp_password' => '']);
        $this->assertSame('MyPlainPassword9', setting('smtp_password'));
    }
}
