<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->after('global_discount_percent')->constrained()->nullOnDelete();
            $table->string('promo_code', 20)->nullable()->after('promo_id');
            $table->decimal('promo_discount', 12, 2)->default(0)->after('promo_code');
            $table->unsignedInteger('points_redeemed')->default(0)->after('promo_discount');
            $table->unsignedInteger('points_earned')->default(0)->after('points_redeemed');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['promo_id']);
            $table->dropColumn(['promo_id', 'promo_code', 'promo_discount', 'points_redeemed', 'points_earned']);
        });
    }
};
