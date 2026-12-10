@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
	$mesinAktifSensor = $mesin ?? $mesinUtama;
	$punyaSensorAktif = $mesinAktifSensor && (($mesinAktifSensor->mode_pemantauan ?? null) === 'iot');

	$suhuTerakhir    = data_get($sensorTerakhir, 'suhu');
	$getaranTerakhir = data_get($sensorTerakhir, 'getaran_rms');
	$suaraTerakhir   = data_get($sensorTerakhir, 'suara');
	$statusSensor    = data_get($sensorTerakhir, 'status');
	$bebanSensor     = data_get($sensorTerakhir, 'beban');
	$waktuSensor     = data_get($sensorTerakhir, 'waktu') ?? data_get($sensorTerakhir, 'created_at');

	$suhuRata    = data_get($rataSensor, 'suhu');
	$getaranRata = data_get($rataSensor, 'getaran');
	$suaraRata   = data_get($rataSensor, 'suara');

	$jamOperasi = (float) data_get($mesinAktifSensor, 'total_jam_berbobot', 0);

	$labelStatus = match ($statusSensor) {
		'idle'    => 'Idle',
		'off'     => 'Mati',
		'active'  => 'Aktif',
		default   => $sensorTerakhir ? 'Aktif' : 'Siaga',
	};
@endphp

<div class="d-flex justify-content-between align-items-end mb-4">
	<div>
		<span class="text-primary fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">GAMBARAN UMUM</span>
		<h1 class="h2 fw-bold text-dark mb-1">Dashboard</h1>
		<p class="text-muted mb-0">Pantau kondisi mesin, rencanakan perawatan dengan lebih pasti.</p>
	</div>
	<div>
		<span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-3 fw-semibold">
			01–20 Nov 2026
		</span>
	</div>
</div>

<!-- RINGKASAN PERALATAN BENGKEL -->
<div class="d-flex justify-content-between align-items-center mb-2">
	<div>
		<h5 class="fw-bold text-dark mb-0">Ringkasan peralatan bengkel</h5>
		<small class="text-muted">Seluruh peralatan • Data maintenance dicatat manual</small>
	</div>
	<a href="{{ url('/peralatan') }}" class="text-primary fw-semibold small text-decoration-none">Lihat semua peralatan →</a>
</div>

<div class="row g-3 mb-3">
	<div class="col-6 col-md-4 col-xl">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<span class="text-muted small fw-medium">Total peralatan</span>
					<span class="bg-primary rounded-pill" style="width: 4px; height: 14px;"></span>
				</div>
				<h2 class="fw-bold text-primary my-2">{{ $totalKomponen }}</h2>
				<small class="text-muted">
					{{ $jumlahKategori }} kategori • {{ $komponenRusak }} rusak
				</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<span class="text-muted small fw-medium">Maintenance normal</span>
					<span class="bg-success rounded-pill" style="width: 4px; height: 14px;"></span>
				</div>
				<h2 class="fw-bold text-success my-2">{{ $normal }}</h2>
				<small class="text-muted">{{ $persenNormal }}% dari seluruh komponen</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<span class="text-muted small fw-medium">Mendekati jadwal</span>
					<span class="bg-warning rounded-pill" style="width: 4px; height: 14px;"></span>
				</div>
				<h2 class="fw-bold text-warning my-2">{{ $mendekati }}</h2>
				<small class="text-muted">≥ 80% interval jam pakai</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-6 col-xl">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<span class="text-muted small fw-medium">Maintenance terlambat</span>
					<span class="bg-danger rounded-pill" style="width: 4px; height: 14px;"></span>
				</div>
				<h2 class="fw-bold text-danger my-2">{{ $terlambat }}</h2>
				<small class="text-muted">≥ 100% interval / perlu servis</small>
			</div>
		</div>
	</div>

	<div class="col-12 col-md-6 col-xl">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<span class="text-muted small fw-medium">Mesin bubut IoT</span>
					<span class="bg-primary rounded-pill" style="width: 4px; height: 14px;"></span>
				</div>
				<h2 class="fw-bold text-primary my-2">{{ $punyaSensorAktif ? '1 / 1' : '0 / 1' }}</h2>
				<small class="text-muted">
					{{ $punyaSensorAktif ? ($mesinAktifSensor->nama ?? 'Mesin aktif sensor') : 'Belum ada mesin sensor' }}
				</small>
			</div>
		</div>
	</div>
</div>

<!-- BAR KESEHATAN MAINTENANCE -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
	<div class="card-body py-3">
		<div class="row align-items-center g-3">
			<div class="col-md-3">
				<div class="fw-bold text-dark small">Kesehatan maintenance</div>
				<small class="text-muted">{{ $totalKomponen }} peralatan</small>
			</div>
			<div class="col-md-6">
				<div class="progress" style="height: 8px; background-color: transparent;">
					<div class="progress-bar bg-success rounded-pill me-1" style="width: {{ $persenNormal }}%"></div>
					<div class="progress-bar bg-warning rounded-pill me-1" style="width: {{ $persenMendekati }}%"></div>
					<div class="progress-bar bg-danger rounded-pill" style="width: {{ $persenTerlambat }}%"></div>
				</div>
			</div>
			<div class="col-md-3 text-md-end small fw-semibold">
				<span class="text-success me-2">● Normal {{ $normal }}</span>
				<span class="text-warning me-2">● Segera {{ $mendekati }}</span>
				<span class="text-danger">● Terlambat {{ $terlambat }}</span>
			</div>
		</div>
	</div>
</div>

<!-- MONITORING MESIN BUBUT -->
<div class="d-flex justify-content-between align-items-center mb-2">
	<div class="d-flex align-items-center gap-2">
		<h5 class="fw-bold text-dark mb-0">Monitoring mesin bubut</h5>
		<span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 10px;">
			{{ $punyaSensorAktif ? 'SENSOR OTOMATIS AKTIF' : 'KHUSUS MESIN BUBUT IoT' }}
		</span>
	</div>
	<a href="{{ url('/sensor') }}" class="text-primary fw-semibold small text-decoration-none">Buka monitoring lengkap →</a>
</div>

<div class="alert bg-primary-subtle border-0 rounded-3 d-flex flex-wrap justify-content-between align-items-center py-2 px-3 mb-3">
	<div>
		<strong class="text-dark">{{ $mesinAktifSensor->kode ?? 'MB-001' }} / {{ $mesinAktifSensor->nama ?? 'Mesin Bubut 01' }}</strong>
	</div>
	<div class="small">
		<span id="badge-status" class="text-success fw-bold me-3">● {{ $labelStatus }}</span>
		<span id="waktu-update" class="text-muted">
			{{ $waktuSensor ? 'Update terakhir: ' . \Carbon\Carbon::parse($waktuSensor)->format('d/m/Y H:i:s') : 'Menunggu data sensor...' }}
		</span>
	</div>
</div>

<!-- KARTU DATA SENSOR REALTIME (BACAAN TERAKHIR + SUB-TEKS RATA-RATA) -->
<div class="row g-3 mb-4">
	<div class="col-6 col-md-4 col-xl-2">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Status operasional</small>
				<h3 id="val-status" class="fw-bold text-success my-2">{{ $labelStatus }}</h3>
				<small id="sub-status" class="text-muted">
					Beban: {{ $bebanSensor ? ucfirst($bebanSensor) : 'Menunggu data' }}
				</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl-2">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Suhu mesin</small>
				<h3 id="val-suhu" class="fw-bold text-primary my-2">
					{{ !is_null($suhuTerakhir) ? number_format((float) $suhuTerakhir, 1, ',', '.') . ' °C' : '42,5 °C' }}
				</h3>
				<small id="sub-suhu" class="text-muted">
					{{ !is_null($suhuRata) ? 'Rata-rata: ' . number_format((float) $suhuRata, 1, ',', '.') . ' °C' : 'Termokopel Type-K' }}
				</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl-2">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Getaran</small>
				<h3 id="val-kecepatan" class="fw-bold text-primary my-2">
					{{ !is_null($getaranTerakhir) ? number_format((float) $getaranTerakhir, 2, ',', '.') . ' RMS' : '0,360 g' }}
				</h3>
				<small id="sub-kecepatan" class="text-muted">
					{{ !is_null($getaranRata) ? 'Rata-rata: ' . number_format((float) $getaranRata, 2, ',', '.') . ' RMS' : 'ADXL345' }}
				</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl-2">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Sinyal suara relatif</small>
				<h3 id="val-suara" class="fw-bold text-primary my-2">
					{{ !is_null($suaraTerakhir) ? number_format((float) $suaraTerakhir, 1, ',', '.') : '1.850 ADC' }}
				</h3>
				<small id="sub-suara" class="text-muted">
					{{ !is_null($suaraRata) ? 'Rata-rata: ' . number_format((float) $suaraRata, 1, ',', '.') : 'INMP441' }}
				</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl-2">
		<div class="card border-0 shadow-sm rounded-3 h-100 mb-0">
			<div class="card-body">
				<small class="text-muted d-block">Estimasi jam operasi</small>
				<h3 id="val-jam-operasi" class="fw-bold text-dark my-2">
					{{ number_format($jamOperasi, 1, ',', '.') }} jam
				</h3>
				<small id="sub-jam-operasi" class="text-muted">Total jam berbobot</small>
			</div>
		</div>
	</div>

	<div class="col-6 col-md-4 col-xl-2">
	@php
		$statusAi = $analisisAi['status'] ?? 'Normal';
		[$warnaAi, $borderAi, $badgeBgAi] = match ($statusAi) {
			'Kritis'  => ['text-danger', 'border border-danger-subtle', 'bg-danger-subtle text-danger'],
			'Waspada' => ['text-warning', 'border border-warning-subtle', 'bg-warning-subtle text-warning'],
			default   => ['text-success', 'border-0', 'bg-light text-secondary'],
		};
	@endphp
	<a href="{{ route('analisis-ai.index') }}" class="text-decoration-none d-block h-100">
		<div class="card shadow-sm rounded-3 h-100 mb-0 {{ $borderAi }}">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-center gap-1">
					<small class="text-muted fw-medium">Analisis AI</small>
					<span class="badge {{ $badgeBgAi }} rounded-pill px-2 py-1" style="font-size: 10px;">
						Detail &rarr;
					</span>
				</div>
				<h3 id="val-ai" class="fw-bold {{ $warnaAi }} my-2">{{ $statusAi }}</h3>
				<small id="sub-ai" class="text-muted d-block">
					{{ \Illuminate\Support\Str::limit($analisisAi['ringkasan'] ?? 'Tidak ada pola anomali', 42) }}
				</small>
			</div>
		</div>
	</a>
