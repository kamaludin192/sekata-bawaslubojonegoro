<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditLogAction;
use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Data\Auth\BootstrapMasterResultData;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\TahunAnggaranStatus;
use App\Enums\UserRole;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class BootstrapMasterAction
{
    private const INITIAL_TAHUN_ANGGARANS = [
        ['tahun' => 2025, 'label' => '2025 (Arsip)', 'status' => TahunAnggaranStatus::Arsip],
        ['tahun' => 2026, 'label' => '2026', 'status' => TahunAnggaranStatus::Aktif],
        ['tahun' => 2027, 'label' => '2027 (Rencana)', 'status' => TahunAnggaranStatus::Rencana],
    ];

    public function __construct(
        private TransactionRunnerInterface $transactions,
        private CreateTahunAnggaranAction $createTahunAnggaran,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(
        string $email = 'master@bojonegoro.bawaslu.go.id',
        string $namaLengkap = 'Pimpinan Bawaslu Bojonegoro',
    ): BootstrapMasterResultData {
        return $this->transactions->run(function () use ($email, $namaLengkap): BootstrapMasterResultData {
            $existingMaster = User::query()->role(UserRole::Master)->first();
            $createdMaster = false;
            $temporaryPassword = null;

            if ($existingMaster === null) {
                $temporaryPassword = $this->generateRandomPassword(16);

                $existingMaster = User::create([
                    'nip' => null,
                    'nama_lengkap' => $namaLengkap,
                    'jabatan' => 'Ketua / Pimpinan Bawaslu',
                    'email' => strtolower(trim($email)),
                    'password' => Hash::make($temporaryPassword),
                    'role' => UserRole::Master,
                    'is_active' => true,
                    'must_change_password' => true,
                    'password_changed_at' => null,
                    'failed_login_attempts' => 0,
                ]);

                $createdMaster = true;
            }

            $tahunAnggaranCreated = 0;

            foreach (self::INITIAL_TAHUN_ANGGARANS as $spec) {
                $ta = TahunAnggaran::query()->where('tahun', $spec['tahun'])->first();

                if ($ta === null) {
                    $this->createTahunAnggaran->execute(new CreateTahunAnggaranData(
                        tahun: $spec['tahun'],
                        label: $spec['label'],
                        status: $spec['status'],
                        actor: $existingMaster,
                        ipAddress: 'cli',
                    ));
                    $tahunAnggaranCreated++;
                } else {
                    foreach (RpdTarget::DEFAULT_CURVE as $index => $persen) {
                        RpdTarget::query()->firstOrCreate(
                            [
                                'tahun_anggaran' => $ta->tahun,
                                'bulan' => $index + 1,
                            ],
                            [
                                'target_kumulatif_persen' => $persen,
                                'updated_by' => $existingMaster->id,
                            ],
                        );
                    }
                }
            }

            if ($createdMaster) {
                $this->recordAuditLog->execute(new AuditLogEntryData(
                    action: 'auth.bootstrap_master',
                    actor: $existingMaster,
                    entityType: 'users',
                    entityId: $existingMaster->id,
                    newValues: [
                        'email' => $existingMaster->email,
                        'role' => $existingMaster->role->value,
                        'must_change_password' => true,
                    ],
                    ipAddress: 'cli',
                ));
            }

            return new BootstrapMasterResultData(
                masterUser: $existingMaster,
                createdMaster: $createdMaster,
                temporaryPassword: $temporaryPassword,
                tahunAnggaranCreated: $tahunAnggaranCreated,
                totalTahunAnggaran: TahunAnggaran::query()->count(),
                totalRpdTargets: RpdTarget::query()->count(),
            );
        });
    }

    private function generateRandomPassword(int $length = 16): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*?';
        $all = $upper.$lower.$digits.$symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
