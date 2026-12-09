<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DataSensor;
use App\Models\Komponen;
use App\Models\Mesin;
use App\Models\RiwayatMaintenance;
use Illuminate\Http\Request;

class LaporanWebController extends Controller
{
    public function index(Request $request)
    {
        $dari    = $request->get('dari', now()->startOfMonth()->toDateString());
        $sampai  = $request->get('sampai', now()->toDateString());
        $mesinId = $request->get('mesin_id');
        $jenis   = $request->get('jenis'); // Servis Preventif | Perawatan Rutin | Perbaikan Kerusakan

        $mesins = Mesin::orderBy('nama')->get();

        // 1. Query Riwayat Maintenance
        $riwayatQuery = RiwayatMaintenance::with(['komponen', 'mesin', 'user'])
            ->whereDate('tanggal_maintenance', '>=', $dari)
            ->whereDate('tanggal_maintenance', '<=', $sampai);

        if ($mesinId) {
            $riwayatQuery->where('mesin_id', $mesinId);
        }

        if ($jenis) {
            $riwayatQuery->where('jenis', $jenis);
        }

        $riwayats = (clone $riwayatQuery)
            ->orderByDesc('tanggal_maintenance')
            ->orderByDesc('id')
            ->get();

        $ringkasanMaintenance = [
            'total'     => $riwayats->count(),
            'preventif' => $riwayats->where('jenis', 'Servis Preventif')->count(),
            'rutin'     => $riwayats->where('jenis', 'Perawatan Rutin')->count(),
            'kerusakan' => $riwayats->where('jenis', 'Perbaikan Kerusakan')->count(),
        ];

        // 2. Rekap Komponen & Jam Terpakai
        $komponenQuery = Komponen::with(['mesin', 'kategori']);
        if ($mesinId) {
            $komponenQuery->where('mesin_id', $mesinId);
        }

        $komponens = $komponenQuery->get()->map(function ($k) {
            $interval = (float) ($k->interval_jam ?? 0);
            $terpakai = (float) ($k->jam_terpakai ?? 0);
            $persen   = $interval > 0 ? round(($terpakai / $interval) * 100, 1) : 0;

            if ($persen >= 100) {
                $status = 'Terlambat';
            } elseif ($persen >= 80) {
                $status = 'Mendekati';
            } else {
                $status = 'Normal';
            }

            $k->persen_pakai = $persen;
            $k->status_jadwal = $status;
            return $k;
        });

        // 3. Statistik Sensor pada Rentang Tanggal
        $sensorQuery = DataSensor::query()
            ->whereDate('waktu', '>=', $dari)
            ->whereDate('waktu', '<=', $sampai);

        if ($mesinId) {
            $sensorQuery->where('mesin_id', $mesinId);
        }

        $statistikSensor = [
            'jumlah_log'   => (clone $sensorQuery)->count(),
            'suhu_rata'    => round((float) ((clone $sensorQuery)->avg('suhu') ?? 0), 1),
            'suhu_maks'    => round((float) ((clone $sensorQuery)->max('suhu') ?? 0), 1),
            'getaran_rata' => round((float) ((clone $sensorQuery)->avg('getaran_rms') ?? 0), 3),
            'getaran_maks' => round((float) ((clone $sensorQuery)->max('getaran_rms') ?? 0), 3),
            'suara_rata'   => round((float) ((clone $sensorQuery)->avg('suara') ?? 0)),
        ];

        // Export CSV jika diminta
        if ($request->get('export') === 'csv') {
            return $this->exportCsv($riwayats, $dari, $sampai);
        }

        return view('laporan.index', compact(
            'dari',
            'sampai',
            'mesinId',
            'jenis',
            'mesins',
            'riwayats',
            'ringkasanMaintenance',
            'komponens',
            'statistikSensor'
        ));
    }

    private function exportCsv($riwayats, string $dari, string $sampai)
    {
        $filename = "laporan-maintenance-{$dari}-sd-{$sampai}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($riwayats) {
            $file = fopen('php://output', 'w');
            // BOM UTF-8 agar rapi dibuka di Excel
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'Tanggal',
                'Mesin',
                'Komponen',
                'Jenis Maintenance',
                'Jam Saat Servis',
                'Catatan',
                'Petugas',
            ]);

            foreach ($riwayats as $item) {
                fputcsv($file, [
                    \Carbon\Carbon::parse($item->tanggal_maintenance)->format('Y-m-d H:i'),
                    $item->mesin->nama ?? '-',
                    $item->komponen->nama ?? 'Umum / Mesin',
                    $item->jenis,
                    $item->jam_saat_servis,
                    $item->catatan ?? '-',
                    $item->user->name ?? '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}