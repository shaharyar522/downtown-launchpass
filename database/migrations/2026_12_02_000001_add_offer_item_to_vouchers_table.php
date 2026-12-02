<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Free-item offers (e.g. "1 FREE Burger") store the item name on each issued voucher. */
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('offer_item', 100)->nullable()->after('discount_value');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn('offer_item');
        });
    }
};
