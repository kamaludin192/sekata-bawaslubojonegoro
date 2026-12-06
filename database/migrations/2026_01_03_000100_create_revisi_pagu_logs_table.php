<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisi_pagu_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('renja_id')
                ->constrained('renja_kegiatan')
                ->restrictOnDelete();
            $table->string('nomor_revisi', 80);
            $table->decimal('pagu_sebelum', 15, 2);
            $table->decimal('pagu_sesudah', 15, 2);
            $table->text('keterangan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['renja_id', 'created_at']);
            $table->index('nomor_revisi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisi_pagu_logs');
    }
};
