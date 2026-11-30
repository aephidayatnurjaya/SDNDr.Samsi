<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Evaluasi;
use App\Models\Siswa;
use App\Models\UploadNilai;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $dbWarnings = [];

        // 1. Statistik & Daftar Siswa (terpisah agar tidak terpengaruh tabel lain)
        try {
            $totalSiswa       = Siswa::where('is_active', true)->count();
            $totalRombel      = Siswa::where('is_active', true)->distinct('kelas')->count('kelas');
            $daftarKelasSiswa = Siswa::select('kelas')->distinct()->orderBy('kelas')->pluck('kelas');
        } catch (\Throwable $e) {
            try {
                // Fallback jika kolom is_active belum ada di tabel siswa lama
                $totalSiswa       = Siswa::count();
                $totalRombel      = Siswa::distinct('kelas')->count('kelas');
                $daftarKelasSiswa = Siswa::select('kelas')->distinct()->orderBy('kelas')->pluck('kelas');
            } catch (\Throwable $e2) {
                $totalSiswa       = 0;
                $totalRombel      = 0;
                $daftarKelasSiswa = collect();
                $dbWarnings[]     = 'Siswa: ' . $e2->getMessage();
            }
        }

        try {
            $siswaQuery = Siswa::orderBy('kelas')->orderBy('nama');
            if ($request->filled('q_siswa')) {
                $q = $request->q_siswa;
                $siswaQuery->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")
                        ->orWhere('nisn', 'like', "%{$q}%");
                });
            }
            if ($request->filled('kelas_siswa')) {
                $siswaQuery->where('kelas', $request->kelas_siswa);
            }
            $siswaList = $siswaQuery->paginate(5)->withQueryString();
        } catch (\Throwable $e) {
            $siswaList    = collect();
            $dbWarnings[] = 'Daftar Siswa: ' . $e->getMessage();
        }

        // 2. Statistik Guru
        try {
            $totalGuru = User::guru()->where('is_active', true)->count();
        } catch (\Throwable $e) {
            try {
                $totalGuru = User::count();
            } catch (\Throwable $e2) {
                $totalGuru    = 0;
                $dbWarnings[] = 'Guru: ' . $e2->getMessage();
            }
        }

        // 3. Statistik & Daftar Upload Nilai
        try {
            $uploadPending = UploadNilai::where('status', 'menunggu')->count();
            $uploadTerbaru = UploadNilai::with('guru')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
        } catch (\Throwable $e) {
            $uploadPending = 0;
            $uploadTerbaru = collect();
            $dbWarnings[]  = 'Upload Nilai: ' . $e->getMessage();
        }

        // 4. Statistik Evaluasi
        try {
            $evalBaru = Evaluasi::where('status', 'menunggu')->count();
        } catch (\Throwable $e) {
            $evalBaru     = 0;
            $dbWarnings[] = 'Evaluasi: ' . $e->getMessage();
        }

        // 5. Agenda Mendatang
        try {
            $agendaList = Agenda::orderBy('tanggal', 'asc')->get();
        } catch (\Throwable $e) {
            $agendaList   = collect();
            $dbWarnings[] = 'Agenda: ' . $e->getMessage();
        }

        $agendaFallback = [
            ['tgl' => '20 Nov 2026', 'judul' => 'Rapat Koordinasi Persiapan PAS Ganjil'],
            ['tgl' => '25 Nov 2026', 'judul' => 'Upacara Peringatan Hari Guru Nasional'],
            ['tgl' => '30 Nov 2026', 'judul' => 'Pengumpulan Berkas Evaluasi Semester'],
            ['tgl' => '15 Des 2026', 'judul' => 'Batas Akhir Input Nilai Rapor Kelas I–VI'],
            ['tgl' => '20 Des 2026', 'judul' => 'Pembagian Rapor Semester Ganjil'],
        ];

        return view('admin.dashboard', compact(
            'totalSiswa', 'totalGuru', 'totalRombel',
            'uploadPending', 'evalBaru',
            'uploadTerbaru', 'siswaList', 'daftarKelasSiswa',
            'agendaList', 'agendaFallback', 'dbWarnings'
        ));
    }

    // ==================== CRUD SISWA ====================

    public function storeSiswa(Request $request)
    {
        $request->validate([
            'nisn'          => 'required|string|max:20|unique:siswa,nisn',
            'nama'          => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'kelas'         => 'required|string|max:50',
            'rombel'        => 'required|string|max:50',
            'tahun_ajaran'  => 'required|string|max:20',
            'nama_ortu'     => 'nullable|string|max:255',
            'no_hp_ortu'    => 'nullable|string|max:30',
        ]);

        try {
            Siswa::create([
                'nisn'          => $request->nisn,
                'nama'          => $request->nama,
                'jenis_kelamin' => $request->jenis_kelamin,
                'kelas'         => $request->kelas,
                'rombel'        => $request->rombel,
                'tahun_ajaran'  => $request->tahun_ajaran,
                'nama_ortu'     => $request->nama_ortu,
                'no_hp_ortu'    => $request->no_hp_ortu,
                'is_active'     => true,
            ]);
            return redirect()->route('admin.dashboard')->with('success', 'Data siswa baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal menyimpan data siswa: ' . $e->getMessage());
        }
    }

    public function updateSiswa(Request $request, $id)
    {
        $request->validate([
            'nisn'          => 'required|string|max:20|unique:siswa,nisn,' . $id,
            'nama'          => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'kelas'         => 'required|string|max:50',
            'rombel'        => 'required|string|max:50',
            'tahun_ajaran'  => 'required|string|max:20',
            'nama_ortu'     => 'nullable|string|max:255',
            'no_hp_ortu'    => 'nullable|string|max:30',
            'is_active'     => 'nullable|boolean',
        ]);

        try {
            $siswa = Siswa::findOrFail($id);
            $siswa->update([
                'nisn'          => $request->nisn,
                'nama'          => $request->nama,
                'jenis_kelamin' => $request->jenis_kelamin,
                'kelas'         => $request->kelas,
                'rombel'        => $request->rombel,
                'tahun_ajaran'  => $request->tahun_ajaran,
                'nama_ortu'     => $request->nama_ortu,
                'no_hp_ortu'    => $request->no_hp_ortu,
                'is_active'     => $request->boolean('is_active', true),
            ]);
            return redirect()->route('admin.dashboard')->with('success', 'Data siswa berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal memperbarui data siswa: ' . $e->getMessage());
        }
    }

    public function destroySiswa($id)
    {
        try {
            $siswa = Siswa::findOrFail($id);
            $siswa->delete();
            return redirect()->route('admin.dashboard')->with('success', 'Data siswa berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal menghapus data siswa: ' . $e->getMessage());
        }
    }

    // ==================== CRUD AGENDA ====================

    public function storeAgenda(Request $request)
    {
        $request->validate([
            'tanggal'    => 'required|date',
            'judul'      => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:500',
        ]);

        try {
            Agenda::create([
                'tanggal'     => $request->tanggal,
                'judul'       => $request->judul,
                'keterangan'  => $request->keterangan,
                'dibuat_oleh' => auth()->id(),
            ]);
            return redirect()->route('admin.dashboard')->with('success', 'Agenda baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal menambahkan agenda (pastikan php artisan migrate sudah dijalankan): ' . $e->getMessage());
        }
    }

    public function updateAgenda(Request $request, $id)
    {
        $request->validate([
            'tanggal'    => 'required|date',
            'judul'      => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:500',
        ]);

        try {
            $agenda = Agenda::findOrFail($id);
            $agenda->update([
                'tanggal'    => $request->tanggal,
                'judul'      => $request->judul,
                'keterangan' => $request->keterangan,
            ]);
            return redirect()->route('admin.dashboard')->with('success', 'Agenda berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal memperbarui agenda: ' . $e->getMessage());
        }
    }

    public function destroyAgenda($id)
    {
        try {
            $agenda = Agenda::findOrFail($id);
            $agenda->delete();
            return redirect()->route('admin.dashboard')->with('success', 'Agenda berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Gagal menghapus agenda: ' . $e->getMessage());
        }
    }
}
