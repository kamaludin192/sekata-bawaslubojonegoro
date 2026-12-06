<?php

namespace Tests\Feature\Phase4;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\StatusPleno;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeputusanPlenoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function verifiedUser(string $role = 'user'): User
    {
        $factory = match ($role) {
            'master' => User::factory()->master(),
            'admin' => User::factory()->admin(),
            default => User::factory(),
        };

        return $factory->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function seedTahun(): void
    {
        $this->app->make(CreateTahunAnggaranAction::class)->execute(
            new CreateTahunAnggaranData(
                tahun: 2026,
                label: '2026',
                status: TahunAnggaranStatus::Aktif,
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function keputusanPayload(User $pelaksana, array $overrides = []): array
    {
        return array_merge([
            'tahun_anggaran' => 2026,
            'kode_pleno' => 'PLN-2026-01',
            'nomor_sidang' => 'Pleno Rutin #12/2026',
            'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'Tim pengawasan dibentuk untuk seluruh kecamatan.',
            'pelaksana_id' => $pelaksana->id,
            'tenggat_waktu' => '2026-04-01',
        ], $overrides);
    }

    private function seedKeputusanViaApi(User $master, User $pelaksana, array $overrides = []): KeputusanPleno
    {
        $this->actingVerified($master)
            ->postJson('/api/v1/pleno', $this->keputusanPayload($pelaksana, $overrides))
            ->assertCreated();

        return KeputusanPleno::query()->latest('id')->firstOrFail();
    }

    public function test_only_master_can_create_and_update_keputusan_pleno(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $otherStaff = $this->verifiedUser();

        $this->actingVerified($admin);
        $this->postJson('/api/v1/pleno', $this->keputusanPayload($staff))->assertForbidden();

        $this->actingVerified($staff);
        $this->postJson('/api/v1/pleno', $this->keputusanPayload($staff))->assertForbidden();
        $this->getJson('/api/v1/pleno?ta=2026')->assertOk()->assertJsonCount(0, 'data');

        $keputusan = $this->seedKeputusanViaApi($master, $staff);
        $this->assertSame(StatusPleno::BelumSelesai, $keputusan->status_tindak_lanjut);

        $inactive = User::factory()->create([
            'is_active' => false,
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingVerified($master);
        $this->postJson('/api/v1/pleno', $this->keputusanPayload($inactive, ['kode_pleno' => 'PLN-2026-99']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pelaksana_id');

        $this->actingVerified($admin);
        $this->putJson("/api/v1/pleno/{$keputusan->id}", $this->keputusanPayload($otherStaff))
            ->assertForbidden();

        $this->actingVerified($master)
            ->putJson("/api/v1/pleno/{$keputusan->id}", $this->keputusanPayload($otherStaff, [
                'isi_keputusan' => 'Tim diperluas mencakup dua kecamatan tambahan.',
                'tenggat_waktu' => '2026-04-15',
            ]))
            ->assertOk()
            ->assertJsonPath('data.pelaksana_id', $otherStaff->id)
            ->assertJsonPath('data.isi_keputusan', 'Tim diperluas mencakup dua kecamatan tambahan.')
            ->assertJsonPath('data.tenggat_waktu', '2026-04-15');
    }

    public function test_only_assigned_pelaksana_or_master_can_report_progress(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $otherStaff = $this->verifiedUser();

        $keputusan = $this->seedKeputusanViaApi($master, $staff);

        $this->actingVerified($otherStaff);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
            'status_tindak_lanjut' => 'PROSES',
            'catatan_penyelesaian' => 'Mulai dikerjakan.',
        ])->assertForbidden();

        $this->actingVerified($admin);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
            'status_tindak_lanjut' => 'PROSES',
            'catatan_penyelesaian' => 'Mulai dikerjakan.',
        ])->assertForbidden();

        $this->actingVerified($staff)
            ->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'PROSES',
                'catatan_penyelesaian' => 'Koordinasi awal selesai.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_tindak_lanjut', 'PROSES')
            ->assertJsonPath('data.catatan_penyelesaian', 'Koordinasi awal selesai.')
            ->assertJsonPath('data.is_mine', true);

        $this->actingVerified($master)
            ->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'PROSES',
                'catatan_penyelesaian' => 'Dipantau pimpinan.',
            ])
            ->assertOk();
    }

    public function test_selesai_item_is_locked_for_pelaksana_and_master_reports(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $staff = $this->verifiedUser();

        $keputusan = $this->seedKeputusanViaApi($master, $staff);

        $this->actingVerified($staff)
            ->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'SELESAI',
                'catatan_penyelesaian' => 'Tindak lanjut selesai dilaksanakan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_tindak_lanjut', 'SELESAI');

        $this->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
            'status_tindak_lanjut' => 'PROSES',
            'catatan_penyelesaian' => 'Coba ubah setelah selesai.',
        ])->assertForbidden();

        $this->actingVerified($master);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
            'status_tindak_lanjut' => 'PROSES',
        ])->assertStatus(422)->assertJsonValidationErrors('status_tindak_lanjut');

        $this->putJson("/api/v1/pleno/{$keputusan->id}", $this->keputusanPayload($staff))
            ->assertStatus(422)
            ->assertJsonValidationErrors('keputusan_pleno');

        $this->assertSame(StatusPleno::Selesai, $keputusan->fresh()->status_tindak_lanjut);
    }

    public function test_reopen_is_master_only_with_reason_and_unlocks_item(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();

        $keputusan = $this->seedKeputusanViaApi($master, $staff);

        $this->actingVerified($master);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/reopen", ['alasan' => 'Belum selesai kok.'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status_tindak_lanjut');

        $this->actingVerified($staff)
            ->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'SELESAI',
                'catatan_penyelesaian' => 'Selesai.',
            ])
            ->assertOk();

        $this->actingVerified($admin);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/reopen", ['alasan' => 'Bukti buram.'])
            ->assertForbidden();

        $this->actingVerified($staff);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/reopen", ['alasan' => 'Bukti buram.'])
            ->assertForbidden();

        $this->actingVerified($master);
        $this->postJson("/api/v1/pleno/{$keputusan->id}/reopen", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan');

        $this->postJson("/api/v1/pleno/{$keputusan->id}/reopen", [
            'alasan' => 'Bukti PDF buram, unggah ulang dokumen bertanda tangan.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status_tindak_lanjut', 'PROSES');

        $audit = AuditLog::query()->action('keputusan_pleno.reopened')->latest('id')->firstOrFail();
        $this->assertSame('SELESAI', $audit->old_values['status_tindak_lanjut']);
        $this->assertSame('Bukti PDF buram, unggah ulang dokumen bertanda tangan.', $audit->new_values['alasan']);

        $this->actingVerified($staff)
            ->postJson("/api/v1/pleno/{$keputusan->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'SELESAI',
                'catatan_penyelesaian' => 'Dokumen bertanda tangan diunggah ulang.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_tindak_lanjut', 'SELESAI');
    }

    public function test_archive_is_master_only_and_blocked_when_selesai_or_has_bukti(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();

        $selesai = $this->seedKeputusanViaApi($master, $staff, ['kode_pleno' => 'PLN-2026-01']);
        $this->actingVerified($staff)
            ->postJson("/api/v1/pleno/{$selesai->id}/tindak-lanjut", [
                'status_tindak_lanjut' => 'SELESAI',
            ])
            ->assertOk();

        $this->actingVerified($master);
        $this->deleteJson("/api/v1/pleno/{$selesai->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('status_tindak_lanjut');

        $withBukti = $this->seedKeputusanViaApi($master, $staff, ['kode_pleno' => 'PLN-2026-02']);
        $withBukti->update(['lampiran_bukti' => 'bukti_pleno/2026/550e8400-e29b-41d4-a716-446655440000.pdf']);

        $this->deleteJson("/api/v1/pleno/{$withBukti->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('lampiran_bukti');

        $this->putJson("/api/v1/pleno/{$withBukti->id}", $this->keputusanPayload($staff, [
            'kode_pleno' => 'PLN-2026-02',
        ]))->assertStatus(422)->assertJsonValidationErrors('keputusan_pleno');

        $this->actingVerified($admin);
        $this->deleteJson("/api/v1/pleno/{$withBukti->id}")->assertForbidden();

        $plain = $this->seedKeputusanViaApi($master, $staff, ['kode_pleno' => 'PLN-2026-03']);
        $this->actingVerified($master)
            ->deleteJson("/api/v1/pleno/{$plain->id}")
            ->assertOk();

        $this->assertSoftDeleted('keputusan_pleno', ['id' => $plain->id]);
        $this->assertNull($selesai->fresh()->deleted_at);
        $this->assertNull($withBukti->fresh()->deleted_at);
    }
}
