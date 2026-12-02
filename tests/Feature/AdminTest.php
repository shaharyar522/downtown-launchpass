<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSlots();
        Mail::fake();
    }

    private function makeRegistrations(): void
    {
        $slots = TimeSlot::ordered()->pluck('id');
        $this->post('/register', $this->registrationData(['full_name' => 'Alice Green', 'email' => 'alice@example.com', 'phone' => '07700900001', 'visiting_time' => (string) $slots[0]]));
        $this->post('/register', $this->registrationData(['full_name' => 'Bob Stone', 'email' => 'bob@example.com', 'phone' => '07700900002', 'visiting_time' => (string) $slots[1]]));
        $this->post('/register', $this->registrationData(['full_name' => 'Cara Mills', 'email' => 'cara@example.com', 'phone' => '07700900003', 'visiting_time' => 'not_visiting']));
        session()->forget('completed_submission_token');
    }

    public function test_admin_routes_are_protected(): void
    {
        foreach (['/admin/dashboard', '/admin/registrations', '/admin/vouchers', '/admin/time-slots', '/admin/settings/launch',
            '/admin/settings/voucher', '/admin/settings/email', '/admin/settings/general', '/admin/qr-code', '/admin/profile',
            '/admin/registrations/export'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/time-slots', ['start_time' => '10:00', 'end_time' => '11:00'])->assertRedirect('/admin/login');
    }

    public function test_login_and_logout(): void
    {
        $this->admin();

        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'Secret12345'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'nope']);
        }
        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'Secret12345'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_all_admin_pages_render_with_real_statistics(): void
    {
        $this->makeRegistrations();
        $this->actingAs($this->admin());

        $this->get('/admin/dashboard')->assertOk()->assertSee('Alice Green')->assertViewHas('stats', fn ($s) => $s['total'] === 3
            && $s['might_not_visit'] === 1 && $s['expected_visitors'] === 2 && $s['vouchers'] === 3 && $s['vouchers_sent'] === 3);

        foreach (['/admin/registrations', '/admin/registrations/'.Registration::first()->id, '/admin/vouchers', '/admin/time-slots',
            '/admin/settings/launch', '/admin/settings/voucher', '/admin/settings/email', '/admin/settings/general', '/admin/qr-code',
            '/admin/profile', '/admin/settings/voucher/preview/card', '/admin/settings/voucher/preview/simple', '/admin/settings/voucher/preview/both'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/settings/voucher/preview-pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_registration_search_filters_and_status_update(): void
    {
        $this->makeRegistrations();
        $this->actingAs($this->admin());

        $this->get('/admin/registrations?search=bob')->assertSee('Bob Stone')->assertDontSee('Alice Green');
        $this->get('/admin/registrations?search=900003')->assertSee('Cara Mills')->assertDontSee('Bob Stone');
        $this->get('/admin/registrations?slot=not_visiting')->assertSee('Cara Mills')->assertDontSee('Alice Green');

        $bob = Registration::where('full_name', 'Bob Stone')->first();
        $this->patch(route('admin.registrations.status', $bob), ['registration_status' => 'confirmed'])->assertSessionHas('toast');
        $this->assertSame('confirmed', $bob->fresh()->registration_status);
        $this->get('/admin/registrations?status=confirmed')->assertSee('Bob Stone')->assertDontSee('Alice Green');

        $this->patch(route('admin.registrations.status', $bob), ['registration_status' => 'hacked'])->assertSessionHasErrors();
    }

    public function test_registration_can_be_deleted_with_its_voucher(): void
    {
        $this->makeRegistrations();
        $r = Registration::first();

        $this->actingAs($this->admin())->delete(route('admin.registrations.destroy', $r))->assertRedirect(route('admin.registrations.index'));
        $this->assertModelMissing($r);
        $this->assertDatabaseCount('vouchers', 2);
    }

    public function test_export_csv_and_excel_respect_filters(): void
    {
        $this->makeRegistrations();
        $this->actingAs($this->admin());

        $csv = $this->get('/admin/registrations/export?format=csv&search=alice');
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Registration ID', $content);
        $this->assertStringContainsString('Alice Green', $content);
        $this->assertStringNotContainsString('Bob Stone', $content);
        $this->assertStringContainsString(Registration::where('full_name', 'Alice Green')->first()->voucher->voucher_code, $content);

        $xlsx = $this->get('/admin/registrations/export?format=xlsx&slot=not_visiting');
        $xlsx->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $body = $xlsx->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $body);
        $this->assertStringContainsString('Cara Mills', $body);
        $this->assertStringNotContainsString('Alice Green', $body);
    }

    public function test_time_slot_management(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.time-slots.store'), ['start_time' => '21:00', 'end_time' => '22:00'])->assertSessionHas('toast');
        $slot = TimeSlot::where('start_time', 'like', '21:00%')->sole();
        $this->assertSame('9:00 PM – 10:00 PM', $slot->label);
        $this->get('/register')->assertSee('9:00 PM – 10:00 PM');

        $this->put(route('admin.time-slots.update', $slot), ['start_time' => '21:00', 'end_time' => '22:30', 'label' => 'Late night'])->assertSessionHasNoErrors();
        $this->get('/register')->assertSee('Late night');

        $this->patch(route('admin.time-slots.toggle', $slot));
        $this->assertFalse($slot->fresh()->is_active);
        $this->get('/register')->assertDontSee('Late night');

        $this->post(route('admin.time-slots.store'), ['start_time' => '15:00', 'end_time' => '14:00'])->assertSessionHasErrors('end_time');

        $first = TimeSlot::ordered()->first();
        $second = TimeSlot::ordered()->skip(1)->first();
        $this->patch(route('admin.time-slots.move', [$second, 'up']));
        $this->assertSame($second->id, TimeSlot::ordered()->first()->id);

        $this->delete(route('admin.time-slots.destroy', $first))->assertSessionHas('toast');
        $this->assertModelMissing($first);
    }

    public function test_deleting_a_slot_keeps_registration_label(): void
    {
        $this->makeRegistrations();
        $alice = Registration::where('full_name', 'Alice Green')->first();
        $label = $alice->visiting_time_label;

        $this->actingAs($this->admin())->delete(route('admin.time-slots.destroy', $alice->visiting_time_slot_id));

        $this->assertNull($alice->fresh()->visiting_time_slot_id);
        $this->assertSame($label, $alice->fresh()->visiting_time_label);
    }

    public function test_launch_settings_update_the_public_page_and_emails(): void
    {
        $this->actingAs($this->admin())->put(route('admin.settings.launch.update'), [
            'opening_date' => '2027-04-01',
            'form_heading' => 'BIG NEWS IS COMING!',
            'form_description' => 'A brand new description.',
            'announcement_text' => 'Doors open {opening_date}',
            'registration_open' => '1',
            'registration_closed_message' => 'Closed.',
            'success_message' => 'Thanks a lot!',
            'consent_text' => 'I consent.',
            'privacy_policy' => 'Updated privacy text.',
            'terms_conditions' => 'Updated terms text.',
        ])->assertSessionHasNoErrors();

        $this->get('/register')->assertSee('BIG NEWS IS')->assertSee('A brand new description.')->assertSee('Doors open Thursday 1 April 2027')->assertSee('I consent.');
        $this->get('/privacy-policy')->assertSee('Updated privacy text.');
        $this->get('/terms')->assertSee('Updated terms text.');

        $this->post('/register', $this->registrationData());
        $r = Registration::with('voucher')->sole();
        $this->assertStringStartsWith('DT-APR27-', $r->voucher->voucher_code);
        $this->assertStringNotContainsString('1 April 2027', (new \App\Mail\CustomerVoucherMail($r))->render()); // vouchers carry no dates
    }

    public function test_voucher_settings_validation_and_save(): void
    {
        $this->actingAs($this->admin());
        $base = ['voucher_prefix' => 'DT', 'voucher_expiry_mode' => 'opening_date', 'discount_type' => 'percentage', 'voucher_format' => 'both', 'voucher_heading' => 'H',
            'customer_email_subject' => 'S', 'customer_email_intro' => 'I', 'voucher_enabled' => '1'];

        $this->put(route('admin.settings.voucher.update'), $base + ['discount_value' => '150'])->assertSessionHasErrors('discount_value');
        $this->put(route('admin.settings.voucher.update'), array_merge($base, ['discount_type' => 'fixed', 'discount_value' => '150', 'voucher_format' => 'card']))->assertSessionHasNoErrors();

        $this->assertSame('fixed', setting('discount_type'));
        $this->assertSame('card', setting('voucher_format'));
    }

    public function test_general_settings_upload_rejects_non_images(): void
    {
        $this->actingAs($this->admin());
        $file = \Illuminate\Http\UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $this->put(route('admin.settings.general.update'), [
            'restaurant_name' => 'Downtown', 'timezone' => 'Europe/London', 'currency' => 'GBP', 'data_retention_days' => 0, 'logo' => $file,
        ])->assertSessionHasErrors('logo');
    }

    public function test_profile_password_change(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.profile.password'), [
            'current_password' => 'Secret12345', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPassword123', $admin->fresh()->password));
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('admin:create', ['--name' => 'Owner', '--email' => 'owner@test.local', '--password' => 'StrongPass123'])->assertSuccessful();
        $this->assertDatabaseHas('admins', ['email' => 'owner@test.local']);

        $this->artisan('admin:create', ['--name' => 'Owner', '--email' => 'weak@test.local', '--password' => 'short'])->assertFailed();
    }

    public function test_data_retention_purge(): void
    {
        $this->makeRegistrations();
        Registration::where('full_name', 'Alice Green')->update(['created_at' => now()->subDays(400)]);

        $this->setSettings(['data_retention_days' => '0']);
        $this->artisan('registrations:purge')->assertSuccessful();
        $this->assertDatabaseCount('registrations', 3);

        $this->setSettings(['data_retention_days' => '365']);
        $this->artisan('registrations:purge')->assertSuccessful();
        $this->assertDatabaseCount('registrations', 2);
    }
}
