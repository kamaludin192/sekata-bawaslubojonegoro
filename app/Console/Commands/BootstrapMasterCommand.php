<?php

namespace App\Console\Commands;

use App\Actions\Auth\BootstrapMasterAction;
use Illuminate\Console\Command;

class BootstrapMasterCommand extends Command
{
    protected $signature = 'sekata:bootstrap-master
        {--email=master@bojonegoro.bawaslu.go.id : Email kedinasan akun Master awal}
        {--nama=Pimpinan Bawaslu Bojonegoro : Nama lengkap akun Master awal}';

    protected $description = 'Inisialisasi idempoten 3 Tahun Anggaran awal (2025 ARSIP, 2026 AKTIF, 2027 RENCANA) dan akun Master awal';

    public function handle(BootstrapMasterAction $bootstrapMaster): int
    {
        $result = $bootstrapMaster->execute(
            email: (string) $this->option('email'),
            namaLengkap: (string) $this->option('nama'),
        );

        $this->info("Tahun Anggaran tersedia: {$result->totalTahunAnggaran} (baru dibuat: {$result->tahunAnggaranCreated}, total target RPD: {$result->totalRpdTargets}).");

        if ($result->createdMaster && $result->temporaryPassword !== null) {
            $this->warn('Akun Master awal berhasil dibuat. Catat sandi sementara berikut (hanya tampil SATU KALI):');
            $this->line("  Email    : {$result->masterUser->email}");
            $this->line("  Password : {$result->temporaryPassword}");
        } else {
            $this->line("Akun Master ({$result->masterUser->email}) sudah terdaftar; kredensial yang ada dipertahankan.");
        }

        return self::SUCCESS;
    }
}
