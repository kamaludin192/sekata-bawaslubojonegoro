<?php

namespace Tests\Feature\Phase4;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\StatusLembar;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotulenAndLembarPlenoTest extends TestCase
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
    private function notulenPayload(array $overrides = []): array
    {
        return array_merge([
            'tahun_anggaran' => 2026,
            'kode_butir' => 'NTL-2026-01',
            'nomor_lembar' => 'Lembar Pleno #01/2026',
            'tanggal_catat' => '2026-03-10',
            'pengusul_nama' => 'Sekretaris Bawaslu',
            'jabatan_pengusul' => 'Kepala Sekretariat',
            'pokok_bahasan' => 'Kesiapan pengawasan tahapan',
            'catatan_notulen' => 'Usulan tindak lanjut pengawasan lapangan.',
        ], $overrides);
    }

    private function seedNotulen(array $overrides = []): NotulenLembarPleno
    {
        return NotulenLembarPleno::create(array_merge([
            'tahun_anggaran' => 2026,
            'kode_butir' => 'NTL-2026-01',
            'nomor_lembar' => 'Lembar Pleno #01/2026',
            'tanggal_catat' => '2026-03-10',
            'pengusul_nama' => 'Sekretaris Bawaslu',
            'jabatan_pengusul' => 'Kepala Sekretariat',
            'pokok_bahasan' => 'Kesiapan pengawasan tahapan',
            'catatan_notulen' => 'Usulan tindak lanjut pengawasan lapangan.',
            'status_lembar' => StatusLembar::DicatatNotulen,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function ratifyPayload(User $pelaksana, array $overrides = []): array
    {
        return array_merge([
            'kode_pleno' => 'PLN-2026-01',
            'nomor_sidang' => 'Pleno Rutin #12/2026',
            'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'Tim pengawasan dibentuk untuk seluruh kecamatan.',
            'pelaksana_id' => $pelaksana->id,
            'tenggat_waktu' => '2026-04-01',
        ], $overrides);
    }

    public function test_admin_can_create_and_update_notulen_while_user_is_read_only(): void
    {
        $this->seedTahun();
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();

        $this->actingVerified($admin)
            ->postJson('/api/v1/notulen', $this->notulenPayload())
            ->assertCreated()
            ->assertJsonPath('data.kode_butir', 'NTL-2026-01')
            ->assertJsonPath('data.status_lembar', 'DICATAT NOTULEN');

        $audit = AuditLog::query()->action('notulen.created')->latest('id')->firstOrFail();
        $this->assertSame('NTL-2026-01', $audit->new_values['kode_butir']);

        $notulen = NotulenLembarPleno::query()->firstOrFail();

        $this->actingVerified($staff);
        $this->getJson('/api/v1/notulen?ta=2026')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/notulen', $this->notulenPayload(['kode_butir' => 'NTL-2026-99']))
            ->assertForbidden();

        $this->actingVerified($admin);
        $this->putJson("/api/v1/notulen/{$notulen->id}", $this->notulenPayload([
            'pokok_bahasan' => 'Kesiapan pengawasan tahapan (revisi)',
        ]))->assertOk()->assertJsonPath('data.pokok_bahasan', 'Kesiapan pengawasan tahapan (revisi)');

        $this->actingVerified($staff);
        $this->putJson("/api/v1/notulen/{$notulen->id}", $this->notulenPayload())->assertForbidden();

        $this->actingVerified($admin);
        $this->postJson('/api/v1/notulen', $this->notulenPayload())->assertStatus(422)
            ->assertJsonValidationErrors('kode_butir');
    }

    public function test_only_master_can_ratify_notulen_into_keputusan_pleno(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $notulen = $this->seedNotulen();

        $this->actingVerified($admin);
        $this->postJson("/api/v1/notulen/{$notulen->id}/promote", $this->ratifyPayload($staff))
            ->assertForbidden();

        $this->actingVerified($staff);
        $this->postJson("/api/v1/notulen/{$notulen->id}/promote", $this->ratifyPayload($staff))
            ->assertForbidden();

        $this->assertSame(0, KeputusanPleno::query()->count());

        $this->actingVerified($master)
            ->postJson("/api/v1/notulen/{$notulen->id}/promote", $this->ratifyPayload($staff))
            ->assertCreated()
            ->assertJsonPath('data.keputusan_pleno.kode_pleno', 'PLN-2026-01')
            ->assertJsonPath('data.keputusan_pleno.pelaksana_id', $staff->id)
            ->assertJsonPath('data.keputusan_pleno.status_tindak_lanjut', 'BELUM SELESAI')
            ->assertJsonPath('data.notulen.status_lembar', 'MASUK PLENO');

        $this->assertSame(StatusLembar::MasukPleno, $notulen->fresh()->status_lembar);
        $this->assertDatabaseHas('keputusan_pleno', [
            'notulen_id' => $notulen->id,
            'pelaksana_id' => $staff->id,
        ]);

        $audit = AuditLog::query()->action('notulen.ratified')->latest('id')->firstOrFail();
        $this->assertSame('PLN-2026-01', $audit->new_values['kode_pleno']);

        $this->postJson("/api/v1/notulen/{$notulen->id}/promote", $this->ratifyPayload($staff, [
            'kode_pleno' => 'PLN-2026-02',
        ]))->assertStatus(422);

        $this->assertSame(1, KeputusanPleno::query()->count());
    }

    public function test_ratify_rejects_inactive_pelaksana(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $inactive = User::factory()->create([
            'is_active' => false,
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $notulen = $this->seedNotulen();

        $this->actingVerified($master)
            ->postJson("/api/v1/notulen/{$notulen->id}/promote", $this->ratifyPayload($inactive))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pelaksana_id');

        $this->assertSame(0, KeputusanPleno::query()->count());
        $this->assertSame(StatusLembar::DicatatNotulen, $notulen->fresh()->status_lembar);
    }

    public function test_notulen_in_masuk_pleno_cannot_be_edited_or_archived(): void
    {
        $this->seedTahun();
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $notulen = $this->seedNotulen([
            'status_lembar' => StatusLembar::MasukPleno,
        ]);

        $this->actingVerified($admin);
        $this->putJson("/api/v1/notulen/{$notulen->id}", $this->notulenPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('status_lembar');

        $this->deleteJson("/api/v1/notulen/{$notulen->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('status_lembar');

        $this->actingVerified($staff);
        $this->putJson("/api/v1/notulen/{$notulen->id}", $this->notulenPayload())->assertForbidden();

        $this->assertNull($notulen->fresh()->deleted_at);
    }

    public function test_admin_can_archive_notulen_and_reuse_kode_butir_afterwards(): void
    {
        $this->seedTahun();
        $admin = $this->verifiedUser('admin');
        $notulen = $this->seedNotulen();

        $this->actingVerified($admin)
            ->deleteJson("/api/v1/notulen/{$notulen->id}")
            ->assertOk();

        $this->assertSoftDeleted('notulen_lembar_pleno', ['id' => $notulen->id]);

        $this->postJson('/api/v1/notulen', $this->notulenPayload())->assertCreated();

        $this->getJson('/api/v1/notulen?ta=2026')->assertOk()->assertJsonCount(1, 'data');
    }
}
