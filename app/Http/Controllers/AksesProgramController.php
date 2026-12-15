<?php

namespace App\Http\Controllers;

use App\Models\Akses_divisi;
use App\Models\Akses_program;
use App\Models\User;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AksesProgramController extends Controller
{
    public function create($id)
    {
        $user = User::whereNotIn('id', function ($query) use ($id) {
            $query->select('user_id')
                ->from('akses_program')
                ->where('program_id', $id);
        })->get();

        $program = Program::find($id);
        // dd($user);
        return view('admin.akses_program.tambah', compact('user', 'program'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:program,id',
            'user_id' => 'required|exists:users,id',
        ]);
        Akses_program::create([
            'program_id' => $request->program_id,
            'user_id' => $request->user_id,
        ]);
        return redirect()->back()
            ->with('success', 'Akses Program Berhasil Ditambahkan!');
    }

    public function delete($id)
    {
        Akses_program::where('id', $id)->delete();
        return redirect()->back()
            ->with('success', 'Data berhasil dihapus');
    }
}
