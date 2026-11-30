@extends('layouts.Admin.app')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard')

@section('content')
@php
    $totalSiswaVal    = isset($totalSiswa) ? $totalSiswa : 520;
    $totalGuruVal     = isset($totalGuru) ? $totalGuru : 32;
    $totalRombelVal   = isset($totalRombel) ? $totalRombel : 18;
    $uploadPendingVal = isset($uploadPending) ? $uploadPending : 0;
    $evalBaruVal      = isset($evalBaru) ? $evalBaru : 0;

    $statsKartu = [
        ['label' => 'Total Siswa Aktif',    'nilai' => $totalSiswaVal,    'sub' => $totalRombelVal . ' Rombongan Belajar',    'icon' => 'fa-users',      'warna' => 'red'],
        ['label' => 'Tenaga Pengajar',      'nilai' => $totalGuruVal,     'sub' => 'Guru & Wali Kelas Aktif',                 'icon' => 'fa-id-badge',   'warna' => 'yellow'],
        ['label' => 'Upload Nilai Pending', 'nilai' => $uploadPendingVal, 'sub' => 'Menunggu verifikasi admin',                'icon' => 'fa-upload',     'warna' => 'red'],
        ['label' => 'Form Evaluasi Baru',   'nilai' => $evalBaruVal,      'sub' => 'Belum ditindaklanjuti',                    'icon' => 'fa-clipboard',  'warna' => 'yellow'],
    ];

    $itemsUpload = [];
    if (isset($uploadTerbaru) && count($uploadTerbaru) > 0) {
        foreach ($uploadTerbaru as $u) {
            $itemsUpload[] = [
                'raw_id'  => is_object($u) ? $u->id : null,
                'guru'    => is_object($u) ? ($u->guru->name ?? 'Guru') : $u['guru'],
                'kelas'   => is_object($u) ? $u->kelas : $u['kelas'],
                'mapel'   => is_object($u) ? $u->mata_pelajaran : $u['mapel'],
                'tanggal' => is_object($u) ? ($u->created_at ? $u->created_at->format('d M Y') : '-') : $u['tanggal'],
                'status'  => is_object($u) ? ucfirst($u->status) : $u['status'],
            ];
        }
    }

    $hasAgendaDb = isset($agendaList) && count($agendaList) > 0;
@endphp

{{-- Page Header --}}
<div class="page-header-bar">
    <div>
        <h2><i class="fa fa-tachometer" style="color:#CC0000; margin-right:8px;"></i>Dashboard Admin</h2>
        <div class="breadcrumb-trail">Selamat datang kembali &mdash; Sistem Informasi SDN Dr. Samsi</div>
    </div>
    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <span style="font-size:13px; color:#888;">
            <i class="fa fa-clock-o" style="color:#CC0000; margin-right:4px;"></i>
            Semester Ganjil 2026/2027
        </span>
        <button type="button" onclick="document.getElementById('modalTambahSiswa').style.display='flex';" class="btn-admin-primary" style="font-size:12px; padding:8px 14px;">
            <i class="fa fa-user-plus"></i> Tambah Siswa
        </button>
        <button type="button" onclick="document.getElementById('modalTambahAgenda').style.display='flex';" class="btn-admin-gold" style="font-size:12px; padding:8px 14px;">
            <i class="fa fa-calendar-plus-o"></i> Tambah Agenda
        </button>
    </div>
</div>

{{-- Alert Notifikasi Dinamis --}}
<div class="admin-alert info">
    <i class="fa fa-bell" style="color:#FFD700; font-size:16px; margin-top:1px;"></i>
    <span>
        Terdapat <strong>{{ $uploadPendingVal }} permintaan upload nilai</strong> dari guru yang menunggu verifikasi dan
        <strong>{{ $evalBaruVal }} form evaluasi</strong> baru yang menunggu tindak lanjut.
    </span>
</div>

@if(!empty($dbWarnings))
<div class="admin-alert danger" style="margin-bottom:16px;">
    <i class="fa fa-exclamation-triangle" style="color:#c62828; font-size:16px; margin-top:2px;"></i>
    <div>
        <strong>Peringatan Database:</strong>
        <ul style="margin:4px 0 0 18px; padding:0; font-size:12px;">
            @foreach($dbWarnings as $w)
                <li>{{ $w }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{-- Kartu Statistik --}}
