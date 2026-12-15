<?php

namespace Tests\Feature;

use App\Models\Akses_divisi;
use App\Models\Akses_program;
use App\Models\Divisi;
use App\Models\Laporan;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Putaran 2: halaman laporan/divisi wajib login dan hanya untuk admin atau anggota divisi;
 * hapus hanya lewat DELETE; rute mati dibuang; registrasi dibatasi.
 */
class LaporanAccessTest extends TestCase
{
    use RefreshDatabase;

    private Program $program;
    private Divisi $divisiA;
    private Divisi $divisiB;
    private User $anggotaA;
    private User $rekanA;
    private User $anggotaB;
    private Laporan $laporanA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->program = Program::create([
            'judul' => 'P', 'detail' => 'd',
            'periode_mulai' => now()->subWeek()->toDateString(),
            'periode_berakhir' => now()->addMonth()->toDateString(),
        ]);
        $this->divisiA = Divisi::create(['nama_divisi' => 'A', 'detail' => 'd', 'program_id' => $this->program->id]);
        $this->divisiB = Divisi::create(['nama_divisi' => 'B', 'detail' => 'd', 'program_id' => $this->program->id]);
        $this->anggotaA = User::factory()->create(['role' => 'magang', 'name' => 'Anggota A']);
        $this->rekanA = User::factory()->create(['role' => 'magang', 'name' => 'Rekan A']);
        $this->anggotaB = User::factory()->create(['role' => 'magang', 'name' => 'Orang Divisi B']);
        foreach ([[$this->anggotaA, $this->divisiA], [$this->rekanA, $this->divisiA], [$this->anggotaB, $this->divisiB]] as [$u, $d]) {
            Akses_divisi::create(['user_id' => $u->id, 'divisi_id' => $d->id]);
        }
        $this->laporanA = Laporan::createIfNotExists($this->anggotaA->id, $this->divisiA->id);
    }

    private function pagesOfDivisiA(): array
    {
        $p = $this->program->id;
        $d = $this->divisiA->id;

        return [
            '/Lihat-laporan',
            "/Lihat-laporan/Data?user={$this->anggotaA->id}&divisi={$d}",
            '/Detail-laporan/' . $this->laporanA->id,
            "/guest/Program/{$p}/Divisi/{$d}",
            "/Program/{$p}/Divisi/{$d}",
            "/Program/{$p}/Divisi/{$d}/riwayat-laporan",
        ];
    }

    public function test_report_pages_require_login()
    {
        foreach ($this->pagesOfDivisiA() as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_members_and_admin_can_open_division_pages()
    {
        foreach ([$this->rekanA, User::factory()->create(['role' => 'admin'])] as $user) {
            foreach ($this->pagesOfDivisiA() as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }

    public function test_other_division_member_is_forbidden()
    {
        $this->actingAs($this->anggotaB);

        foreach (array_slice($this->pagesOfDivisiA(), 1) as $url) {
            $this->get($url)->assertForbidden();
        }

        // Form pencarian hanya menawarkan divisi & rekan sendiri
        $this->get('/Lihat-laporan')->assertOk()
            ->assertSee('Orang Divisi B')
            ->assertDontSee('Anggota A');
    }

    public function test_dead_routes_are_gone()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->get('/Eksternal/magang-awal-tahun')->assertNotFound();
        $this->get('/rekomendasi')->assertNotFound();
        $this->get('/masternilai')->assertNotFound();
        $this->get('/destroyDivisi/' . $this->divisiB->id)->assertNotFound();
        $this->get('/destroyAksesDivisi/1')->assertNotFound();
        $this->get('/destroyAksesProgram/1')->assertNotFound();
        $this->assertDatabaseHas('divisi', ['id' => $this->divisiB->id]);
    }

    public function test_admin_deletes_with_delete_requests()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $aksesProgram = Akses_program::create(['user_id' => $this->anggotaB->id, 'program_id' => $this->program->id]);
        $aksesDivisi = Akses_divisi::where('user_id', $this->rekanA->id)->first();
        $this->actingAs($admin)->from('/Program');

        $this->delete('/akses-program/' . $aksesProgram->id)->assertRedirect('/Program');
        $this->delete('/akses-divisi/' . $aksesDivisi->id)->assertRedirect('/Program');
        $this->delete('/Divisi/' . $this->divisiB->id)->assertRedirect('/Program');
        $this->delete('/Program/' . $this->program->id)->assertRedirect();

        $this->assertDatabaseMissing('akses_program', ['id' => $aksesProgram->id]);
        $this->assertDatabaseMissing('akses_divisi', ['id' => $aksesDivisi->id]);
        $this->assertDatabaseMissing('divisi', ['id' => $this->divisiB->id]);
        $this->assertDatabaseMissing('program', ['id' => $this->program->id]);
    }

    public function test_delete_links_render_as_delete_requests()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/Program')->assertOk()
            ->assertSee('data-method="delete"', false)
            ->assertDontSee('destroyProgram');
        $this->get("/Program/{$this->program->id}/Divisi/{$this->divisiA->id}")->assertOk()
            ->assertSee('/akses-divisi/', false)
            ->assertDontSee('destroyAksesDivisi');
    }

    public function test_registration_is_throttled()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', ['name' => '', 'email' => 'x', 'password' => '1'])->assertStatus(302);
        }

        $this->post('/register', ['name' => '', 'email' => 'x', 'password' => '1'])->assertStatus(429);
    }
}
