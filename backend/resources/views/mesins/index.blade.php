@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Data Mesin & Peralatan</h4>
            <small class="text-muted">
                Pisahkan mesin dengan <strong>Sensor Otomatis</strong> (alat sensor saat ini baru ada 1 unit) dan mesin dengan <strong>Jadwal Rutin</strong> (pengingat servis berkala, misal tiap 60 hari).
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-primary-subtle text-primary border px-3 py-2">
                Total Mesin: <strong>{{ $ringkasan['total'] }}</strong>
            </span>
            <span class="badge bg-info-subtle text-info-emphasis border px-3 py-2">
                Sensor Otomatis: <strong>{{ $ringkasan['sensor_otomatis'] }}</strong>
            </span>
            <span class="badge bg-secondary-subtle text-secondary border px-3 py-2">
                Jadwal Rutin: <strong>{{ $ringkasan['jadwal_rutin'] }}</strong>
            </span>
            <span class="badge bg-success-subtle text-success border px-3 py-2">
                Aktif: <strong>{{ $ringkasan['aktif'] }}</strong>
            </span>
        </div>
    </div>


    @if ($errors->any())
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        {{-- Tabel Daftar Mesin --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Mesin / Alat</th>
                                    <th>Jenis</th>
                                    <th>Tgl Pasang</th>
                                    <th>Pemantauan</th>
                                    <th>Kondisi</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($mesins as $m)
                                    @php
                                        $isOtomatis = $m->isSensorOtomatis();
                                        $isAktif = ($m->status_operasional ?? 'aktif') === 'aktif';
                                        $badgeStatus = $isAktif ? 'bg-success' : 'bg-secondary';
                                        $labelStatus = match($m->status_operasional ?? 'aktif') {
                                            'aktif' => 'Siap Dipakai',
                                            'maintenance' => 'Sedang Diservis',
                                            'nonaktif' => 'Tidak Dipakai',
                                            default => ucfirst($m->status_operasional),
                                        };
                                        $jadwalBerikutnya = $m->jadwalServisBerikutnya();
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-semibold text-dark">{{ $m->nama }}</span>
                                                @if ($isOtomatis)
                                                    <span class="badge bg-info-subtle text-info-emphasis border">Sensor Otomatis</span>
                                                @else
                                                    <span class="badge bg-light text-secondary border">Jadwal Rutin</span>
                                                @endif
                                            </div>
                                            @if ($isOtomatis)
                                                <small class="text-muted">
                                                    Update alat: {{ $m->last_seen_at ? $m->last_seen_at->format('d M Y H:i') : 'Menunggu kiriman dari alat' }}
                                                </small>
                                            @else
                                                <small class="text-muted">
                                                    Pengingat servis berkala (tanpa alat sensor)
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $m->tipe ?? '-' }}</div>
                                            @if (!empty($m->lokasi))
                                                <small class="text-muted">{{ $m->lokasi }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $m->tanggal_pasang ? \Carbon\Carbon::parse($m->tanggal_pasang)->format('d M Y') : '-' }}
                                        </td>
                                        <td>
                                            @if ($isOtomatis)
                                                <div class="fw-semibold text-dark">
                                                    {{ number_format($m->total_jam_berbobot, 1, ',', '.') }} <small class="text-muted fw-normal">jam kerja</small>
                                                </div>
                                                <small class="text-muted">Dihitung otomatis</small>
                                            @else
                                                @php $hari = $m->interval_servis_hari ?? 60; @endphp
                                                <div class="fw-semibold text-dark">Tiap {{ $hari }} hari</div>
                                                <small class="text-muted">
                                                    Servis berikutnya: {{ $jadwalBerikutnya ? $jadwalBerikutnya->format('d M Y') : '-' }}
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $badgeStatus }}">{{ $labelStatus }}</span>
                                        </td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editMesinModal{{ $m->id }}">
                                                Ubah
                                            </button>

                                            <form action="{{ route('mesins.destroy', $m->id) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus data {{ $m->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    {{-- Modal Ubah Mesin --}}
                                    <div class="modal fade" id="editMesinModal{{ $m->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content rounded-3 border-0 shadow">
                                                <form action="{{ route('mesins.update', $m->id) }}" method="POST" class="form-mode-mesin">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Ubah Data — {{ $m->nama }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Nama Mesin / Alat</label>
                                                            <input type="text" name="nama" class="form-control"
                                                                value="{{ old('nama', $m->nama) }}" required>
                                                        </div>

                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Jenis Mesin</label>
                                                                <input type="text" name="tipe" class="form-control"
                                                                    value="{{ old('tipe', $m->tipe) }}">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Tanggal Pasang</label>
                                                                <input type="date" name="tanggal_pasang" class="form-control"
                                                                    value="{{ old('tanggal_pasang', !empty($m->tanggal_pasang) ? \Carbon\Carbon::parse($m->tanggal_pasang)->format('Y-m-d') : '') }}">
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Cara Pemantauan</label>
                                                            <select name="mode_pemantauan" class="form-select mode-select">
                                                                <option value="berkala" {{ ($m->mode_pemantauan ?? 'berkala') === 'berkala' ? 'selected' : '' }}>
                                                                    Jadwal Rutin (Pengingat berkala, tanpa alat sensor)
                                                                </option>
                                                                <option value="iot" {{ ($m->mode_pemantauan ?? 'berkala') === 'iot' ? 'selected' : '' }}>
                                                                    Sensor Otomatis (Pakai alat sensor — saat ini baru ada 1 unit)
                                                                </option>
                                                            </select>
                                                        </div>

                                                        <div class="box-mode-iot {{ $isOtomatis ? '' : 'd-none' }} mb-3">
                                                            <label class="form-label fw-semibold">Total Jam Kerja Saat Ini</label>
                                                            <input type="number" step="any" min="0" name="total_jam_berbobot" class="form-control"
                                                                value="{{ old('total_jam_berbobot', $m->total_jam_berbobot) }}">
                                                            <small class="text-muted">Dipakai untuk mesin yang terpasang alat sensor (seperti mesin bubut utama).</small>
                                                        </div>

                                                        <div class="box-mode-berkala {{ $isOtomatis ? 'd-none' : '' }} mb-3">
                                                            <div class="row g-3">
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-semibold">Servis Tiap Berapa Hari?</label>
                                                                    <input type="number" min="1" max="3650" name="interval_servis_hari" class="form-control"
                                                                        value="{{ old('interval_servis_hari', $m->interval_servis_hari ?? 60) }}">
                                                                    <small class="text-muted">Contoh: 60 hari (~2 bulan)</small>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-semibold">Servis Terakhir</label>
                                                                    <input type="date" name="terakhir_servis_at" class="form-control"
                                                                        value="{{ old('terakhir_servis_at', !empty($m->terakhir_servis_at) ? \Carbon\Carbon::parse($m->terakhir_servis_at)->format('Y-m-d') : '') }}">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="mb-0">
                                                            <label class="form-label fw-semibold">Kondisi Mesin</label>
                                                            <select name="status_operasional" class="form-select">
                                                                <option value="aktif" {{ ($m->status_operasional ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Siap Dipakai</option>
                                                                <option value="maintenance" {{ ($m->status_operasional ?? '') === 'maintenance' ? 'selected' : '' }}>Sedang Diservis</option>
                                                                <option value="nonaktif" {{ ($m->status_operasional ?? '') === 'nonaktif' ? 'selected' : '' }}>Tidak Dipakai</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Belum ada data mesin. Silakan tambahkan lewat form di samping.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Tambah Mesin --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <h5 class="fw-bold text-dark mb-1">Tambah Mesin / Alat</h5>
                    <small class="text-muted d-block mb-3">
                        Pilih <strong>Jadwal Rutin</strong> untuk mesin biasa, atau <strong>Sensor Otomatis</strong> bila dipasangi alat sensor.
                    </small>

                    <form action="{{ route('mesins.store') }}" method="POST" class="form-mode-mesin">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Mesin / Alat</label>
                            <input type="text" name="nama" class="form-control"
                                   value="{{ old('nama') }}"
                                   placeholder="Contoh: Mesin Bubut Utama / Mesin Las" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jenis Mesin</label>
                            <input type="text" name="tipe" class="form-control"
                                   value="{{ old('tipe') }}"
                                   placeholder="Contoh: Bubut / Las Listrik">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal Pasang</label>
                            <input type="date" name="tanggal_pasang" class="form-control"
                                   value="{{ old('tanggal_pasang', now()->format('Y-m-d')) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Cara Pemantauan</label>
                            @php
                                $modeLama = old('mode_pemantauan', 'berkala');
                                $mesinAktifSensor = $mesins->firstWhere('mode_pemantauan', 'iot');
                            @endphp
                            <select name="mode_pemantauan" class="form-select mode-select">
                                <option value="berkala" {{ $modeLama === 'berkala' ? 'selected' : '' }}>
                                    Jadwal Rutin (Pengingat berkala, tanpa alat sensor)
                                </option>
                                <option value="iot" {{ $modeLama === 'iot' ? 'selected' : '' }}>
                                    Sensor Otomatis (Hanya 1 mesin — otomatis memindahkan dari mesin lain)
                                </option>
                            </select>
                            <small class="text-muted d-block mt-1">
                                @if ($mesinAktifSensor)
                                    Alat sensor sedang dipakai di <strong>{{ $mesinAktifSensor->nama }}</strong>. Jika dipilih di sini, pantauan otomatis akan dipindahkan.
                                @else
                                    Alat sensor saat ini baru ada 1 unit untuk 1 mesin.
                                @endif
                            </small>
                        </div>

                        <div class="box-mode-iot {{ $modeLama === 'iot' ? '' : 'd-none' }} mb-3">
                            <label class="form-label fw-semibold">Total Jam Kerja Awal</label>
                            <input type="number" step="0.1" min="0" name="total_jam_berbobot" class="form-control"
                                   value="{{ old('total_jam_berbobot', 0) }}">
                        </div>

                        <div class="box-mode-berkala {{ $modeLama === 'iot' ? 'd-none' : '' }} mb-3">
                            <label class="form-label fw-semibold">Servis Tiap Berapa Hari?</label>
                            <input type="number" min="1" max="3650" name="interval_servis_hari" class="form-control"
                                   value="{{ old('interval_servis_hari', 60) }}">
                            <small class="text-muted d-block mt-1">
                                Misal isi <strong>60</strong> untuk pengingat servis sekitar 2 bulan sekali.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kondisi Mesin</label>
                            <select name="status_operasional" class="form-select">
                                <option value="aktif" {{ old('status_operasional', 'aktif') === 'aktif' ? 'selected' : '' }}>Siap Dipakai</option>
                                <option value="maintenance" {{ old('status_operasional') === 'maintenance' ? 'selected' : '' }}>Sedang Diservis</option>
                                <option value="nonaktif" {{ old('status_operasional') === 'nonaktif' ? 'selected' : '' }}>Tidak Dipakai</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            Simpan Data
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function sinkronMode(form) {
        const select = form.querySelector('.mode-select');
        const boxIot = form.querySelector('.box-mode-iot');
        const boxBerkala = form.querySelector('.box-mode-berkala');
        if (!select) return;

        const isIot = select.value === 'iot';
        if (boxIot) boxIot.classList.toggle('d-none', !isIot);
        if (boxBerkala) boxBerkala.classList.toggle('d-none', isIot);
    }

    document.querySelectorAll('.form-mode-mesin').forEach(function (form) {
        sinkronMode(form);
        const select = form.querySelector('.mode-select');
        if (select) {
            select.addEventListener('change', function () {
                sinkronMode(form);
            });
        }
    });
});
</script>
@endsection