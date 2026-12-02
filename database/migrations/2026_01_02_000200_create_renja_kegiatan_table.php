<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renja_kegiatan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun_anggaran')->index();
            $table->foreignId('program_id')
                ->nullable()
                ->constrained('program_kerja')
                ->nullOnDelete();
            $table->string('kode_kegiatan', 30);
            $table->string('nama_kegiatan', 255);
            $table->string('kelompok_anggaran', 30)->index();
            $table->string('tipe_kegiatan', 100);
            $table->date('tanggal_kegiatan')->nullable()->index();
            $table->decimal('pagu_semula', 15, 2);
            $table->decimal('pagu', 15, 2);
            $table->decimal('serapan', 15, 2)->default('0.00');
            $table->string('tahap_pencairan', 40)->index();
            $table->string('status_kegiatan', 40)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tahun_anggaran')
                ->references('tahun')
                ->on('tahun_anggarans')
                ->restrictOnDelete();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX idx_renja_kegiatan_kode_active ON renja_kegiatan (kode_kegiatan) WHERE deleted_at IS NULL',
            );
        } else {
            Schema::table('renja_kegiatan', function (Blueprint $table): void {
                $table->index('kode_kegiatan');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS idx_renja_kegiatan_kode_active');
        }

        Schema::dropIfExists('renja_kegiatan');
    }
};
