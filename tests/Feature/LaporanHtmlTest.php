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
        $this->assertStringContainsString('<li style="color: red;">butir</li>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertSame('', Laporan::sanitizeHtml(null));
    }

    public function test_style_only_keeps_text_and_table_formatting()
    {
        $overlay = '<div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 9999; background-color: white">Login ulang</div>';
        $clean = Laporan::sanitizeHtml($overlay);

        $this->assertStringNotContainsString('position', $clean);
        $this->assertStringNotContainsString('z-index', $clean);
        $this->assertStringContainsString('width: 100%; height: 100%; background-color: white;', $clean);

        $clean = Laporan::sanitizeHtml('<p style="background-color: url(https://evil.test/x.png); color: red">a</p>'
            . '<p style="color: expression(alert(1))">b</p><p style="font-weight: bold; color: re\\64">c</p>');

        $this->assertStringNotContainsString('url(', $clean);
        $this->assertStringNotContainsString('expression', $clean);
        $this->assertStringNotContainsString('\\', $clean);
        $this->assertStringContainsString('<p style="color: red;">a</p>', $clean);
        $this->assertStringContainsString('<p>b</p>', $clean);
        $this->assertStringContainsString('<p style="font-weight: bold;">c</p>', $clean);
    }

    public function test_table_border_kept_and_ids_dropped()
    {
        $clean = Laporan::sanitizeHtml('<table border="1" style="border-collapse: collapse; border: 1px solid #000"><tr><td id="login-form" style="vertical-align: top">x</td></tr></table>');

        $this->assertStringContainsString('border="1"', $clean);
        $this->assertStringContainsString('border-collapse: collapse; border: 1px solid #000;', $clean);
        $this->assertStringContainsString('vertical-align: top', $clean);
        $this->assertStringNotContainsString('id=', $clean);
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
            // Isi editor TinyMCE (textarea) juga harus sudah bersih
            $this->assertStringNotContainsString('&lt;script', $html, $url);
        }
    }
}
