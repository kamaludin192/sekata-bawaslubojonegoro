<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerja', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun_anggaran')->index();
            $table->string('kode_program', 30);
            $table->string('nama_program', 255);
            $table->string('penanggung_jawab', 120);
            $table->string('target_output', 255);
            $table->unsignedTinyInteger('capaian_persen')->default(0);
            $table->string('status_program', 30)->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tahun_anggaran')
                ->references('tahun')
                ->on('tahun_anggarans')
                ->restrictOnDelete();
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX idx_program_kerja_kode_active ON program_kerja (kode_program) WHERE deleted_at IS NULL',
            );
        } else {
            Schema::table('program_kerja', function (Blueprint $table): void {
                $table->index('kode_program');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS idx_program_kerja_kode_active');
        }

        Schema::dropIfExists('program_kerja');
    }
};
