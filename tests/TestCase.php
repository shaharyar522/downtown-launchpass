<?php

namespace Tests;

use App\Models\Admin;
use App\Models\TimeSlot;
use App\Services\SettingsService;
use Database\Seeders\TimeSlotSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function seedSlots(): void
    {
        $this->seed(TimeSlotSeeder::class);
    }

    protected function admin(): Admin
    {
        return Admin::firstOrCreate(['email' => 'admin@test.local'], ['name' => 'Test Admin', 'password' => 'Secret12345']);
    }

    protected function setSettings(array $values): void
    {
        app(SettingsService::class)->set($values);
    }

    protected function registrationData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Sarah Ahmed',
            'email' => 'sarah@example.com',
            'phone_country_code' => '+44',
            'phone' => '07700 900123',
            'visiting_time' => (string) TimeSlot::ordered()->first()->id,
            'consent' => '1',
            'submission_token' => 'token-'.uniqid(),
        ], $overrides);
    }
}
