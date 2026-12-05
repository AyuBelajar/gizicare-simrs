<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_order_diet', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_order')->constrained('order_diet', 'id_order')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->text('perubahan');   // contoh: "DM 1900 Biasa -> DM 1700 Lunak"
            $table->timestamp('waktu')->useCurrent();

            $table->index(['id_order', 'waktu']);   // kartu riwayat di halaman A7
            $table->index('waktu');                 // dashboard to-do: order diet yang berubah
        });
    }

    public function down(): void { Schema::dropIfExists('riwayat_order_diet'); }
};
