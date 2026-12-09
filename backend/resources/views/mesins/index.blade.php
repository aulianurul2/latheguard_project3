@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Data Mesin</h4>
            <small class="text-muted">Kelola daftar mesin, status operasional, dan total jam kerja berbobot</small>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-primary-subtle text-primary border px-3 py-2">
                Total Mesin: <strong>{{ $ringkasan['total'] }}</strong>
            </span>
            <span class="badge bg-success-subtle text-success border px-3 py-2">
                Aktif: <strong>{{ $ringkasan['aktif'] }}</strong>
            </span>
            <span class="badge bg-secondary-subtle text-secondary border px-3 py-2">
                Total Jam: <strong>{{ number_format($ringkasan['total_jam'], 1, ',', '.') }} jam</strong>
            </span>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success rounded-3">{{ session('success') }}</div>
    @endif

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
                                    <th>Mesin</th>
                                    <th>Tipe / Model</th>
                                    <th>Tgl Pasang</th>
                                    <th>Jam Berbobot</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($mesins as $m)
                                    @php
                                        $isAktif = ($m->status_operasional ?? 'aktif') === 'aktif';
                                        $badgeClass = $isAktif ? 'bg-success' : 'bg-secondary';
                                        $labelStatus = $isAktif ? 'Aktif' : ucfirst($m->status_operasional);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $m->nama }}</div>
                                            <small class="text-muted">
                                                Last seen: {{ $m->last_seen_at ? $m->last_seen_at->format('d M Y H:i') : '-' }}
                                            </small>
                                        </td>
                                        <td>
                                            <div>{{ $m->tipe ?? '-' }}</div>
                                            <small class="text-muted">{{ $m->lokasi ?? '-' }}</small>
                                        </td>
                                        <td>
                                            {{ $m->tanggal_pasang ? \Carbon\Carbon::parse($m->tanggal_pasang)->format('d M Y') : '-' }}
                                        </td>
                                        <td>
                                            <span class="fw-semibold">{{ number_format($m->total_jam_berbobot, 1, ',', '.') }}</span>
                                            <small class="text-muted">jam</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ $badgeClass }}">{{ $labelStatus }}</span>
                                        </td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editMesinModal{{ $m->id }}">
                                                Edit
                                            </button>

                                            <form action="{{ route('mesins.destroy', $m->id) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus mesin {{ $m->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    {{-- Modal Edit Mesin --}}
                                    <div class="modal fade" id="editMesinModal{{ $m->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content rounded-3 border-0 shadow">
                                                <form action="{{ route('mesins.update', $m->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold">Edit Mesin — {{ $m->nama }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Nama Mesin</label>
                                                            <input type="text" name="nama" class="form-control"
                                                                   value="{{ old('nama', $m->nama) }}" required>
                                                        </div>
                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Tipe</label>
                                                                <input type="text" name="tipe" class="form-control"
                                                                       value="{{ old('tipe', $m->tipe) }}">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Lokasi</label>
                                                                <input type="text" name="lokasi" class="form-control"
                                                                       value="{{ old('lokasi', $m->lokasi) }}">
                                                            </div>
                                                        </div>
                                                        <div class="row g-3 mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Tanggal Pasang</label>
                                                                <input type="date" name="tanggal_pasang" class="form-control"
                                                                       value="{{ old('tanggal_pasang', $m->tanggal_pasang ? \Carbon\Carbon::parse($m->tanggal_pasang)->format('Y-m-d') : '') }}">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">Total Jam Berbobot</label>
                                                                <input type="number" step="0.1" min="0" name="total_jam_berbobot" class="form-control"
                                                                       value="{{ old('total_jam_berbobot', $m->total_jam_berbobot) }}">
                                                            </div>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label fw-semibold">Status Operasional</label>
                                                            <select name="status_operasional" class="form-select">
                                                                <option value="aktif" {{ ($m->status_operasional ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                                                <option value="nonaktif" {{ ($m->status_operasional ?? '') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                                                <option value="maintenance" {{ ($m->status_operasional ?? '') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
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
                                            Belum ada data mesin. Silakan tambahkan mesin melalui form di samping.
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
                    <h5 class="fw-bold text-dark mb-1">Tambah Mesin Baru</h5>
                    <small class="text-muted d-block mb-3">
                        Data mesin yang ditambahkan akan langsung tersimpan dan muncul aplikasi.
                    </small>

                    <form action="{{ route('mesins.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Mesin</label>
                            <input type="text" name="nama" class="form-control"
                                   value="{{ old('nama') }}"
                                   placeholder="Contoh: CNC Lathe #01 / Mesin Las A" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tipe / Model</label>
                            <input type="text" name="tipe" class="form-control"
                                   value="{{ old('tipe') }}"
                                   placeholder="Contoh: Bubut CNC / Inverter MIG">
                        </div>


                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal Pasang</label>
                            <input type="date" name="tanggal_pasang" class="form-control"
                                   value="{{ old('tanggal_pasang', now()->format('Y-m-d')) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Total Jam Berbobot Awal</label>
                            <input type="number" step="0.1" min="0" name="total_jam_berbobot" class="form-control"
                                   value="{{ old('total_jam_berbobot', 0) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Status Operasional</label>
                            <select name="status_operasional" class="form-select">
                                <option value="aktif" {{ old('status_operasional', 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="nonaktif" {{ old('status_operasional') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                <option value="maintenance" {{ old('status_operasional') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            Simpan Data Mesin
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection