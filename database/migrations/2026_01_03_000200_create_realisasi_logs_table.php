<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realisasi_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('renja_id')
                ->constrained('renja_kegiatan')
                ->restrictOnDelete();
            $table->date('tanggal_realisasi');
            $table->decimal('serapan_sebelum', 15, 2);
            $table->decimal('serapan_sesudah', 15, 2);
            // Negative values represent a downward correction (koreksi turun).
            $table->decimal('selisih_realisasi', 15, 2);
            $table->string('tahap_pencairan', 40)->index();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['renja_id', 'tanggal_realisasi']);
            $table->index('tanggal_realisasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_logs');
    }
};
