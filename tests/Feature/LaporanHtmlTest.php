<?php

namespace Tests\Feature;

use App\Models\Akses_divisi;
use App\Models\Divisi;
use App\Models\Laporan;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanHtmlTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = '<p><strong>Tebal</strong> <em>miring</em></p><script>alert("xss")</script>'
        . '<img src="x" onerror="alert(1)"><a href="javascript:alert(2)">klik</a>';

    public function test_sanitizer_drops_scripts_but_keeps_formatting()
    {
        $clean = Laporan::sanitizeHtml(self::PAYLOAD . '<ul><li style="color: red">butir</li></ul>');

        $this->assertStringContainsString('<strong>Tebal</strong>', $clean);
        $this->assertStringContainsString('<em>miring</em>', $clean);
        $this->assertStringContainsString('<li style="color: red">butir</li>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertSame('', Laporan::sanitizeHtml(null));
    }

    public function test_long_reports_are_not_truncated()
    {
        $long = '<p>' . str_repeat('a', 50000) . '</p>';

        $this->assertSame($long, Laporan::sanitizeHtml($long));
    }

    public function test_report_pages_do_not_render_injected_script()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $magang = User::factory()->create(['role' => 'magang']);
        $program = Program::create([
            'judul' => 'P', 'detail' => 'd',
            'periode_mulai' => now()->subWeek()->toDateString(),
            'periode_berakhir' => now()->addMonth()->toDateString(),
        ]);
        $divisi = Divisi::create(['nama_divisi' => 'D', 'detail' => 'd', 'program_id' => $program->id]);
        Akses_divisi::create(['user_id' => $magang->id, 'divisi_id' => $divisi->id]);
        $laporan = Laporan::createIfNotExists($magang->id, $divisi->id);
        $laporan->update(['senin' => self::PAYLOAD, 'mingguan' => self::PAYLOAD]);

        $pages = [
            [$magang, '/view-laporan/' . $laporan->id],
            [$admin, '/view-laporan/' . $laporan->id],
            [$admin, "/Program/{$program->id}/Divisi/{$divisi->id}"],
            [$admin, "/Program/{$program->id}/Divisi/{$divisi->id}/riwayat-laporan"],
            [null, '/Detail-laporan/' . $laporan->id],
        ];

        foreach ($pages as [$user, $url]) {
            $user ? $this->actingAs($user) : auth()->logout();
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('Tebal', $html, $url);
            $this->assertStringNotContainsString('alert("xss")', $html, $url);
            $this->assertStringNotContainsString('onerror="alert(1)"', $html, $url);
        }
    }
}
