@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
<style>
	@media print {
		.no-print, nav, aside, .sidebar, .btn { display: none !important; }
		.card { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
	}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
	<div>
		<span class="text-primary fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">REKAP & ANALISIS</span>
		<h1 class="h2 fw-bold text-dark mb-1">Laporan</h1>
		<p class="text-muted mb-0">Rekap riwayat maintenance, kondisi jam pakai komponen, dan statistik sensor mesin.</p>
	</div>
	<div class="d-flex gap-2 no-print">
		<a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
			Export CSV
		</a>
		<button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-3 px-3">
			Cetak / PDF
		</button>
	</div>
</div>

<!-- FILTER LAPORAN -->
<div class="card border-0 shadow-sm rounded-3 mb-4 no-print">
	<div class="card-body">
		<form method="GET" action="{{ route('laporan.index') }}" class="row g-3 align-items-end">
			<div class="col-md-2">
				<label class="form-label small fw-semibold text-muted">Dari tanggal</label>
				<input type="date" name="dari" value="{{ $dari }}" class="form-control form-control-sm">
			</div>
			<div class="col-md-2">
				<label class="form-label small fw-semibold text-muted">Sampai tanggal</label>
				<input type="date" name="sampai" value="{{ $sampai }}" class="form-control form-control-sm">
			</div>
			<div class="col-md-3">
				<label class="form-label small fw-semibold text-muted">Mesin</label>
				<select name="mesin_id" class="form-select form-select-sm">
					<option value="">Semua mesin</option>
					@foreach($mesins as $m)
						<option value="{{ $m->id }}" @selected((string)$mesinId === (string)$m->id)>
							{{ $m->kode ? $m->kode . ' - ' : '' }}{{ $m->nama }}
						</option>
					@endforeach
				</select>
			</div>
			<div class="col-md-3">
				<label class="form-label small fw-semibold text-muted">Jenis maintenance</label>
				<select name="jenis" class="form-select form-select-sm">
					<option value="">Semua jenis</option>
					<option value="Servis Preventif" @selected($jenis === 'Servis Preventif')>Servis Preventif</option>
					<option value="Perawatan Rutin" @selected($jenis === 'Perawatan Rutin')>Perawatan Rutin</option>
					<option value="Perbaikan Kerusakan" @selected($jenis === 'Perbaikan Kerusakan')>Perbaikan Kerusakan</option>
				</select>
			</div>
			<div class="col-md-2 d-flex gap-2">
				<button type="submit" class="btn btn-primary btn-sm w-100">Terapkan</button>
				<a href="{{ route('laporan.index') }}" class="btn btn-light btn-sm">Reset</a>
			</div>
		</form>
	</div>
</div>

<!-- RINGKASAN ANGKA -->
<div class="row g-3 mb-4">
	<div class="col-6 col-xl-3">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Total maintenance</small>
				<h2 class="fw-bold text-primary my-2">{{ $ringkasanMaintenance['total'] }}</h2>
				<small class="text-muted">
					Preventif: {{ $ringkasanMaintenance['preventif'] }} • Rutin: {{ $ringkasanMaintenance['rutin'] }}
				</small>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Perbaikan kerusakan</small>
				<h2 class="fw-bold text-danger my-2">{{ $ringkasanMaintenance['kerusakan'] }}</h2>
				<small class="text-muted">Dalam periode terpilih</small>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Suhu rata-rata / maks</small>
				<h3 class="fw-bold text-dark my-2">{{ number_format($statistikSensor['suhu_rata'], 1, ',', '.') }}°C / {{ number_format($statistikSensor['suhu_maks'], 1, ',', '.') }}°C</h3>
				<small class="text-muted">Thermocouple Type-K ({{ $statistikSensor['jumlah_log'] }} log)</small>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Getaran rata-rata / maks</small>
				<h3 class="fw-bold text-success my-2">{{ number_format($statistikSensor['getaran_rata'], 3, ',', '.') }}g / {{ number_format($statistikSensor['getaran_maks'], 3, ',', '.') }}g</h3>
				<small class="text-muted">ADXL345 • Suara avg {{ number_format($statistikSensor['suara_rata'], 0, ',', '.') }} ADC</small>
			</div>
		</div>
	</div>
</div>

<!-- TABEL RIWAYAT MAINTENANCE -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
	<div class="card-header bg-transparent border-0 pt-3 pb-0">
		<h5 class="fw-bold text-dark mb-0">Rekap Riwayat Maintenance</h5>
		<small class="text-muted">Periode {{ \Carbon\Carbon::parse($dari)->format('d M Y') }} – {{ \Carbon\Carbon::parse($sampai)->format('d M Y') }}</small>
	</div>
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th>Tanggal</th>
						<th>Mesin</th>
						<th>Komponen</th>
						<th>Jenis</th>
						<th>Jam Saat Servis</th>
						<th>Catatan</th>
						<th>Petugas</th>
					</tr>
				</thead>
				<tbody>
					@forelse($riwayats as $item)
						<tr>
							<td>{{ \Carbon\Carbon::parse($item->tanggal_maintenance)->format('d/m/Y H:i') }}</td>
							<td>{{ $item->mesin->nama ?? '-' }}</td>
							<td>{{ $item->komponen->nama ?? 'Umum / Mesin' }}</td>
							<td>
								<span class="badge bg-primary-subtle text-primary">{{ $item->jenis }}</span>
							</td>
							<td>{{ number_format((float) $item->jam_saat_servis, 1, ',', '.') }} jam</td>
							<td>{{ $item->catatan ?: '-' }}</td>
							<td>{{ $item->user->name ?? '-' }}</td>
						</tr>
					@empty
						<tr>
							<td colspan="7" class="text-center text-muted py-4">Tidak ada riwayat maintenance pada filter ini.</td>
						</tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</div>
</div>

<!-- TABEL KONDISI KOMPONEN -->
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-header bg-transparent border-0 pt-3 pb-0">
		<h5 class="fw-bold text-dark mb-0">Rekap Jam Pakai & Interval Komponen</h5>
		<small class="text-muted">Kondisi terkini komponen terpasang</small>
	</div>
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th>Komponen</th>
						<th>Mesin</th>
						<th>Jam Terpakai</th>
						<th>Interval</th>
						<th>Persentase</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
					@forelse($komponens as $k)
						<tr>
							<td class="fw-semibold">{{ $k->nama }}</td>
							<td>{{ $k->mesin->nama ?? '-' }}</td>
							<td>{{ number_format((float) $k->jam_terpakai, 1, ',', '.') }} jam</td>
							<td>{{ number_format((float) $k->interval_jam, 1, ',', '.') }} jam</td>
							<td>{{ number_format($k->persen_pakai, 1, ',', '.') }}%</td>
							<td>
								@if($k->status_jadwal === 'Terlambat')
									<span class="badge bg-danger-subtle text-danger">Terlambat</span>
								@elseif($k->status_jadwal === 'Mendekati')
									<span class="badge bg-warning-subtle text-warning">Mendekati</span>
								@else
									<span class="badge bg-success-subtle text-success">Normal</span>
								@endif
							</td>
						</tr>
					@empty
						<tr>
							<td colspan="6" class="text-center text-muted py-4">Belum ada data komponen.</td>
						</tr>
					@endforelse
				</tbody>
			</table>
		</div>
	</div>
</div>
@endsection