<div class="row">
    @foreach ($statsKartu as $stat)
    <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="stat-card {{ $stat['warna'] === 'yellow' ? 'yellow' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <div class="stat-card-label">{{ $stat['label'] }}</div>
                    <div class="stat-card-value">{{ $stat['nilai'] }}</div>
                    <div class="stat-card-desc">{{ $stat['sub'] }}</div>
                </div>
                <div style="width:48px; height:48px; border-radius:12px; background:{{ $stat['warna'] === 'yellow' ? '#FFF8E1' : '#FFF5F5' }}; display:flex; align-items:center; justify-content:center;">
                    <i class="fa {{ $stat['icon'] }}" style="font-size:22px; color:{{ $stat['warna'] === 'yellow' ? '#8B0000' : '#CC0000' }};"></i>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Konten Utama --}}
<div class="row">

    {{-- Kiri: Tabel Upload Nilai Pending + CRUD Data Siswa + Shortcut --}}
    <div class="col-lg-8 col-md-7 col-sm-12 col-xs-12">

        {{-- Permintaan Upload Nilai dari Guru --}}
        <div class="admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:12px; border-bottom:2px solid #FFE5E5; flex-wrap:wrap; gap:10px;">
                <h4 class="admin-card-title" style="margin:0; border:none; padding:0;">
                    <i class="fa fa-upload"></i> Permintaan Upload Nilai dari Guru
                </h4>
                <a href="{{ route('admin.nilai.upload') }}" class="btn-admin-secondary" style="font-size:12px; padding:6px 12px;">
                    Lihat Semua <i class="fa fa-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table" style="margin:0;">
                    <thead>
                        <tr>
                            <th>Guru</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($itemsUpload as $item)
                        <tr>
                            <td style="font-weight:600; color:#1a1a1a;">{{ $item['guru'] }}</td>
                            <td><span style="background:#FFF5F5; color:#CC0000; padding:3px 10px; border-radius:12px; font-weight:700; font-size:12px;">{{ $item['kelas'] }}</span></td>
                            <td>{{ $item['mapel'] }}</td>
                            <td style="color:#888; font-size:12px;">{{ $item['tanggal'] }}</td>
                            <td>
                                <span class="badge-status {{ strtolower($item['status']) }}">{{ $item['status'] }}</span>
                            </td>
                            <td>
                                @if ($item['raw_id'])
                                    <div style="display:flex; gap:4px; align-items:center;">
                                        @if ($item['status'] === 'Menunggu')
                                            <button type="button" onclick="prosesUploadDashboard('{{ $item['raw_id'] }}', 'diterima')" title="Terima" style="background:#E8F5E9; color:#2e7d32; border:1px solid #C8E6C9; border-radius:6px; padding:4px 8px; font-size:11px; font-weight:700; cursor:pointer;">
                                                <i class="fa fa-check"></i>
                                            </button>
                                            <button type="button" onclick="prosesUploadDashboard('{{ $item['raw_id'] }}', 'ditolak')" title="Tolak" style="background:#FFF8E1; color:#f57f17; border:1px solid #FFE082; border-radius:6px; padding:4px 8px; font-size:11px; font-weight:700; cursor:pointer;">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('admin.nilai.upload.destroy', $item['raw_id']) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Hapus riwayat pengajuan upload nilai ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus" style="background:#FFF0F0; color:#c62828; border:1px solid #FFCDD2; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer;">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    @if ($item['status'] === 'Menunggu')
                                        <a href="{{ route('admin.nilai.upload') }}" class="btn-admin-primary" style="padding:5px 12px; font-size:12px; border-radius:6px;">
                                            <i class="fa fa-check"></i> Review
                                        </a>
                                    @else
                                        <span style="font-size:12px; color:#aaa;">—</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align:center; color:#888; padding:20px;">
                                Belum ada permintaan upload nilai dari guru.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kelola Data Siswa (CRUD) --}}
        <div class="admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:2px solid #FFE5E5; flex-wrap:wrap; gap:10px;">
                <h4 class="admin-card-title" style="margin:0; border:none; padding:0;">
                    <i class="fa fa-users"></i> Kelola Data Siswa
                </h4>
                <button type="button" onclick="document.getElementById('modalTambahSiswa').style.display='flex';" class="btn-admin-primary" style="font-size:12px; padding:6px 12px;">
                    <i class="fa fa-plus"></i> Tambah Siswa
                </button>
            </div>

            {{-- Filter / Pencarian Siswa --}}
            <form method="GET" action="{{ route('admin.dashboard') }}" style="display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap;">
                <input type="text" name="q_siswa" value="{{ request('q_siswa') }}" placeholder="Cari nama atau NISN siswa..." class="form-control" style="flex:1; min-width:180px; border-radius:8px; border:1px solid #EAEAEA; font-size:13px; height:36px;">
                <select name="kelas_siswa" class="form-control" style="width:160px; border-radius:8px; border:1px solid #EAEAEA; font-size:13px; height:36px;">
                    <option value="">Semua Kelas</option>
                    @foreach($daftarKelasSiswa as $kls)
                        <option value="{{ $kls }}" {{ request('kelas_siswa') == $kls ? 'selected' : '' }}>{{ $kls }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-admin-secondary" style="height:36px; font-size:12px; padding:0 14px;">
                    <i class="fa fa-search"></i> Cari
                </button>
                @if(request('q_siswa') || request('kelas_siswa'))
                    <a href="{{ route('admin.dashboard') }}" class="btn-admin-secondary" style="height:36px; font-size:12px; padding:0 12px; display:inline-flex; align-items:center;">
                        Reset
                    </a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table admin-table" style="margin:0;">
                    <thead>
                        <tr>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th>Wali / Ortu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($siswaList) && count($siswaList) > 0)
                            @foreach($siswaList as $s)
                            <tr>
                                <td style="font-size:12px; color:#666;">{{ $s->nisn }}</td>
                                <td style="font-weight:700; color:#1a1a1a;">{{ $s->nama }}</td>
                                <td>{{ $s->jenis_kelamin }}</td>
                                <td><span style="background:#FFF5F5; color:#CC0000; padding:2px 8px; border-radius:10px; font-weight:700; font-size:11px;">{{ $s->kelas }}</span></td>
                                <td style="font-size:12px; color:#666;">{{ $s->nama_ortu ?? '-' }}</td>
                                <td>
                                    <span class="badge-status {{ $s->is_active ? 'diterima' : 'ditolak' }}">
                                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex; gap:4px;">
                                        <button type="button"
                                            onclick='bukaModalEditSiswa(@json($s))'
                                            title="Edit Siswa"
                                            style="background:#FFF8E1; color:#8B0000; border:1px solid #FFE082; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer;">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.siswa.destroy', $s->id) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Yakin ingin menghapus data siswa {{ $s->nama }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Siswa" style="background:#FFF0F0; color:#c62828; border:1px solid #FFCDD2; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer;">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="7" style="text-align:center; color:#888; padding:20px;">
                                    Belum ada data siswa di database atau belum dijalankan migrasi/seeder.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            @if(isset($siswaList) && method_exists($siswaList, 'links'))
                <div style="margin-top:12px;">
                    {{ $siswaList->links() }}
                </div>
            @endif
        </div>

        {{-- Shortcut Akses Cepat --}}
        <div class="admin-card">
            <h4 class="admin-card-title"><i class="fa fa-th-large"></i> Akses Cepat</h4>
            <div class="row">
                <div class="col-sm-3 col-xs-6" style="margin-bottom:12px;">
                    <a href="{{ route('admin.evaluasi') }}" style="display:block; text-align:center; padding:18px 10px; background:#FFF5F5; border-radius:12px; border:1px solid #FFE5E5; text-decoration:none; transition:all 0.2s;"
                       onmouseover="this.style.background='#FFE5E5';" onmouseout="this.style.background='#FFF5F5';">
                        <i class="fa fa-clipboard" style="font-size:24px; color:#CC0000; display:block; margin-bottom:8px;"></i>
                        <span style="font-size:12px; color:#333; font-weight:600;">Evaluasi</span>
                    </a>
                </div>
                <div class="col-sm-3 col-xs-6" style="margin-bottom:12px;">
                    <a href="{{ route('admin.nilai') }}" style="display:block; text-align:center; padding:18px 10px; background:#FFF8E1; border-radius:12px; border:1px solid #FFE082; text-decoration:none; transition:all 0.2s;"
                       onmouseover="this.style.background='#FFF3CD';" onmouseout="this.style.background='#FFF8E1';">
                        <i class="fa fa-graduation-cap" style="font-size:24px; color:#8B0000; display:block; margin-bottom:8px;"></i>
                        <span style="font-size:12px; color:#333; font-weight:600;">Nilai</span>
                    </a>
                </div>
                <div class="col-sm-3 col-xs-6" style="margin-bottom:12px;">
                    <a href="{{ route('admin.absensi') }}" style="display:block; text-align:center; padding:18px 10px; background:#E8F5E9; border-radius:12px; border:1px solid #C8E6C9; text-decoration:none; transition:all 0.2s;"
                       onmouseover="this.style.background='#DCEDC8';" onmouseout="this.style.background='#E8F5E9';">
                        <i class="fa fa-calendar-check-o" style="font-size:24px; color:#2e7d32; display:block; margin-bottom:8px;"></i>
                        <span style="font-size:12px; color:#333; font-weight:600;">Absensi</span>
                    </a>
                </div>
                <div class="col-sm-3 col-xs-6" style="margin-bottom:12px;">
                    <a href="{{ route('admin.arsip') }}" style="display:block; text-align:center; padding:18px 10px; background:#F3E5F5; border-radius:12px; border:1px solid #E1BEE7; text-decoration:none; transition:all 0.2s;"
                       onmouseover="this.style.background='#EDE7F6';" onmouseout="this.style.background='#F3E5F5';">
                        <i class="fa fa-archive" style="font-size:24px; color:#6a1b9a; display:block; margin-bottom:8px;"></i>
                        <span style="font-size:12px; color:#333; font-weight:600;">Arsip</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Kanan: Info Admin + Agenda Mendatang (CRUD) --}}
    <div class="col-lg-4 col-md-5 col-sm-12 col-xs-12">

        {{-- Info Admin --}}
        <div class="admin-card" style="text-align:center; padding:28px;">
            <div style="width:72px; height:72px; border-radius:50%; background:linear-gradient(135deg,#CC0000,#8B0000); margin:0 auto 14px; display:flex; align-items:center; justify-content:center;">
                <i class="fa fa-user-circle" style="font-size:36px; color:#FFFFFF;"></i>
            </div>
            <div style="font-size:17px; font-weight:800; color:#CC0000; margin-bottom:4px;">{{ auth()->user()->name ?? 'Administrator' }}</div>
            <div style="font-size:12px; color:#888; margin-bottom:14px;">SDN Dr. Samsi</div>
            <div style="background:#FFF5F5; border-radius:10px; padding:12px; text-align:left; font-size:13px; color:#555;">
                <div style="margin-bottom:6px;"><i class="fa fa-shield" style="color:#CC0000; width:16px;"></i> <strong>Peran:</strong> Admin / Kepala Sekolah</div>
                <div style="margin-bottom:6px;"><i class="fa fa-calendar" style="color:#CC0000; width:16px;"></i> <strong>TA:</strong> 2026/2027</div>
                <div><i class="fa fa-circle" style="color:#2e7d32; width:16px; font-size:10px;"></i> <strong>Status:</strong> <span style="color:#2e7d32; font-weight:700;">Aktif</span></div>
            </div>
        </div>

        {{-- Agenda Mendatang (CRUD) --}}
        <div class="admin-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:2px solid #FFE5E5;">
                <h4 class="admin-card-title" style="margin:0; border:none; padding:0;">
                    <i class="fa fa-bell"></i> Agenda Mendatang
                </h4>
                <button type="button" onclick="document.getElementById('modalTambahAgenda').style.display='flex';" class="btn-admin-primary" style="font-size:11px; padding:5px 10px;">
                    <i class="fa fa-plus"></i> Tambah
                </button>
            </div>
            <ul style="list-style:none; padding:0; margin:0;">
                @if($hasAgendaDb)
                    @foreach ($agendaList as $ag)
                    <li style="padding:10px 0; border-bottom:1px dashed #FFE5E5; display:flex; gap:10px; align-items:flex-start; justify-content:space-between;">
                        <div style="display:flex; gap:10px; flex:1;">
                            <div style="flex-shrink:0; width:36px; height:36px; border-radius:8px; background:#FFF5F5; display:flex; align-items:center; justify-content:center;">
                                <i class="fa fa-calendar" style="color:#CC0000; font-size:14px;"></i>
                            </div>
                            <div>
                                <div style="font-size:11px; color:#CC0000; font-weight:700; margin-bottom:2px;">{{ $ag->tanggal ? $ag->tanggal->format('d M Y') : '-' }}</div>
                                <div style="font-size:13px; color:#333; font-weight:500; line-height:1.3;">{{ $ag->judul }}</div>
                                @if($ag->keterangan)
                                    <div style="font-size:11px; color:#888; margin-top:2px;">{{ $ag->keterangan }}</div>
                                @endif
                            </div>
                        </div>
                        <div style="display:flex; gap:4px; flex-shrink:0;">
                            <button type="button"
                                onclick="bukaModalEditAgenda('{{ $ag->id }}', '{{ $ag->tanggal ? $ag->tanggal->format('Y-m-d') : '' }}', {{ json_encode($ag->judul) }}, {{ json_encode($ag->keterangan ?? '') }})"
                                title="Edit Agenda"
                                style="background:#FFF8E1; color:#8B0000; border:1px solid #FFE082; border-radius:6px; padding:3px 7px; font-size:11px; cursor:pointer;">
                                <i class="fa fa-pencil"></i>
                            </button>
                            <form action="{{ route('admin.agenda.destroy', $ag->id) }}" method="POST" style="display:inline; margin:0;" onsubmit="return confirm('Hapus agenda ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus Agenda" style="background:#FFF0F0; color:#c62828; border:1px solid #FFCDD2; border-radius:6px; padding:3px 7px; font-size:11px; cursor:pointer;">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </li>
                    @endforeach
                @else
                    @foreach ($agendaFallback as $agenda)
                    <li style="padding:10px 0; border-bottom:1px dashed #FFE5E5; display:flex; gap:10px;">
                        <div style="flex-shrink:0; width:36px; height:36px; border-radius:8px; background:#FFF5F5; display:flex; align-items:center; justify-content:center;">
                            <i class="fa fa-calendar" style="color:#CC0000; font-size:14px;"></i>
                        </div>
                        <div>
                            <div style="font-size:11px; color:#CC0000; font-weight:700; margin-bottom:2px;">{{ $agenda['tgl'] }}</div>
                            <div style="font-size:13px; color:#333; font-weight:500; line-height:1.3;">{{ $agenda['judul'] }}</div>
                        </div>
                    </li>
                    @endforeach
                @endif
            </ul>
        </div>

    </div>
</div>

{{-- Hidden Form untuk Proses Upload Nilai Cepat dari Dashboard --}}
<form id="formProsesUploadDash" method="POST" style="display:none;">
    @csrf
    <input type="hidden" name="status" id="dashInputStatusUpload">
    <input type="hidden" name="catatan_admin" id="dashInputCatatanUpload">
</form>

{{-- MODAL TAMBAH SISWA --}}
<div id="modalTambahSiswa" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#FFFFFF; border-radius:16px; padding:28px; width:100%; max-width:520px; margin:20px; box-shadow:0 20px 60px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid #FFE5E5;">
            <h4 style="margin:0; font-size:17px; font-weight:800; color:#CC0000;">
                <i class="fa fa-user-plus" style="margin-right:8px;"></i>Tambah Data Siswa Baru
            </h4>
            <button type="button" onclick="document.getElementById('modalTambahSiswa').style.display='none';" style="background:none; border:none; font-size:20px; color:#aaa; cursor:pointer;">&times;</button>
        </div>

        <form action="{{ route('admin.siswa.store') }}" method="POST">
            @csrf
            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">NISN *</label>
                    <input type="text" name="nisn" class="form-control" required placeholder="Contoh: 0124891099" style="border-radius:8px; font-size:13px;">
                </div>
                <div style="width:140px;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" class="form-control" required style="border-radius:8px; font-size:13px;">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Nama Lengkap Siswa *</label>
                <input type="text" name="nama" class="form-control" required placeholder="Masukkan nama lengkap siswa" style="border-radius:8px; font-size:13px;">
            </div>

            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Kelas *</label>
                    <select name="kelas" class="form-control" required style="border-radius:8px; font-size:13px;">
                        <option value="Kelas I-A">Kelas I-A</option>
                        <option value="Kelas II-A">Kelas II-A</option>
                        <option value="Kelas III-B">Kelas III-B</option>
                        <option value="Kelas IV-A">Kelas IV-A</option>
                        <option value="Kelas V-B">Kelas V-B</option>
                        <option value="Kelas VI-A">Kelas VI-A</option>
                    </select>
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Rombel *</label>
                    <input type="text" name="rombel" class="form-control" required value="Kelas 6" placeholder="Contoh: Kelas 6" style="border-radius:8px; font-size:13px;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Tahun Ajaran *</label>
                    <input type="text" name="tahun_ajaran" class="form-control" required value="2026/2027" style="border-radius:8px; font-size:13px;">
                </div>
            </div>

            <div style="display:flex; gap:10px; margin-bottom:18px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_ortu" class="form-control" placeholder="Opsional" style="border-radius:8px; font-size:13px;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">No. HP Orang Tua</label>
                    <input type="text" name="no_hp_ortu" class="form-control" placeholder="Opsional" style="border-radius:8px; font-size:13px;">
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modalTambahSiswa').style.display='none';" class="btn-admin-secondary">Batal</button>
                <button type="submit" class="btn-admin-primary"><i class="fa fa-save"></i> Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT SISWA --}}
<div id="modalEditSiswa" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#FFFFFF; border-radius:16px; padding:28px; width:100%; max-width:520px; margin:20px; box-shadow:0 20px 60px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid #FFE5E5;">
            <h4 style="margin:0; font-size:17px; font-weight:800; color:#CC0000;">
                <i class="fa fa-pencil" style="margin-right:8px;"></i>Edit Data Siswa
            </h4>
            <button type="button" onclick="document.getElementById('modalEditSiswa').style.display='none';" style="background:none; border:none; font-size:20px; color:#aaa; cursor:pointer;">&times;</button>
        </div>

        <form id="formEditSiswa" method="POST">
            @csrf
            @method('PUT')
            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">NISN *</label>
                    <input type="text" name="nisn" id="editSiswaNisn" class="form-control" required style="border-radius:8px; font-size:13px;">
                </div>
                <div style="width:140px;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" id="editSiswaJk" class="form-control" required style="border-radius:8px; font-size:13px;">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Nama Lengkap Siswa *</label>
                <input type="text" name="nama" id="editSiswaNama" class="form-control" required style="border-radius:8px; font-size:13px;">
            </div>

            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Kelas *</label>
                    <input type="text" name="kelas" id="editSiswaKelas" class="form-control" required style="border-radius:8px; font-size:13px;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Rombel *</label>
                    <input type="text" name="rombel" id="editSiswaRombel" class="form-control" required style="border-radius:8px; font-size:13px;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Tahun Ajaran *</label>
                    <input type="text" name="tahun_ajaran" id="editSiswaTa" class="form-control" required style="border-radius:8px; font-size:13px;">
                </div>
            </div>

            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_ortu" id="editSiswaOrtu" class="form-control" style="border-radius:8px; font-size:13px;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">No. HP Orang Tua</label>
                    <input type="text" name="no_hp_ortu" id="editSiswaHp" class="form-control" style="border-radius:8px; font-size:13px;">
                </div>
            </div>

            <div style="margin-bottom:18px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Status Siswa</label>
                <select name="is_active" id="editSiswaAktif" class="form-control" style="border-radius:8px; font-size:13px;">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modalEditSiswa').style.display='none';" class="btn-admin-secondary">Batal</button>
                <button type="submit" class="btn-admin-primary"><i class="fa fa-save"></i> Perbarui Siswa</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH AGENDA --}}
<div id="modalTambahAgenda" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#FFFFFF; border-radius:16px; padding:28px; width:100%; max-width:460px; margin:20px; box-shadow:0 20px 60px rgba(0,0,0,0.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid #FFE5E5;">
            <h4 style="margin:0; font-size:17px; font-weight:800; color:#CC0000;">
                <i class="fa fa-calendar-plus-o" style="margin-right:8px;"></i>Tambah Agenda Sekolah
            </h4>
            <button type="button" onclick="document.getElementById('modalTambahAgenda').style.display='none';" style="background:none; border:none; font-size:20px; color:#aaa; cursor:pointer;">&times;</button>
        </div>

        <form action="{{ route('admin.agenda.store') }}" method="POST">
            @csrf
            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Tanggal Kegiatan *</label>
                <input type="date" name="tanggal" class="form-control" required value="{{ date('Y-m-d') }}" style="border-radius:8px; font-size:13px;">
            </div>
            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Judul Agenda *</label>
                <input type="text" name="judul" class="form-control" required placeholder="Contoh: Rapat Persiapan PAS Ganjil" style="border-radius:8px; font-size:13px;">
            </div>
            <div style="margin-bottom:18px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Keterangan (Opsional)</label>
                <textarea name="keterangan" rows="2" class="form-control" placeholder="Catatan tambahan..." style="border-radius:8px; font-size:13px;"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modalTambahAgenda').style.display='none';" class="btn-admin-secondary">Batal</button>
                <button type="submit" class="btn-admin-primary"><i class="fa fa-save"></i> Simpan Agenda</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT AGENDA --}}
