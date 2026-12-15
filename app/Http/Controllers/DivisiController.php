<?php

namespace App\Http\Controllers;

use App\Models\Akses_divisi;
use App\Models\Divisi;
use App\Models\Laporan;
use Carbon\Carbon;
use App\Models\BeritaAcara;
use App\Models\Talent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DivisiController extends Controller
{
    public function index()
    {
        $Divisi = Divisi::all();
        return view('admin.divisi.index', compact('Divisi'))
            ->with('i', (request()->input('page', 1) - 1) * 5);
    }

    public function create()
    {
        return view('admin.divisi.tambah');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_divisi' => 'required',
            'detail' => 'required',
        ]);

        Divisi::create([
            'nama_divisi' => $request->nama_divisi,
            'detail' => $request->detail,
            'status' => $request->status,
            'program_id' => $request->program_id,
        ]);
        return back();
    }
    public function show($program, $divisi)
    {
        $Divisi = $this->authorizedDivisi($divisi);
        $Akses_divisi = Akses_divisi::where('divisi_id', $Divisi->id)->get();
        $beritaAcara = BeritaAcara::where('divisi_id', $Divisi->id)->orderBy('created_at', 'desc')->limit(3)->get();
        $Laporan = Laporan::where('divisi_id', $Divisi->id)->get();
        return view('admin.divisi.show', compact('Divisi', 'Laporan', 'beritaAcara', 'Akses_divisi', 'program'))
            ->with('i', (request()->input('page', 1) - 1) * 5);
    }


    public function edit($id)
    {
        $Divisi = Divisi::find($id);
        $Talent = Talent::all();
        return view('admin.divisi.edit', compact('Divisi', 'Talent'));
    }

    public function update(Request $request, $id)
    {
        $Divisi = Divisi::findOrFail($id);
        if ($request->criteria == null) {
            $Divisi->nama_divisi = $request->nama_divisi;
            $Divisi->detail = $request->detail;
            $Divisi->status = $request->status;
            $Divisi->program_id = $request->program_id;
        } else {
            $Divisi->criteria = $request->criteria;
        }
        $Divisi->save();

        return redirect()->route('Program.show', $Divisi->program_id)
            ->with('edit', 'Divisi Berhasil Diedit');
    }

    public function destroy($id)
    {
        // nilai_users, akses_divisi, laporan ikut terhapus lewat FK cascade
        Divisi::findOrFail($id)->delete();
        return back()
            ->with('delete', 'Divisi Berhasil Dihapus');
    }

    public function riwayatLaporan($program, $divisi)
    {
        $Divisi = $this->authorizedDivisi($divisi);
        $Akses_divisi = Akses_divisi::where('divisi_id', $Divisi->id)->get();
        $Laporan = Laporan::where('divisi_id', $Divisi->id)->orderBy('created_at', 'desc')->get();

        return view('admin.divisi.riwayat-laporan', compact('Divisi', 'Laporan', 'Akses_divisi', 'program'));
    }

    /**
     * Halaman divisi memuat nama & laporan seluruh anggota: hanya admin dan anggota divisi itu.
     */
    private function authorizedDivisi($divisi): Divisi
    {
        $Divisi = Divisi::findOrFail($divisi);
        abort_unless(Auth::user()->canAccessDivisi($Divisi->id), 403);

        return $Divisi;
    }
}
