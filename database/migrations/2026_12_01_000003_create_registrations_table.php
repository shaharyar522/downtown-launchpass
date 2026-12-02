<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email');
            $table->string('email_normalized')->unique();
            $table->string('phone_country_code', 6);
            $table->string('phone', 20);
            $table->string('phone_normalized', 25)->unique();
            $table->foreignId('visiting_time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            // Snapshot of the label chosen at registration time (kept even if the slot is later edited/deleted).
            $table->string('visiting_time_label', 100);
            $table->boolean('might_not_visit')->default(false);
            $table->string('registration_status', 20)->default('new');
            $table->timestamp('consent_at');
            $table->string('customer_email_status', 20)->default('pending'); // pending|sent|failed
            $table->timestamp('admin_notified_at')->nullable();
            $table->timestamps();

            $table->index('registration_status');
            $table->index('created_at');
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
