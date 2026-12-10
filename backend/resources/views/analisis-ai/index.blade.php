@extends('layouts.app')

@section('content')
@php
    $statusAi = $analisisAi['status'] ?? 'Normal';
    $badgeClass = match ($statusAi) {
        'Kritis'  => 'bg-danger text-white',
        'Waspada' => 'bg-warning text-dark',
        default   => 'bg-success text-white',
    };
    $textClass = match ($statusAi) {
        'Kritis'  => 'text-danger',
        'Waspada' => 'text-warning',
        default   => 'text-success',
    };
@endphp

<div class="container-fluid p-0">
    {{-- Header Halaman --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Analisis AI</h3>
            <p class="text-muted mb-0">
                Pemantauan kondisi &amp; indikasi gangguan mesin
                <strong class="text-dark">{{ $mesinUtama->nama ?? 'Mesin Utama' }}</strong>
                berdasarkan data sensor dan jadwal perawatan
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('analisis-ai.index') }}" class="btn btn-light border">
                Muat Ulang
            </a>
            <a href="{{ route('analisis-ai.index', ['refresh' => 1]) }}"
               class="btn text-white fw-semibold"
               style="background-color: #30b9d4; border-color: #30b9d4;">
                Analisis Ulang AI
            </a>
        </div>
    </div>

    {{-- Kartu Hasil Analisis Utama --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $badgeClass }} px-3 py-2 fs-6 rounded-pill">{{ $statusAi }}</span>
                    <span class="fw-semibold {{ $textClass }}">Status Kondisi Mesin</span>
                </div>
                <small class="text-muted">
                    Sumber: <strong>{{ $analisisAi['sumber'] ?? 'aturan_lokal' }}</strong>
                    &bull; Diperbarui: <strong>{{ $analisisAi['diperbarui_pada'] ?? '-' }}</strong>
                </small>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="small text-uppercase fw-semibold text-muted mb-1">Ringkasan Kondisi</div>
                    <p class="mb-0 fs-6">{{ $analisisAi['ringkasan'] ?? 'Tidak ada pola anomali signifikan.' }}</p>
                </div>

                <div class="col-lg-4">
                    <div class="small text-uppercase fw-semibold text-muted mb-1">Dugaan Penyebab</div>
                    <p class="mb-0 fs-6">{{ $analisisAi['dugaan_penyebab'] ?? '-' }}</p>
                </div>

                <div class="col-lg-4">
                    <div class="small text-uppercase fw-semibold text-muted mb-1">Saran Tindakan</div>
                    <p class="mb-0 fs-6">{{ $analisisAi['saran_tindakan'] ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Metrik Sensor Terakhir vs Rata-rata --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Suara Terakhir vs Rata-rata</small>
                    <h4 class="fw-bold mt-2 mb-1">
                        {{ data_get($sensorTerakhir, 'suara') !== null ? number_format((float) data_get($sensorTerakhir, 'suara'), 1) : '-' }}
                        <span class="text-muted fs-6 fw-normal">
                            / rata-rata {{ $rataSensor['suara'] !== null ? number_format((float) $rataSensor['suara'], 1) : '-' }}
                        </span>
                    </h4>
                    <small class="text-muted">Pantau lonjakan suara gesekan / pelumasan</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Getaran RMS Terakhir vs Rata-rata</small>
                    <h4 class="fw-bold mt-2 mb-1">
                        {{ data_get($sensorTerakhir, 'getaran_rms') !== null ? number_format((float) data_get($sensorTerakhir, 'getaran_rms'), 3) : '-' }}
                        <span class="text-muted fs-6 fw-normal">
                            / rata-rata {{ $rataSensor['getaran'] !== null ? number_format((float) $rataSensor['getaran'], 3) : '-' }}
                        </span>
                    </h4>
                    <small class="text-muted">Indikasi keseimbangan &amp; kestabilan gerak</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Suhu Terakhir vs Rata-rata</small>
                    <h4 class="fw-bold mt-2 mb-1">
                        {{ data_get($sensorTerakhir, 'suhu') !== null ? number_format((float) data_get($sensorTerakhir, 'suhu'), 1) . ' °C' : '-' }}
                        <span class="text-muted fs-6 fw-normal">
                            / rata-rata {{ $rataSensor['suhu'] !== null ? number_format((float) $rataSensor['suhu'], 1) . ' °C' : '-' }}
                        </span>
                    </h4>
                    <small class="text-muted">Pantau panas berlebih saat operasi</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Informasi Mesin & Jadwal Servis --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Konteks Mesin &amp; Jadwal Servis</h6>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <small class="text-muted d-block">Nama Mesin</small>
                    <span class="fw-semibold">{{ $mesinUtama->nama ?? '-' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <small class="text-muted d-block">Mode Pemantauan</small>
                    <span class="fw-semibold text-uppercase">{{ $mesinUtama->mode_pemantauan ?? '-' }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <small class="text-muted d-block">Interval Servis</small>
                    <span class="fw-semibold">
                        {{ $mesinUtama?->interval_servis_hari ? $mesinUtama->interval_servis_hari . ' hari' : '-' }}
                    </span>
                </div>
                <div class="col-6 col-md-3">
                    <small class="text-muted d-block">Servis Terakhir</small>
                    <span class="fw-semibold">
                        {{ !empty($mesinUtama?->terakhir_servis_at) ? \Carbon\Carbon::parse($mesinUtama->terakhir_servis_at)->format('d/m/Y') : '-' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Bacaan Sensor Terbaru --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Riwayat Bacaan Sensor Terbaru</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Suara</th>
                            <th>Getaran RMS</th>
                            <th>Suhu (°C)</th>
                            <th>Beban</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($riwayatSensor ?? collect())->sortByDesc('id')->take(10) as $row)
                            @php
                                $waktuRow = data_get($row, 'waktu') ?? data_get($row, 'created_at');
                            @endphp
                            <tr>
                                <td>{{ !empty($waktuRow) ? \Carbon\Carbon::parse($waktuRow)->format('d/m/Y H:i:s') : '-' }}</td>
                                <td>{{ data_get($row, 'suara') !== null ? number_format((float) data_get($row, 'suara'), 1) : '-' }}</td>
                                <td>{{ data_get($row, 'getaran_rms') !== null ? number_format((float) data_get($row, 'getaran_rms'), 3) : '-' }}</td>
                                <td>{{ data_get($row, 'suhu') !== null ? number_format((float) data_get($row, 'suhu'), 1) : '-' }}</td>
                                <td>{{ data_get($row, 'beban') ?? '-' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ data_get($row, 'status') ?? '-' }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada data riwayat sensor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection