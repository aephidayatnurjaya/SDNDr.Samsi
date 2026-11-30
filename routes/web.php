<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EvaluasiController;
use App\Http\Controllers\Admin\NilaiController;
use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\ArsipController;

/*
|--------------------------------------------------------------------------
| Web Routes - SDN Dr. Samsi (View & Routing Only)
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Halaman Beranda
Route::get('/', function () {
    return view('frontend.welcome');
})->name('beranda');

// Tentang Kami
Route::get('profile-sekolah', function () {
    return view('frontend.content.profileSekolah');
})->name('profile.sekolah');

Route::get('visi-dan-misi', function () {
    return view('frontend.content.visimisi');
})->name('visimisi.sekolah');

// Program & Kegiatan
Route::get('program/{slug?}', function ($slug = 'kurikulum-merdeka') {
    return view('frontend.program.jurusan.show', compact('slug'));
})->name('program');

Route::get('kegiatan/{slug?}', function ($slug = 'pramuka') {
    return view('frontend.program.kegiatan.show', compact('slug'));
})->name('kegiatan');

// Berita
Route::get('berita', function () {
    return view('frontend.content.beritaAll');
})->name('berita');

Route::get('berita/{slug?}', function ($slug = 'penerimaan-peserta-didik-baru') {
    return view('frontend.content.showBerita', compact('slug'));
})->name('detail.berita');

// Event
Route::get('event', function () {
    return view('frontend.content.event.eventAll');
})->name('event');

Route::get('event/{slug?}', function ($slug = 'upacara-hari-guru-nasional') {
    return view('frontend.content.event.detailEvent', compact('slug'));
})->name('detail.event');

// PPDB
Route::get('ppdb', function () {
    return view('frontend.content.ppdb');
})->name('ppdb');

Route::get('register', function () {
    return view('frontend.content.ppdb');
})->name('register');

// Login & Redirect Berdasarkan Peran (Guru / Murid / Admin)
Route::get('login', function () {
    return view('auth.login');
})->name('login');

Route::post('login', function (Request $request) {
    $role = strtolower($request->input('role', 'guru'));
    $email = strtolower($request->input('email', ''));

    if ($role === 'murid' || str_contains($email, 'murid') || str_contains($email, 'siswa')) {
        return redirect()->route('dashboard.murid');
    }

    if ($role === 'admin' || str_contains($email, 'admin') || str_contains($email, 'kepsek')) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('dashboard.guru');
});

// Dashboard Guru, Murid & Admin
Route::get('dashboard/guru', function () {
    $riwayatUpload = \App\Models\UploadNilai::orderBy('created_at', 'desc')->limit(5)->get();
    return view('frontend.content.dashboardGuru', compact('riwayatUpload'));
})->name('dashboard.guru');

// Permintaan Guru Minta Upload Nilai ke Admin
Route::post('guru/minta-upload-nilai', function (Request $request) {
    $request->validate([
        'kelas'          => 'required',
        'mata_pelajaran' => 'required',
        'semester'       => 'required',
        'file'           => 'required|file|max:10240|mimes:xlsx,xls,csv,pdf',
        'catatan_guru'   => 'nullable|string|max:500',
    ]);

    $file = $request->file('file');
    $namaFile = $file->getClientOriginalName();
    $path = $file->store('upload_nilai', 'public');
    $ukuran = round($file->getSize() / 1024, 0) . ' KB';

    $guruId = auth()->id() ?? \App\Models\User::guru()->first()?->id ?? 1;

    \App\Models\UploadNilai::create([
        'guru_id'        => $guruId,
        'kelas'          => $request->kelas,
        'mata_pelajaran' => $request->mata_pelajaran,
        'semester'       => $request->semester,
        'nama_file'      => $namaFile,
        'path_file'      => $path,
        'ukuran_file'    => $ukuran,
        'catatan_guru'   => $request->catatan_guru,
        'status'         => 'menunggu',
    ]);

    return redirect()->back()->with('success', 'Permintaan upload nilai berhasil dikirimkan ke Admin untuk diverifikasi!');
})->name('guru.upload.nilai');

Route::get('dashboard/murid', function () {
    return view('frontend.content.dashboardMurid');
})->name('dashboard.murid');

Route::get('home', function () {
    return redirect()->route('admin.dashboard');
})->name('home');

Route::post('logout', function () {
    return redirect()->route('beranda');
})->name('logout');

// =============================================
// ADMIN ROUTES (FULL CRUD)
// =============================================
Route::prefix('admin')->name('admin.')->group(function () {

    // Dashboard Admin & CRUD Siswa / Agenda
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('siswa', [DashboardController::class, 'storeSiswa'])->name('siswa.store');
    Route::put('siswa/{id}', [DashboardController::class, 'updateSiswa'])->name('siswa.update');
    Route::delete('siswa/{id}', [DashboardController::class, 'destroySiswa'])->name('siswa.destroy');
    Route::post('agenda', [DashboardController::class, 'storeAgenda'])->name('agenda.store');
    Route::put('agenda/{id}', [DashboardController::class, 'updateAgenda'])->name('agenda.update');
    Route::delete('agenda/{id}', [DashboardController::class, 'destroyAgenda'])->name('agenda.destroy');

    // Form Evaluasi (CRUD)
    Route::get('evaluasi', [EvaluasiController::class, 'index'])->name('evaluasi');
    Route::post('evaluasi', [EvaluasiController::class, 'store'])->name('evaluasi.store');
    Route::put('evaluasi/{id}', [EvaluasiController::class, 'update'])->name('evaluasi.update');
    Route::delete('evaluasi/{id}', [EvaluasiController::class, 'destroy'])->name('evaluasi.destroy');
    Route::post('evaluasi/{id}/status', [EvaluasiController::class, 'ubahStatus'])->name('evaluasi.status');

    // Pengelolaan Nilai (CRUD)
    Route::get('nilai', [NilaiController::class, 'index'])->name('nilai');
    Route::post('nilai', [NilaiController::class, 'store'])->name('nilai.store');
    Route::get('nilai/{id}/edit', [NilaiController::class, 'edit'])->name('nilai.edit');
    Route::put('nilai/{id}', [NilaiController::class, 'update'])->name('nilai.update');
    Route::delete('nilai/{id}', [NilaiController::class, 'destroy'])->name('nilai.destroy');

    // Upload Nilai dari Guru (Review & CRUD)
    Route::get('nilai/upload', [NilaiController::class, 'daftarUpload'])->name('nilai.upload');
    Route::post('nilai/upload/{id}/proses', [NilaiController::class, 'prosesUpload'])->name('nilai.upload.proses');
    Route::get('nilai/upload/{id}/download', [NilaiController::class, 'downloadUpload'])->name('nilai.upload.download');
    Route::delete('nilai/upload/{id}', [NilaiController::class, 'destroyUpload'])->name('nilai.upload.destroy');

    // Absensi (CRUD)
    Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi');
    Route::post('absensi', [AbsensiController::class, 'store'])->name('absensi.store');
    Route::put('absensi/{id}', [AbsensiController::class, 'update'])->name('absensi.update');
    Route::delete('absensi/{id}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');

    // Pengarsipan (CRUD)
    Route::get('arsip', [ArsipController::class, 'index'])->name('arsip');
    Route::post('arsip', [ArsipController::class, 'store'])->name('arsip.store');
    Route::put('arsip/{id}', [ArsipController::class, 'update'])->name('arsip.update');
    Route::get('arsip/{id}/download', [ArsipController::class, 'download'])->name('arsip.download');
    Route::delete('arsip/{id}', [ArsipController::class, 'destroy'])->name('arsip.destroy');
});