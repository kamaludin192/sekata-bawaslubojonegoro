<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nip', 30)->nullable();
            $table->string('nama_lengkap', 120);
            $table->string('jabatan', 120)->default('Staf Pelaksana');
            $table->string('email', 120)->unique();
            $table->string('password');
            $table->string('role', 20)->default('User')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('last_totp_step')->nullable();
            $table->boolean('must_change_password')->default(true);
            $table->timestamp('password_changed_at')->nullable();
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX idx_users_single_active_admin ON users (role) WHERE role = 'Admin' AND is_active = 1");
        } elseif ($driver === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX idx_users_single_active_admin ON users (role) WHERE role = 'Admin' AND is_active IS TRUE");
        }

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
