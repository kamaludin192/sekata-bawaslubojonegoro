<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notulen_lembar_pleno', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun_anggaran')->index();
            $table->string('kode_butir', 30);
            $table->string('nomor_lembar', 80)->index();
            $table->date('tanggal_catat');
            $table->string('pengusul_nama', 120);
            $table->string('jabatan_pengusul', 120);
            $table->string('pokok_bahasan', 255);
            $table->text('catatan_notulen');
            $table->string('status_lembar', 30)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tahun_anggaran')
                ->references('tahun')
                ->on('tahun_anggarans')
                ->restrictOnDelete();
            $table->index(['tahun_anggaran', 'status_lembar']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX idx_notulen_kode_butir_active ON notulen_lembar_pleno (kode_butir) WHERE deleted_at IS NULL',
            );
        } else {
            Schema::table('notulen_lembar_pleno', function (Blueprint $table): void {
                $table->index('kode_butir');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS idx_notulen_kode_butir_active');
        }

        Schema::dropIfExists('notulen_lembar_pleno');
    }
};
