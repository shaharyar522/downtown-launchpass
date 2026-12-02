<?php

namespace Tests\Feature;

use App\Mail\AdminRegistrationMail;
use App\Mail\CustomerVoucherMail;
use App\Models\EmailLog;
use App\Models\Registration;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSlots();
        Mail::fake();
    }

    public function test_registration_page_shows_dynamic_slots_and_settings(): void
    {
        $this->setSettings(['opening_date' => '2027-03-05', 'form_heading' => 'GRAND OPENING SOON!']);

        $this->get('/register')
            ->assertOk()
            ->assertSee('GRAND OPENING')
            ->assertSee('5 March 2027')
            ->assertSee('12:00 PM – 1:00 PM')
            ->assertSee('8:00 PM – 9:00 PM')
            ->assertSee('I might not be able to visit.');
    }

    public function test_valid_submission_saves_registration_issues_voucher_and_sends_emails(): void
    {
        $this->setSettings(['admin_notification_email' => 'manager@test.local']);

        $this->post('/register', $this->registrationData(['email' => '  Sarah@Example.COM ']))
            ->assertRedirect('/register/success');

        $registration = Registration::with('voucher')->sole();
        $this->assertSame('sarah@example.com', $registration->email_normalized);
        $this->assertSame('+447700900123', $registration->phone_normalized);
        $this->assertSame('12:00 PM – 1:00 PM', $registration->visiting_time_label);
        $this->assertSame('new', $registration->registration_status);
        $this->assertNotNull($registration->consent_at);
        $this->assertMatchesRegularExpression('/^DT-DEC26-[A-HJ-NP-Z2-9]{5}$/', $registration->voucher->voucher_code);
        $this->assertSame('sent', $registration->customer_email_status);
        $this->assertSame('sent', $registration->voucher->status);
        $this->assertNotNull($registration->admin_notified_at);

        Mail::assertSent(CustomerVoucherMail::class, fn ($m) => $m->hasTo('Sarah@Example.COM'));
        Mail::assertSent(AdminRegistrationMail::class, fn ($m) => $m->hasTo('manager@test.local'));
        $this->assertSame(2, EmailLog::where('status', 'sent')->count());

        $this->get('/register/success')->assertOk()->assertSee($registration->voucher->voucher_code);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->post('/register', $this->registrationData(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_missing_fields_are_rejected(): void
    {
        $this->post('/register', ['_token' => csrf_token()])
            ->assertSessionHasErrors(['full_name', 'email', 'phone', 'visiting_time', 'consent']);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->post('/register', $this->registrationData(['phone' => '12ab']))->assertSessionHasErrors('phone');
        $this->post('/register', $this->registrationData(['phone' => '123']))->assertSessionHasErrors('phone');
    }

    public function test_duplicate_email_is_rejected_case_insensitively(): void
    {
        $this->post('/register', $this->registrationData());
        $this->post('/register', $this->registrationData(['email' => 'SARAH@example.com', 'phone' => '07700 111222']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_duplicate_phone_in_a_different_format_is_rejected(): void
    {
        $this->post('/register', $this->registrationData());
        $this->post('/register', $this->registrationData(['email' => 'other@example.com', 'phone' => '+44 (7700) 900-123']))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_double_submission_with_same_token_creates_only_one_registration(): void
    {
        $data = $this->registrationData();

        $this->post('/register', $data)->assertRedirect('/register/success');
        $this->post('/register', $data)->assertRedirect('/register/success');

        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('vouchers', 1);
        Mail::assertSentCount(1);
    }

    public function test_disabled_time_slot_cannot_be_chosen(): void
    {
        $slot = TimeSlot::ordered()->first();
        $slot->update(['is_active' => false]);

        $this->get('/register')->assertDontSee('<option value="'.$slot->id.'"', false);
        $this->post('/register', $this->registrationData(['visiting_time' => (string) $slot->id]))
            ->assertSessionHasErrors('visiting_time');
    }

    public function test_might_not_visit_option_is_stored_separately(): void
    {
        $this->post('/register', $this->registrationData(['visiting_time' => 'not_visiting']))->assertRedirect('/register/success');

        $r = Registration::sole();
        $this->assertTrue($r->might_not_visit);
        $this->assertNull($r->visiting_time_slot_id);
        $this->assertSame('I might not be able to visit.', $r->visiting_time_label);
    }

    public function test_might_not_visit_option_can_be_disabled(): void
    {
        $this->setSettings(['not_visiting_enabled' => false]);

        $this->get('/register')->assertDontSee('I might not be able to visit.');
        $this->post('/register', $this->registrationData(['visiting_time' => 'not_visiting']))->assertSessionHasErrors('visiting_time');
    }

    public function test_registration_when_closed(): void
    {
        $this->setSettings(['registration_open' => false, 'registration_closed_message' => 'Sorry, we are full!']);

        $this->get('/register')->assertOk()->assertSee('Sorry, we are full!')->assertDontSee('registration-form');
        $this->post('/register', $this->registrationData())->assertRedirect('/register');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_consent_is_required(): void
    {
        $this->post('/register', $this->registrationData(['consent' => null]))->assertSessionHasErrors('consent');
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/register', $this->registrationData(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $this->registrationData(['email' => "x{$i}@example.com", 'phone' => '0770090010'.$i]));
        }
        $this->post('/register', $this->registrationData(['email' => 'six@example.com', 'phone' => '07700900199']))->assertStatus(429);
    }

    public function test_success_page_requires_a_completed_registration(): void
    {
        $this->get('/register/success')->assertRedirect('/register');
    }
}
