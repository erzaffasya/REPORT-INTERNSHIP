<?php

namespace Tests\Feature;

use App\Models\Akses_divisi;
use App\Models\BeritaAcara;
use App\Models\Divisi;
use App\Models\Laporan;
use App\Models\NilaiUsers;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function program(): Program
    {
        return Program::create([
            'judul' => 'Program Uji',
            'detail' => 'detail',
            'periode_mulai' => now()->subWeek()->toDateString(),
            'periode_berakhir' => now()->addMonth()->toDateString(),
            'status' => true,
        ]);
    }

    private function divisi(Program $program, string $nama = 'Divisi Uji'): Divisi
    {
        return Divisi::create(['nama_divisi' => $nama, 'detail' => 'd', 'status' => 1, 'program_id' => $program->id]);
    }

    private function member(User $user, Divisi $divisi): void
    {
        Akses_divisi::create(['user_id' => $user->id, 'divisi_id' => $divisi->id]);
        NilaiUsers::create(['user_id' => $user->id, 'divisi_id' => $divisi->id]);
    }

    public function test_guest_cannot_delete_program_or_open_old_unprotected_routes()
    {
        $program = $this->program();

        $this->delete('/Program/' . $program->id)->assertStatus(405);
        $this->get('/laporan')->assertNotFound();
        $this->actingAs($this->user('admin'))->get('/cetaknilai')->assertNotFound();
        auth()->logout();
        $this->get('/destroyProgram/' . $program->id)->assertRedirect('/login');

        $this->assertDatabaseHas('program', ['id' => $program->id]);
    }

    public function test_magang_cannot_use_admin_endpoints()
    {
        $magang = $this->user('magang');
        $other = $this->user('magang');
        $program = $this->program();
        $divisi = $this->divisi($program);

        $this->actingAs($magang);

        $this->get('/user')->assertForbidden();
        $this->put('/updateUser/' . $magang->id, [
            'name' => $magang->name, 'email' => $magang->email, 'role' => 'admin',
        ])->assertForbidden();
        $this->delete('/deleteUser/' . $other->id)->assertForbidden();
        $this->post('/storeUser', [
            'name' => 'x', 'email' => 'x@x.test', 'password' => 'secret', 'role' => 'admin',
        ])->assertForbidden();
        $this->get('/destroyProgram/' . $program->id)->assertForbidden();
        $this->get('/destroyDivisi/' . $divisi->id)->assertForbidden();
        $this->get('/Program/create')->assertForbidden();
        $this->get('/talent')->assertForbidden();
        $this->post('/berita-acara/' . $divisi->id, ['judul' => 'j', 'deskripsi' => 'd'])->assertForbidden();
        $this->post('/penilaian', ['id' => 1])->assertForbidden();
        $this->get('/laporan-manual')->assertForbidden();

        $this->assertSame('magang', $magang->fresh()->role);
        $this->assertDatabaseHas('users', ['id' => $other->id]);
        $this->assertDatabaseHas('program', ['id' => $program->id]);
        $this->assertDatabaseHas('divisi', ['id' => $divisi->id]);
    }

    public function test_magang_can_still_open_own_pages()
    {
        $magang = $this->user('magang');
        $program = $this->program();
        $divisi = $this->divisi($program);
        $this->member($magang, $divisi);

        $this->actingAs($magang);

        $this->get('/dashboard')->assertOk();
        $this->get('/Program')->assertOk()->assertDontSee('Tambah Program');
        $this->get('/Program/' . $program->id)->assertOk();
        $this->get('/Divisi/' . $divisi->id . '/Laporan')->assertOk();
        $this->get('/Program/' . $program->id . '/Divisi/' . $divisi->id)->assertOk();
    }

    public function test_admin_can_open_admin_pages()
    {
        $admin = $this->user('admin');
        $program = $this->program();

        $this->actingAs($admin);

        $this->get('/user')->assertOk();
        $this->get('/talent')->assertOk();
        $this->get('/Program')->assertOk()->assertSee('Tambah Program');
        $this->get('/Program/create')->assertOk();
        $this->get('/Program/' . $program->id)->assertOk();
    }

    public function test_magang_cannot_edit_someone_elses_report()
    {
        $owner = $this->user('magang');
        $intruder = $this->user('magang');
        $divisi = $this->divisi($this->program());
        $laporan = Laporan::createIfNotExists($owner->id, $divisi->id);

        $this->actingAs($intruder)
            ->put('/updateLaporan/' . $laporan->id, ['senin' => 'diubah orang lain'])
            ->assertForbidden();
        $this->assertNull($laporan->fresh()->senin);

        $this->actingAs($owner)
            ->put('/updateLaporan/' . $laporan->id, ['senin' => '<p>isi sendiri</p>'])
            ->assertRedirect();
        $this->assertSame('<p>isi sendiri</p>', $laporan->fresh()->senin);
    }

    public function test_magang_can_only_print_own_grade()
    {
        $magang = $this->user('magang');
        $other = $this->user('magang');
        $program = $this->program();
        $divisi = $this->divisi($program);
        $this->member($magang, $divisi);
        $this->member($other, $divisi);

        $this->actingAs($magang);

        $this->get("/cetak-nilai/{$other->id}/{$divisi->id}/{$program->id}")->assertForbidden();
        $this->get("/cetak-nilai/{$magang->id}/{$divisi->id}/{$program->id}")->assertOk();
    }

    public function test_admin_edit_without_password_keeps_password()
    {
        $admin = $this->user('admin');
        $magang = User::factory()->create(['role' => 'magang', 'password' => Hash::make('sandi-lama-123')]);

        // Halaman edit pengguna (/user/{id}) tidak punya kolom sandi
        $this->actingAs($admin)->put('/updateUser/' . $magang->id, [
            'name' => $magang->name,
            'email' => $magang->email,
            'role' => 'magang',
            'nim' => '123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('sandi-lama-123', $magang->fresh()->password));
        $this->assertSame('123', $magang->fresh()->nim);

        $this->put('/updateUser/' . $magang->id, [
            'name' => $magang->name,
            'email' => $magang->email,
            'role' => 'magang',
            'password' => 'sandi-baru-456',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('sandi-baru-456', $magang->fresh()->password));
    }

    public function test_removing_member_from_one_division_keeps_grades_elsewhere()
    {
        $admin = $this->user('admin');
        $magang = $this->user('magang');
        $program = $this->program();
        $divisiA = $this->divisi($program, 'A');
        $divisiB = $this->divisi($program, 'B');
        $this->member($magang, $divisiA);
        $this->member($magang, $divisiB);
        $akses = Akses_divisi::where('divisi_id', $divisiA->id)->first();

        $this->actingAs($admin)->get('/destroyAksesDivisi/' . $akses->id)->assertRedirect();

        $this->assertDatabaseMissing('akses_divisi', ['id' => $akses->id]);
        $this->assertDatabaseMissing('nilai_users', ['user_id' => $magang->id, 'divisi_id' => $divisiA->id]);
        $this->assertDatabaseHas('nilai_users', ['user_id' => $magang->id, 'divisi_id' => $divisiB->id]);
    }

    public function test_manual_weekly_report_trigger_is_idempotent_and_marks_new()
    {
        $admin = $this->user('admin');
        $magang = $this->user('magang');
        $divisi = $this->divisi($this->program());
        $this->member($magang, $divisi);

        $this->actingAs($admin)->from('/dashboard')->get('/laporan-manual')->assertRedirect('/dashboard');
        $this->get('/laporan-manual');

        $this->assertSame(1, Laporan::where('user_id', $magang->id)->count());
        $laporan = Laporan::where('user_id', $magang->id)->first();
        $this->assertSame(Laporan::STATUS_NEW, $laporan->isVerif);
        $this->assertSame(Laporan::getMondayOfWeek()->toDateString(), $laporan->week_start_date->toDateString());
    }

    public function test_berita_acara_store_only_takes_title_and_description()
    {
        $admin = $this->user('admin');
        $program = $this->program();
        $divisi = $this->divisi($program);
        $lain = $this->divisi($program, 'Lain');

        $this->actingAs($admin)->post('/berita-acara/' . $divisi->id, [
            'judul' => 'Rapat',
            'deskripsi' => 'Isi',
            'divisi_id' => $lain->id,
            'id' => 999,
        ])->assertRedirect();

        $berita = BeritaAcara::sole();
        $this->assertSame($divisi->id, (int) $berita->divisi_id);
        $this->assertNotSame(999, $berita->id);

        $this->post('/berita-acara/' . $divisi->id, ['judul' => ''])->assertSessionHasErrors(['judul', 'deskripsi']);
    }
}