</div>
</div>


<!-- GRAFIK TREN SENSOR -->
<div class="card border-0 shadow-sm rounded-3">
	<div class="card-body">
		<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
			<div>
				<h5 id="judul-tren-sensor" class="fw-bold text-dark mb-0">Tren sensor • {{ $mesinAktifSensor->nama ?? 'Mesin Bubut 01' }} • 1 jam</h5>
				<small id="sub-tren-sensor" class="text-muted">Termokopel Type-K • ADXL345 • INMP441</small>
			</div>
			<div id="filter-rentang-tren" class="btn-group btn-group-sm" role="group">
				<button type="button" id="btn-rentang-1j" data-rentang="1h" class="btn btn-primary">1 jam</button>
				<button type="button" id="btn-rentang-24j" data-rentang="24h" class="btn btn-light">24 jam</button>
				<button type="button" id="btn-rentang-7h" data-rentang="7d" class="btn btn-light">7 hari</button>
				<button type="button" id="btn-rentang-30h" data-rentang="30d" class="btn btn-light">30 hari</button>
			</div>
		</div>

		<div class="row g-4">
			<div class="col-md-4">
				<div class="d-flex justify-content-between mb-2">
					<small class="text-muted fw-semibold">Suhu • Type-K (°C)</small>
					<small id="tren-val-suhu" class="text-primary fw-bold">
						{{ !is_null($suhuRata) ? 'Avg ' . number_format((float) $suhuRata, 1, ',', '.') : '42,5' }}
					</small>
				</div>
				<div style="height: 160px;">
					<canvas id="chartSuhu"></canvas>
				</div>
			</div>

			<div class="col-md-4">
				<div class="d-flex justify-content-between mb-2">
					<small class="text-muted fw-semibold">Getaran • ADXL345 (g)</small>
					<small id="tren-val-kecepatan" class="text-success fw-bold">
						{{ !is_null($getaranRata) ? 'Avg ' . number_format((float) $getaranRata, 2, ',', '.') : '0,360' }}
					</small>
				</div>
				<div style="height: 160px;">
					<canvas id="chartKecepatan"></canvas>
				</div>
			</div>

			<div class="col-md-4">
				<div class="d-flex justify-content-between mb-2">
					<small class="text-muted fw-semibold">Suara • INMP441 (ADC)</small>
					<small id="tren-val-suara" class="fw-bold" style="color: #7C3AED;">
						{{ !is_null($suaraRata) ? 'Avg ' . number_format((float) $suaraRata, 1, ',', '.') : '1.850' }}
					</small>
				</div>
				<div style="height: 160px;">
					<canvas id="chartSuara"></canvas>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection

