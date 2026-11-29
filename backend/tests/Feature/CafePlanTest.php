<?php

namespace Tests\Feature;

use App\Models\Cafe;
use App\Models\CafePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Acceptance criteria fitur Rencana Mampir (lihat PRD.md).
 * "Hari ini" dikunci ke 1 Desember 2026 supaya hasil tes tidak bergantung tanggal laptop.
 */
class CafePlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function wishlistCafe(): Cafe
    {
        return Cafe::factory()->for($this->user)->create(['status' => 'wishlist']);
    }

    /** Buat $n rencana milik user ini mulai dari $start (format Y-m-d), satu per hari */
    private function makePlans(int $n, string $start): void
    {
        for ($i = 0; $i < $n; $i++) {
            CafePlan::factory()->forUser($this->user)->create([
                'planned_on' => Carbon::parse($start)->addDays($i)->toDateString(),
            ]);
        }
    }

    // AC1
    public function test_rencana_untuk_kafe_wishlist_mengembalikan_201(): void
    {
        $cafe = $this->wishlistCafe();

        $this->postJson('/api/plans', [
            'cafe_id' => $cafe->id,
            'planned_on' => '2026-12-02',
            'note' => 'Nugas bareng',
        ])->assertCreated()
            ->assertJsonPath('data.planned_on', '2026-12-02')
            ->assertJsonPath('data.note', 'Nugas bareng')
            ->assertJsonPath('data.cafe.id', $cafe->id)
            ->assertJsonPath('data.cafe.name', $cafe->name);

        $this->assertDatabaseHas('cafe_plans', [
            'user_id' => $this->user->id,
            'cafe_id' => $cafe->id,
            'planned_on' => '2026-12-02',
        ]);
    }

    // AC2 — aturan bisnis: kafe yang sudah dikunjungi tidak bisa direncanakan
    public function test_kafe_yang_sudah_dikunjungi_ditolak_422(): void
    {
        $cafe = Cafe::factory()->visited()->for($this->user)->create();

        $this->postJson('/api/plans', ['cafe_id' => $cafe->id, 'planned_on' => '2026-12-02'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cafe_id']);

        $this->assertDatabaseCount('cafe_plans', 0);
    }

    // AC3
    public function test_tanggal_kemarin_ditolak_422(): void
    {
        $this->postJson('/api/plans', ['cafe_id' => $this->wishlistCafe()->id, 'planned_on' => '2026-11-30'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['planned_on']);
    }

    public function test_tanggal_hari_ini_diterima(): void
    {
        $this->postJson('/api/plans', ['cafe_id' => $this->wishlistCafe()->id, 'planned_on' => '2026-12-01'])
            ->assertCreated();
    }

    // AC4 — aturan bisnis: maksimal 3 rencana aktif
    public function test_rencana_aktif_keempat_ditolak_422(): void
    {
        $this->makePlans(3, '2026-12-01');

        $this->postJson('/api/plans', ['cafe_id' => $this->wishlistCafe()->id, 'planned_on' => '2026-12-10'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['planned_on']);

        $this->assertDatabaseCount('cafe_plans', 3);
    }

    // AC5 — rencana yang tanggalnya sudah lewat tidak dihitung
    public function test_rencana_yang_sudah_lewat_tidak_dihitung(): void
    {
        $this->makePlans(3, '2026-11-20');

        $this->postJson('/api/plans', ['cafe_id' => $this->wishlistCafe()->id, 'planned_on' => '2026-12-10'])
            ->assertCreated();
    }

    // AC6
    public function test_kafe_yang_sama_tidak_bisa_direncanakan_dua_kali(): void
    {
        $cafe = $this->wishlistCafe();
        CafePlan::factory()->create(['user_id' => $this->user->id, 'cafe_id' => $cafe->id, 'planned_on' => '2026-12-05']);

        $this->postJson('/api/plans', ['cafe_id' => $cafe->id, 'planned_on' => '2026-12-06'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cafe_id']);
    }

    public function test_satu_tanggal_hanya_satu_rencana(): void
    {
        $this->makePlans(1, '2026-12-05');

        $this->postJson('/api/plans', ['cafe_id' => $this->wishlistCafe()->id, 'planned_on' => '2026-12-05'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['planned_on']);
    }

    // AC7
    public function test_kafe_milik_orang_lain_ditolak_422(): void
    {
        $cafeOrangLain = Cafe::factory()->create(['status' => 'wishlist']);

        $this->postJson('/api/plans', ['cafe_id' => $cafeOrangLain->id, 'planned_on' => '2026-12-02'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cafe_id']);
    }

    // AC8
    public function test_daftar_hanya_rencana_aktif_milik_sendiri_urut_tanggal(): void
    {
        $this->makePlans(1, '2026-12-09');
        $this->makePlans(1, '2026-12-03');
        $this->makePlans(1, '2026-11-25');       // sudah lewat → tidak tampil
        CafePlan::factory()->create();            // milik orang lain → tidak tampil

        $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.planned_on', '2026-12-03')
            ->assertJsonPath('data.1.planned_on', '2026-12-09');
    }

    // AC9
    public function test_hapus_rencana_sendiri_200(): void
    {
        $plan = CafePlan::factory()->forUser($this->user)->create();

        $this->deleteJson("/api/plans/{$plan->id}")->assertOk();

        $this->assertDatabaseMissing('cafe_plans', ['id' => $plan->id]);
    }

    public function test_hapus_rencana_orang_lain_404(): void
    {
        $plan = CafePlan::factory()->create();

        $this->deleteJson("/api/plans/{$plan->id}")->assertNotFound();

        $this->assertDatabaseHas('cafe_plans', ['id' => $plan->id]);
    }

    // AC10 — ditegakkan foreign key ON DELETE CASCADE
    public function test_hapus_kafe_ikut_menghapus_rencananya(): void
    {
        $plan = CafePlan::factory()->forUser($this->user)->create();

        $this->deleteJson("/api/cafes/{$plan->cafe_id}")->assertOk();

        $this->assertDatabaseMissing('cafe_plans', ['id' => $plan->id]);
    }
}
