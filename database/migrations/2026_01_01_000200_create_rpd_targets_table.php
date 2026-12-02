<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rpd_targets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->unsignedTinyInteger('bulan');
            $table->decimal('target_kumulatif_persen', 5, 2);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun_anggaran', 'bulan']);
            $table->foreign('tahun_anggaran')
                ->references('tahun')
                ->on('tahun_anggarans')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rpd_targets');
    }
};
