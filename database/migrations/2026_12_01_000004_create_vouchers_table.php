<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('voucher_code', 32)->unique();
            // Snapshot of the offer at issue time, so later settings changes never silently alter issued vouchers.
            $table->string('discount_type', 20); // percentage|fixed
            $table->decimal('discount_value', 8, 2);
            $table->string('currency', 3)->default('GBP');
            $table->string('display_format', 10); // card|simple|both
            $table->string('heading', 100)->nullable();
            $table->string('discount_description')->nullable();
            $table->text('instructions')->nullable();
            $table->text('terms')->nullable();
            $table->timestamp('issued_at');
            $table->date('expires_at')->nullable();
            $table->string('status', 20)->default('generated');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
