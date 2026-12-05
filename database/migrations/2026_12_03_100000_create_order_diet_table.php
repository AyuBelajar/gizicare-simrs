<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_diet', function (Blueprint $table) {
            $table->id('id_order');
            $table->foreignId('id_rawat')->constrained('rawat_inap', 'id_rawat')->restrictOnDelete();
            $table->foreignId('id_diet')->constrained('jenis_diet', 'id_diet')->restrictOnDelete();
            $table->foreignId('id_bentuk')->constrained('bentuk_makanan', 'id_bentuk')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->date('tgl_mulai');
            $table->date('tgl_selesai')->nullable();   // kosong = sampai diubah
            $table->enum('status', ['aktif', 'selesai', 'batal'])->default('aktif');
            $table->text('catatan')->nullable();       // catatan untuk dapur

            $table->index(['id_rawat', 'status']);                      // diet aktif pasien ini
            $table->index(['status', 'tgl_mulai', 'tgl_selesai']);      // rekap porsi & laporan per periode
            $table->index(['id_diet', 'id_bentuk']);                    // group by jenis diet x bentuk
        });

        // Satu rawat inap hanya boleh punya satu order diet aktif.
        // Saat diet diubah: order lama jadi status selesai + diisi tgl_selesai, baru order baru dibuat.
        DB::statement(
            'CREATE UNIQUE INDEX order_diet_satu_aktif_per_rawat ON order_diet (id_rawat) WHERE status = \'aktif\''
        );
    }

    public function down(): void { Schema::dropIfExists('order_diet'); }
};