<div id="modalEditAgenda" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#FFFFFF; border-radius:16px; padding:28px; width:100%; max-width:460px; margin:20px; box-shadow:0 20px 60px rgba(0,0,0,0.25);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid #FFE5E5;">
            <h4 style="margin:0; font-size:17px; font-weight:800; color:#CC0000;">
                <i class="fa fa-pencil" style="margin-right:8px;"></i>Edit Agenda Sekolah
            </h4>
            <button type="button" onclick="document.getElementById('modalEditAgenda').style.display='none';" style="background:none; border:none; font-size:20px; color:#aaa; cursor:pointer;">&times;</button>
        </div>

        <form id="formEditAgenda" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Tanggal Kegiatan *</label>
                <input type="date" name="tanggal" id="editAgendaTanggal" class="form-control" required style="border-radius:8px; font-size:13px;">
            </div>
            <div style="margin-bottom:12px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Judul Agenda *</label>
                <input type="text" name="judul" id="editAgendaJudul" class="form-control" required style="border-radius:8px; font-size:13px;">
            </div>
            <div style="margin-bottom:18px;">
                <label style="font-size:12px; font-weight:700; color:#555; display:block; margin-bottom:4px;">Keterangan (Opsional)</label>
                <textarea name="keterangan" id="editAgendaKeterangan" rows="2" class="form-control" style="border-radius:8px; font-size:13px;"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modalEditAgenda').style.display='none';" class="btn-admin-secondary">Batal</button>
                <button type="submit" class="btn-admin-primary"><i class="fa fa-save"></i> Perbarui Agenda</button>
            </div>
        </form>
    </div>
