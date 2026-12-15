<?php

use App\Http\Controllers\AksesDivisiController;
use App\Http\Controllers\AksesProgramController;
use App\Http\Controllers\BeritaAcaraController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NilaiUsersController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\TalentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Peran: `admin` mengelola program/divisi/pengguna/penilaian; `magang` (daftar
| sendiri lewat /register) hanya mengisi laporan miliknya dan melihat program
| yang ia ikuti. Semua yang mengubah data milik orang lain ada di grup
| `role:admin`.
|
*/

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Magang + admin: laporan mingguan (kepemilikan dicek di controller)
    Route::get('Divisi/{divisi}/Laporan', [LaporanController::class, 'index'])->name('indexLaporan');
    Route::post('Divisi/{divisi}/Laporan/create', [LaporanController::class, 'createManual'])->name('createLaporanManual');
    Route::get('view-laporan/{id}', [LaporanController::class, 'show'])->name('showLaporan');
    Route::put('/updateLaporan/{id}', [LaporanController::class, 'update'])->name('updateLaporan');

    // Magang + admin: melihat program & divisi (tombol ubah/hapus hanya untuk admin)
    Route::get('Program', [ProgramController::class, 'index'])->name('Program.index');
    Route::get('/Program/{program}/Divisi/{id}', [DivisiController::class, 'show'])->name('showDataDosen');
    Route::get('/Program/{program}/Divisi/{id}/riwayat-laporan', [DivisiController::class, 'riwayatLaporan'])->name('riwayatLaporan');
    Route::get('/cetak-nilai/{id}/{divisi}/{program}', [NilaiUsersController::class, 'cetakNilai'])->name('cetak-nilai');

    Route::middleware('role:admin')->group(function () {
        Route::get('/rekomendasi/{id}/program/{program}', [RecommendationController::class, 'recommend'])->name('rekomendasi-divisi');
        Route::resource('talent', TalentController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/laporan-manual', [ProgramController::class, 'laporanManual'])->name('laporanManual');
        Route::put('/verif-laporan/{id}', [LaporanController::class, 'veriflaporan'])->name('veriflaporan');

        Route::resource('Program', ProgramController::class)->only(['create', 'store', 'edit', 'update']);
        Route::get('destroyProgram/{id}', [ProgramController::class, 'destroy']);
        Route::resource('Divisi', DivisiController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('destroyDivisi/{id}', [DivisiController::class, 'destroy']);

        Route::controller(AksesProgramController::class)->group(function () {
            Route::get('tambahAksesProgram/{id}', 'create');
            Route::post('storeAksesProgram', 'store');
            Route::get('destroyAksesProgram/{id}', 'delete');
        });
        Route::controller(AksesDivisiController::class)->group(function () {
            Route::get('tambahAksesDivisi/{id}', 'create');
            Route::post('storeAksesDivisi', 'store');
            Route::get('destroyAksesDivisi/{id}', 'delete');
        });
        Route::controller(UserController::class)->group(function () {
            Route::get('user', 'index');
            Route::get('user/{id}', 'edit');
            Route::post('storeUser', 'store')->name('storeUser');
            Route::put('updateUser/{id}', 'update')->name('updateUser');
            Route::delete('deleteUser/{id}', 'delete')->name('deleteUser');

            Route::post('addTalentUser/{id}', 'addTalentUser')->name('addTalentUser');
            Route::post('talent-user', 'updateTalent')->name('updateTalentUser');
        });

        Route::get('/rekomendasi', function () {
            return view('admin.anggota.rekomendasi');
        });
        Route::get('/masternilai', function () {
            return view('admin.anggota.masternilai');
        });

        Route::get('/penilaian/{id}/{divisi}', [NilaiUsersController::class, 'index'])->name('penilaian');
        Route::post('/penilaian', [NilaiUsersController::class, 'store'])->name('penilaian.store');

        Route::get('/berita-acara/{id}', [BeritaAcaraController::class, 'index'])->name('berita.index');
        Route::post('/berita-acara/{id}', [BeritaAcaraController::class, 'store'])->name('berita.store');
        Route::put('/berita-acara/{id}', [BeritaAcaraController::class, 'update'])->name('berita.update');
        Route::delete('/berita-acara/{id}', [BeritaAcaraController::class, 'destroy'])->name('berita.delete');
    });

    // Didaftarkan sesudah Program/create agar "create" tidak ditangkap sebagai {Program}.
    Route::get('Program/{Program}', [ProgramController::class, 'show'])->name('Program.show');
});

Route::get('/Eksternal/{slug}', [GuestController::class, 'index']);
Route::get('/guest/Program/{program}/Divisi/{id}', [GuestController::class, 'show']);
Route::get('/Lihat-laporan', [GuestController::class, 'lihatlaporan'])->name('guestlihatlaporan');
Route::get('/Lihat-laporan/Data', [GuestController::class, 'carilaporan'])->name('filterlaporan');
Route::get('/Detail-laporan/{id}', [GuestController::class, 'detaillaporan'])->name('guestdetaillaporan');

require __DIR__ . '/auth.php';
