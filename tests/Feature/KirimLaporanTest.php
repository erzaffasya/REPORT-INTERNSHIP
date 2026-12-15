<?php

namespace Tests\Feature;

use App\Models\Akses_divisi;
use App\Models\Divisi;
use App\Models\Laporan;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KirimLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_report_is_created_on_the_last_day_of_the_program()
    {
        Carbon::setTestNow('2026-04-04 10:00:00');

        $program = Program::create([
            'judul' => 'P', 'detail' => 'd',
            'periode_mulai' => '2026-01-05',
            'periode_berakhir' => '2026-04-04',
        ]);
        $divisi = Divisi::create(['nama_divisi' => 'D', 'detail' => 'd', 'program_id' => $program->id]);
        $magang = User::factory()->create(['role' => 'magang']);
        Akses_divisi::create(['user_id' => $magang->id, 'divisi_id' => $divisi->id]);

        $this->artisan('laporan:create-weekly')->assertSuccessful();

        $this->assertSame(1, Laporan::where('user_id', $magang->id)->count());

        Carbon::setTestNow();
    }
}