</div>

<script>
function prosesUploadDashboard(rawId, status) {
    var label = status === 'diterima' ? 'menerima' : 'menolak';
    var catatan = prompt('Konfirmasi ' + label + ' upload nilai ini.\nMasukkan catatan untuk guru (opsional):');
    if (catatan !== null) {
        var form = document.getElementById('formProsesUploadDash');
        form.action = '{{ url("admin/nilai/upload") }}/' + rawId + '/proses';
        document.getElementById('dashInputStatusUpload').value = status;
        document.getElementById('dashInputCatatanUpload').value = catatan;
        form.submit();
    }
}

function bukaModalEditSiswa(siswa) {
    var form = document.getElementById('formEditSiswa');
    form.action = '{{ url("admin/siswa") }}/' + siswa.id;
    document.getElementById('editSiswaNisn').value = siswa.nisn || '';
    document.getElementById('editSiswaNama').value = siswa.nama || '';
    document.getElementById('editSiswaJk').value = siswa.jenis_kelamin || 'L';
    document.getElementById('editSiswaKelas').value = siswa.kelas || '';
    document.getElementById('editSiswaRombel').value = siswa.rombel || '';
    document.getElementById('editSiswaTa').value = siswa.tahun_ajaran || '2026/2027';
    document.getElementById('editSiswaOrtu').value = siswa.nama_ortu || '';
    document.getElementById('editSiswaHp').value = siswa.no_hp_ortu || '';
    document.getElementById('editSiswaAktif').value = siswa.is_active ? '1' : '0';
    document.getElementById('modalEditSiswa').style.display = 'flex';
}

function bukaModalEditAgenda(id, tanggal, judul, keterangan) {
    var form = document.getElementById('formEditAgenda');
    form.action = '{{ url("admin/agenda") }}/' + id;
    document.getElementById('editAgendaTanggal').value = tanggal || '';
    document.getElementById('editAgendaJudul').value = judul || '';
    document.getElementById('editAgendaKeterangan').value = keterangan || '';
    document.getElementById('modalEditAgenda').style.display = 'flex';
}
</script>
@endsection
