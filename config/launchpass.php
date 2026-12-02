<?php

/*
|--------------------------------------------------------------------------
| Downtown LaunchPass configuration
|--------------------------------------------------------------------------
|
| Everything listed under "defaults" is only the INITIAL value of a setting.
| Every one of these values is stored in the `settings` table and can be
| changed by the administrator from the admin panel without touching code.
|
*/

return [

    // Permanent QR redirect slug: https://yourdomain.com/go/{slug}
    // Keep this fixed once QR codes have been printed.
    'qr_slug' => env('QR_SLUG', 'downtown-launch'),

    'statuses' => [
        'new' => 'New',
        'contacted' => 'Contacted',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ],

    'voucher_statuses' => [
        'generated' => 'Generated',
        'sent' => 'Sent',
        'redeemed' => 'Redeemed',
        'expired' => 'Expired',
        'cancelled' => 'Cancelled',
    ],

    'voucher_formats' => [
        'card' => 'Special Voucher Card',
        'simple' => 'Simple Voucher Code',
        'both' => 'Both (Card + Simple Code)',
    ],

    'currencies' => [
        'GBP' => '£',
        'EUR' => '€',
        'USD' => '$',
    ],

    'country_codes' => [
        '+44' => 'United Kingdom (+44)',
        '+353' => 'Ireland (+353)',
        '+1' => 'USA / Canada (+1)',
        '+92' => 'Pakistan (+92)',
        '+91' => 'India (+91)',
        '+880' => 'Bangladesh (+880)',
        '+971' => 'UAE (+971)',
        '+966' => 'Saudi Arabia (+966)',
        '+33' => 'France (+33)',
        '+49' => 'Germany (+49)',
        '+34' => 'Spain (+34)',
        '+39' => 'Italy (+39)',
        '+31' => 'Netherlands (+31)',
        '+48' => 'Poland (+48)',
        '+40' => 'Romania (+40)',
        '+90' => 'Turkey (+90)',
        '+20' => 'Egypt (+20)',
        '+234' => 'Nigeria (+234)',
        '+61' => 'Australia (+61)',
    ],

    'defaults' => [
        // General
        'restaurant_name' => 'Downtown',
        'restaurant_tagline' => 'Good Mood Food',
        'logo_path' => 'images/logo.png',
        'hero_image_path' => 'images/hero.jpg',
        'contact_phone' => '01484 300392',
        'contact_email' => 'hello@downtownff.com',
        'restaurant_address' => '312 Bradford Road, Huddersfield, West Yorkshire, HD1 6LQ',
        'website_url' => 'https://www.downtownff.com',
        'instagram_url' => 'https://www.instagram.com/downtownffuk',
        'timezone' => 'Europe/London',
        'currency' => 'GBP',

        // Launch
        'opening_date' => '2026-12-10',
        'form_heading' => "WE'RE OPENING SOON!",
        'form_description' => 'Be among the first to experience our new location. Register your interest and receive an exclusive launch discount voucher.',
        'announcement_text' => 'Grand opening on {opening_date} — register now to claim your launch discount.',
        'registration_open' => '1',
        'registration_closed_message' => 'Registrations for our launch are now closed. Thank you for your interest — we look forward to seeing you soon!',
        'success_message' => "Thank you for registering! Your launch voucher is below and we've also emailed it to you. We can't wait to see you.",
        'not_visiting_enabled' => '1',
        'not_visiting_label' => 'I might not be able to visit.',
        'consent_text' => 'I agree to Downtown storing my details to send my voucher and opening updates. See our',
        'privacy_policy' => "Downtown collects your name, email address, phone number and expected visiting time only to register your interest in our new location, send you your launch discount voucher and contact you about the opening.\n\nWe do not sell your information or share it with third parties for marketing. Your details are stored securely and are only accessible to authorised Downtown staff.\n\nWe keep registration data only for as long as it is needed for the launch campaign, after which it is deleted. You can ask us to access, correct or delete your information at any time by contacting us using the details below.\n\n[The restaurant should review this text and update it to reflect its own data protection practices.]",
        'terms_conditions' => "This registration is an expression of interest only and is not a table reservation or guaranteed seating.\n\nOne registration per person. Downtown reserves the right to amend or withdraw the launch offer at any time.",
        'data_retention_days' => '0',

        // Voucher
        'voucher_enabled' => '1',
        'voucher_prefix' => 'DT',
        'discount_type' => 'percentage',
        'discount_value' => '10',
        'free_item_name' => 'Burger',
        'voucher_expiry_mode' => 'opening_date', // opening_date = vouchers valid until launch day; custom = use voucher_expiry_date
        'voucher_expiry_date' => '',
        'voucher_format' => 'both',
        'voucher_heading' => 'LAUNCH VOUCHER',
        'voucher_description' => 'your first order at our new location',
        'voucher_instructions' => 'Show this voucher code at the till when you place your order.',
        'voucher_terms' => 'One voucher per customer. Valid for a single in-store order. Cannot be exchanged for cash or used with any other offer. Valid until the end of our launch day.',

        // Email
        'admin_notification_email' => '',
        'mail_from_address' => '',
        'mail_from_name' => 'Downtown',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_encryption' => 'tls',
        'smtp_username' => '',
        'smtp_password' => '',
        'customer_email_subject' => 'Your Downtown Launch Discount Voucher!',
        'customer_email_intro' => "Thank you for registering your interest in our new location, {name}! We're opening on {opening_date} and we can't wait to welcome you.",
        'customer_email_closing' => 'See you soon,\nThe Downtown Team',
        'admin_email_subject' => 'New Restaurant Launch Registration - Downtown',

        // QR
        'qr_enabled' => '1',
        'qr_destination' => '',
    ],

    // Settings that are stored encrypted in the database.
    'encrypted' => ['smtp_password'],
];
