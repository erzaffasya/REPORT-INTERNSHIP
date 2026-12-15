<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BeritaAcara;
use App\Models\Divisi;

class BeritaAcaraController extends Controller
{
    public function index($divisi)
    {
        $dataDivisi = Divisi::find($divisi);
        $berita = BeritaAcara::where('divisi_id', $divisi)->get();

        return view('admin.berita.index', compact('berita', 'divisi','dataDivisi'));
    }

    public function store(Request $request, $divisi)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:255',
        ]);
        Divisi::findOrFail($divisi);

        BeritaAcara::create($data + ['divisi_id' => $divisi]);
        return back()->with('success', 'Data Berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:255',
        ]);
        $berita = BeritaAcara::findOrFail($id);
        $berita->judul = $data['judul'];
        $berita->deskripsi = $data['deskripsi'];
        $berita->save();
        return back()->with('success', 'Data Berhasil diubah');
    }

    public function destroy($id)
    {
        BeritaAcara::findOrFail($id)->delete();
        return back()->with('success', 'Data berhasil dihapus');
    }
}
