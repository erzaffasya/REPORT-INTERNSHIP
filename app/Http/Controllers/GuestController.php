<?php

namespace App\Http\Controllers;

use App\Models\Akses_divisi;
use App\Models\Divisi;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman "lihat laporan" (dulu publik tanpa login). Kini wajib login:
 * admin melihat semua, peserta hanya divisi yang ia ikuti.
 */
class GuestController extends Controller
{
    public function show($program, $divisi)
    {
        $Divisi = Divisi::findOrFail($divisi);
        abort_unless(Auth::user()->canAccessDivisi($Divisi->id), 403);

        $Akses_divisi = Akses_divisi::where('divisi_id', $Divisi->id)->get();
        $Laporan = Laporan::where('divisi_id', $Divisi->id)->get();

        return view('guest.divisi', compact('Divisi', 'Laporan', 'Akses_divisi'))
            ->with('i', (request()->input('page', 1) - 1) * 5);
    }

    public function lihatlaporan()
    {
        [$User, $Divisi] = $this->visibleUsersAndDivisions();
        $LaporanHarian = null;

        return view('guest.laporan', compact('User', 'Divisi', 'LaporanHarian'));
    }

    public function carilaporan(Request $request)
    {
        $request->validate([
            'user' => 'required|integer',
            'divisi' => 'required|integer',
        ]);
        abort_unless(Auth::user()->canAccessDivisi($request->divisi), 403);

        [$User, $Divisi] = $this->visibleUsersAndDivisions();
        $LaporanHarian = Laporan::where('user_id', $request->user)->where('divisi_id', $request->divisi)->get();

        return view('guest.laporan', compact('User', 'Divisi', 'LaporanHarian'));
    }

    public function detaillaporan($id)
    {
        $laporan = Laporan::findOrFail($id);
        abort_unless(
            (int) $laporan->user_id === (int) Auth::id() || Auth::user()->canAccessDivisi($laporan->divisi_id),
            403
        );

        return view('guest.view', compact('laporan'));
    }

    /**
     * Pilihan nama & divisi di form: admin semua, peserta hanya divisinya dan rekan di dalamnya.
     */
    private function visibleUsersAndDivisions(): array
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return [User::orderBy('name')->get(), Divisi::all()];
        }

        $divisiIds = Akses_divisi::where('user_id', $user->id)->pluck('divisi_id');
        $userIds = Akses_divisi::whereIn('divisi_id', $divisiIds)->pluck('user_id');

        return [
            User::whereIn('id', $userIds)->orderBy('name')->get(),
            Divisi::whereIn('id', $divisiIds)->get(),
        ];
    }
}
