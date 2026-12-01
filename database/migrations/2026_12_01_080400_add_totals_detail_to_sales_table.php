<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('global_discount_percent', 5, 2)->default(0)->after('discount_total');
            $table->boolean('tax_enabled')->default(true)->after('tax_mode');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['global_discount_percent', 'tax_enabled']);
        });
    }
};
