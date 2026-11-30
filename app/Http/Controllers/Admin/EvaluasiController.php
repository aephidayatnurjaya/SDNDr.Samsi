<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluasi;
use App\Models\User;
use Illuminate\Http\Request;

class EvaluasiController extends Controller
{
    // ── READ: Daftar Evaluasi ─────────────────────────────────
    public function index(Request $request)
    {
        try {
            $query = Evaluasi::with('guru')->orderBy('created_at', 'desc');

            if ($request->filled('kelas')) {
                $query->where('kelas', $request->kelas);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('jenis')) {
                $query->where('jenis_evaluasi', $request->jenis);
            }

            $daftarEvaluasi = $query->paginate(15);
            $totalMenunggu  = Evaluasi::where('status', 'menunggu')->count();
            $totalDisetujui = Evaluasi::where('status', 'disetujui')->count();
            $totalDitolak   = Evaluasi::where('status', 'ditolak')->count();
            $daftarGuru     = User::guru()->where('is_active', true)->orderBy('name')->get();
            $dbError        = null;
        } catch (\Throwable $e) {
            $daftarEvaluasi = collect();
            $totalMenunggu  = 0;
            $totalDisetujui = 0;
            $totalDitolak   = 0;
            $daftarGuru     = collect();
            $dbError        = $e->getMessage();
        }

        return view('admin.evaluasi.index', compact(
            'daftarEvaluasi', 'totalMenunggu', 'totalDisetujui', 'totalDitolak', 'daftarGuru', 'dbError'
        ));
    }

    // ── CREATE: Buat Form Evaluasi Baru ───────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'guru_id'        => 'required',
            'kelas'          => 'required|string|max:50',
            'mata_pelajaran' => 'required|string|max:100',
            'jenis_evaluasi' => 'required|string|max:100',
            'semester'       => 'required|string|max:50',
            'jumlah_siswa'   => 'required|integer|min:1',
            'deskripsi'      => 'nullable|string|max:1000',
        ]);

        try {
            $pk = User::pkColumn();
            $guruId = User::where($pk, $request->guru_id)->value($pk)
                ?? User::guru()->value($pk)
                ?? User::value($pk);

            if (!$guruId) {
                return redirect()->back()->withInput()->with('error', 'Data guru di tabel users masih kosong. Jalankan php artisan db:seed terlebih dahulu.');
            }

            Evaluasi::create([
                'guru_id'        => $guruId,
                'kelas'          => $request->kelas,
                'mata_pelajaran' => $request->mata_pelajaran,
                'jenis_evaluasi' => $request->jenis_evaluasi,
                'semester'       => $request->semester,
                'jumlah_siswa'   => $request->jumlah_siswa,
                'deskripsi'      => $request->deskripsi,
                'status'         => 'menunggu',
            ]);

            return redirect()->route('admin.evaluasi')->with('success', 'Formulir evaluasi baru berhasil dibuat.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal membuat form evaluasi: ' . $e->getMessage());
        }
    }

    // ── UPDATE: Perbarui Form Evaluasi ────────────────────────
    public function update(Request $request, $id)
    {
        $request->validate([
            'kelas'          => 'required|string|max:50',
            'mata_pelajaran' => 'required|string|max:100',
            'jenis_evaluasi' => 'required|string|max:100',
            'jumlah_siswa'   => 'required|integer|min:1',
            'deskripsi'      => 'nullable|string|max:1000',
            'status'         => 'required|in:menunggu,disetujui,ditolak',
            'catatan_admin'  => 'nullable|string|max:500',
        ]);

        try {
            $evaluasi = Evaluasi::findOrFail($id);
            $evaluasi->update([
                'kelas'          => $request->kelas,
                'mata_pelajaran' => $request->mata_pelajaran,
                'jenis_evaluasi' => $request->jenis_evaluasi,
                'jumlah_siswa'   => $request->jumlah_siswa,
                'deskripsi'      => $request->deskripsi,
                'status'         => $request->status,
                'catatan_admin'  => $request->catatan_admin,
                'diproses_oleh'  => auth()->id(),
                'diproses_at'    => now(),
            ]);

            return redirect()->route('admin.evaluasi')->with('success', 'Data evaluasi berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui evaluasi: ' . $e->getMessage());
        }
    }

    // ── DELETE: Hapus Form Evaluasi ───────────────────────────
    public function destroy($id)
    {
        try {
            $evaluasi = Evaluasi::findOrFail($id);
            $evaluasi->delete();

            return redirect()->route('admin.evaluasi')->with('success', 'Form evaluasi berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghapus evaluasi: ' . $e->getMessage());
        }
    }

    // ── Aksi Cepat: Ubah Status ──────────────────────────────
    public function ubahStatus(Request $request, $id)
    {
        $request->validate([
            'status'        => 'required|in:disetujui,ditolak',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        try {
            $evaluasi = Evaluasi::findOrFail($id);
            $evaluasi->update([
                'status'        => $request->status,
                'catatan_admin' => $request->catatan_admin,
                'diproses_oleh' => auth()->id(),
                'diproses_at'   => now(),
            ]);

            $pesan = $request->status === 'disetujui'
                ? 'Form evaluasi berhasil disetujui.'
                : 'Form evaluasi ditolak.';

            return redirect()->route('admin.evaluasi')->with('success', $pesan);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mengubah status evaluasi: ' . $e->getMessage());
        }
    }
}
