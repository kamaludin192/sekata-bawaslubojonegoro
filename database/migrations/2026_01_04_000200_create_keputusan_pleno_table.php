<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keputusan_pleno', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_pleno', 30);
            $table->unsignedSmallInteger('tahun_anggaran')->index();
            $table->foreignId('notulen_id')
                ->nullable()
                ->constrained('notulen_lembar_pleno')
                ->nullOnDelete();
            $table->string('asal_usulan', 160)->nullable();
            $table->string('nomor_sidang', 80)->index();
            $table->date('tanggal_rapat');
            $table->text('isi_keputusan');
            $table->foreignId('pelaksana_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->date('tenggat_waktu');
            $table->string('status_tindak_lanjut', 30)->index();
            $table->string('lampiran_bukti', 255)->nullable();
            $table->string('lampiran_original_name', 255)->nullable();
            $table->string('lampiran_mime', 80)->nullable();
            $table->text('catatan_penyelesaian')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tahun_anggaran')
                ->references('tahun')
                ->on('tahun_anggarans')
                ->restrictOnDelete();
            $table->index(['tahun_anggaran', 'status_tindak_lanjut']);
            $table->index(['pelaksana_id', 'status_tindak_lanjut']);
            $table->index('tenggat_waktu');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX idx_keputusan_kode_pleno_active ON keputusan_pleno (kode_pleno) WHERE deleted_at IS NULL',
            );
        } else {
            Schema::table('keputusan_pleno', function (Blueprint $table): void {
                $table->index('kode_pleno');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS idx_keputusan_kode_pleno_active');
        }

        Schema::dropIfExists('keputusan_pleno');
    }
};