@push('scripts')
<script>
	document.addEventListener("DOMContentLoaded", function() {
		const labels = ['08.00', '', '', '', '', '08.30', '', '', '', '', '09.00'];
		const commonOptions = {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false } },
			elements: { point: { radius: 0 }, line: { tension: 0.3, borderWidth: 2 } },
			scales: {
				x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 } } },
				y: { border: { display: false }, ticks: { display: false }, grid: { color: '#f1f5f9' } }
			}
		};

		const chartSuhu = new Chart(document.getElementById('chartSuhu'), {
			type: 'line',
			data: {
				labels: [...labels],
				datasets: [{ data: [34, 35.5, 35, 37, 36.2, 38.5, 37.8, 39.2, 41, 40.5, 42.5], borderColor: '#1D63ED' }]
			},
			options: commonOptions
		});

		const chartKecepatan = new Chart(document.getElementById('chartKecepatan'), {
			type: 'line',
			data: {
				labels: [...labels],
				datasets: [{ data: [0.12, 0.15, 0.18, 0.25, 0.30, 0.28, 0.35, 0.32, 0.40, 0.38, 0.36], borderColor: '#10B981' }]
			},
			options: commonOptions
		});

		const chartSuara = new Chart(document.getElementById('chartSuara'), {
			type: 'line',
			data: {
				labels: [...labels],
				datasets: [{ data: [1400, 1750, 1300, 2100, 1500, 1200, 1800, 1450, 1650, 1900, 1850], borderColor: '#7C3AED' }]
			},
			options: commonOptions
		});

		const mesinId = {{ ($mesin ?? $mesinUtama)?->id ?? 1 }};
		let lastDataId = null;

		const setText = (id, text) => {
			const el = document.getElementById(id);
			if (el) el.innerText = text;
		};

		function updateGrafik(chart, newLabel, newValue) {
			chart.data.labels.push(newLabel);
			chart.data.datasets[0].data.push(newValue);

			if (chart.data.labels.length > 11) {
				chart.data.labels.shift();
				chart.data.datasets[0].data.shift();
			}
			chart.update('none');
		}

		function fetchSensorTerbaru() {
			fetch(`/api/sensor/terkini/${mesinId}`, {
				headers: { 'Accept': 'application/json' }
			})
				.then(response => {
					if (!response.ok) throw new Error(`HTTP ${response.status}`);
					return response.json();
				})
				.then(res => {
					const d = res.data;
					const r = res.rekap || {};
					if (!d) return;

					const status = (d.status || 'off').toLowerCase();
					const statusLabel = status === 'active' ? 'Aktif' : (status === 'idle' ? 'Idle' : 'Off');
					const suhu = parseFloat(d.suhu ?? 0);
					const getaran = parseFloat(d.getaran_rms ?? 0);
					const suara = parseFloat(d.suara ?? 0);
					const totalJam = parseFloat(r.total_berbobot ?? res.mesin?.total_jam_berbobot ?? 0);
					const harianJam = parseFloat(r.harian_berbobot ?? 0);
					const mingguanJam = parseFloat(r.mingguan_berbobot ?? 0);

					setText('badge-status', `● ${statusLabel}`);
					setText('waktu-update', 'Live • Baru saja');
					setText('val-status', statusLabel);
					setText('sub-status', d.beban ? `Beban ${d.beban} (${d.bobot}x)` : 'Tidak ada pembebanan');
					setText('val-beban', d.beban ? `Beban: ${d.beban} (${d.bobot}x)` : 'Beban: -');

					setText('val-suhu', `${suhu.toFixed(1).replace('.', ',')} °C`);
					setText('val-kecepatan', `${getaran.toFixed(3).replace('.', ',')} g`);
					setText('val-suara', `${Math.round(suara).toLocaleString('id-ID')} ADC`);

					setText('sub-suhu', suhu > 75 ? 'Termokopel Type-K • Suhu tinggi' : 'Termokopel Type-K • Normal');
					setText('sub-kecepatan', getaran > 0.5 ? 'ADXL345 • Getaran tinggi' : 'ADXL345 • Stabil');
					setText('sub-suara', 'INMP441');

					setText('tren-val-suhu', suhu.toFixed(1).replace('.', ','));
					setText('tren-val-kecepatan', getaran.toFixed(3).replace('.', ','));
					setText('tren-val-suara', Math.round(suara).toLocaleString('id-ID'));

					setText('val-jam-operasi', `${totalJam.toFixed(2).replace('.', ',')} jam`);
					setText('sub-jam-operasi', `Hari ini: ${harianJam.toFixed(2)}j • Minggu: ${mingguanJam.toFixed(2)}j`);

					if (d.id !== lastDataId) {
						lastDataId = d.id;
						const jamMenit = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
						updateGrafik(chartSuhu, jamMenit, suhu);
						updateGrafik(chartKecepatan, jamMenit, getaran);
						updateGrafik(chartSuara, jamMenit, suara);
					}
				})
				.catch(err => console.error('Error fetch sensor:', err));
		}

		fetchSensorTerbaru();
		setInterval(fetchSensorTerbaru, 3000);
	});
</script>
@endpush