<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kunci idempotency untuk transaksi kasir: satu kunci yang
     * dikirim ulang tidak boleh membuat dua transaksi. Satu kunci
     * hanya berlaku untuk satu pengguna dan satu endpoint.
     */
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->string('endpoint', 100);
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'key', 'endpoint']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
