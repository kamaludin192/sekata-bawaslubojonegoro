<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_verifications', function (Blueprint $table): void {
            $table->id();
            $table->string('verification_code', 32)->unique();
            // No FK to tahun_anggarans: historical verifications must survive a
            // Backup/Restore full-replace of domain tables unchanged.
            $table->unsignedSmallInteger('tahun_anggaran')->index();
            $table->string('report_type', 30)->index();
            $table->json('summary_snapshot');
            $table->char('payload_sha256', 64);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['report_type', 'tahun_anggaran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_verifications');
    }
};
