<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_redirects_to_registration_page_by_default(): void
    {
        $this->get('/go/downtown-launch')->assertRedirect(route('register'))->assertStatus(302);
    }

    public function test_destination_change_applies_without_new_qr(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.qr.update'), ['qr_destination' => 'https://www.downtownff.com/menu', 'qr_enabled' => '1'])
            ->assertSessionHasNoErrors();

        $this->get('/go/downtown-launch')->assertRedirect('https://www.downtownff.com/menu');
    }

    public function test_relative_destination_is_allowed(): void
    {
        $this->setSettings(['qr_destination' => '/privacy-policy']);
        $this->get('/go/downtown-launch')->assertRedirect(url('/privacy-policy'));
    }

    public function test_disabled_qr_shows_unavailable_page(): void
    {
        $this->setSettings(['qr_enabled' => false]);
        $this->get('/go/downtown-launch')->assertStatus(503)->assertSee('currently unavailable');
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/go/something-else')->assertNotFound();
    }

    public function test_unsafe_destinations_are_rejected(): void
    {
        $this->actingAs($this->admin());
        foreach (['javascript:alert(1)', '//evil.example', 'data:text/html,hi', 'ftp://x.example', 'https://user:pw@evil.example', "https://ok.example\n.evil"] as $bad) {
            $this->put(route('admin.qr.update'), ['qr_destination' => $bad, 'qr_enabled' => '1'])->assertSessionHasErrors('qr_destination');
        }

        // Even if an unsafe value got into the database, the redirect falls back to the form.
        $this->setSettings(['qr_destination' => 'javascript:alert(1)']);
        $this->get('/go/downtown-launch')->assertRedirect(route('register'));
    }

    public function test_qr_admin_page_and_downloads(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.qr.index'))->assertOk()->assertSee('<svg', false)->assertSee(url('/go/downtown-launch'));

        $png = $this->get(route('admin.qr.png'));
        $png->assertOk()->assertHeader('content-type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $png->getContent());

        $pdf = $this->get(route('admin.qr.pdf'));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }
}
