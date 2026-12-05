<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peringatan', function (Blueprint $table) {
            $table->id('id_peringatan');
            $table->foreignId('id_rawat')->constrained('rawat_inap', 'id_rawat')->cascadeOnDelete();
            $table->enum('jenis', ['bentrok_alergi', 'sisa_makanan']);
            $table->string('pesan', 255);
            $table->enum('status', ['baru', 'ditangani'])->default('baru');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_rawat', 'status']);   // banner monitoring & dashboard to-do
            $table->index(['status', 'jenis']);
        });
    }

    public function down(): void { Schema::dropIfExists('peringatan'); }
};
