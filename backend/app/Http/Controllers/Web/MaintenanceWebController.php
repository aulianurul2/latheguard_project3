<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DataSensor;
use App\Models\Komponen;
use App\Models\Mesin;
use App\Models\RiwayatMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MaintenanceWebController extends Controller
{
    public function jadwal(Request $request)
    {
        $filterStatus = $request->get('status', 'perlu_perhatian'); // perlu_perhatian | semua | terlambat | mendekati

        $komponens = Komponen::with(['mesin', 'kategori'])
            ->get()
            ->map(function ($k) {
                $interval = (float) ($k->interval_jam ?? 0);
                $terpakai = (float) ($k->jam_terpakai ?? 0);
                $persen   = $interval > 0 ? round(($terpakai / $interval) * 100, 1) : 0;
                $sisaJam  = round(max(0, $interval - $terpakai), 1);

                if ($persen >= 100) {
                    $statusJadwal = 'terlambat';
                } elseif ($persen >= 80) {
                    $statusJadwal = 'mendekati';
                } else {
                    $statusJadwal = 'normal';
                }

                $k->persen_jadwal   = $persen;
                $k->sisa_jam_jadwal = $sisaJam;
                $k->status_jadwal   = $statusJadwal;

                return $k;
            });

        $ringkasan = [
            'total'     => $komponens->count(),
            'normal'    => $komponens->where('status_jadwal', 'normal')->count(),
            'mendekati' => $komponens->where('status_jadwal', 'mendekati')->count(),
            'terlambat' => $komponens->where('status_jadwal', 'terlambat')->count(),
        ];

        $daftarTampil = match ($filterStatus) {
            'terlambat' => $komponens->where('status_jadwal', 'terlambat'),
            'mendekati' => $komponens->where('status_jadwal', 'mendekati'),
            'semua'     => $komponens,
            default     => $komponens->filter(fn ($k) => $k->persen_jadwal >= 80),
        };

        return view('maintenance.jadwal', [
            'komponens'     => $daftarTampil->sortByDesc('persen_jadwal')->values(),
            'semuaKomponen' => $komponens->sortByDesc('persen_jadwal')->values(),
            'ringkasan'     => $ringkasan,
            'filterStatus'  => $filterStatus,
        ]);
    }

    public function store(Request $request)
    {
        $mapJenis = [
            'servis'              => 'Servis Preventif',
            'perawatan'           => 'Perawatan Rutin',
            'kerusakan'           => 'Perbaikan Kerusakan',
            'Servis Preventif'    => 'Servis Preventif',
            'Perawatan Rutin'     => 'Perawatan Rutin',
            'Perbaikan Kerusakan' => 'Perbaikan Kerusakan',
        ];

        $rawJenis = $request->input('jenis');
        if (isset($mapJenis[$rawJenis])) {
            $request->merge(['jenis' => $mapJenis[$rawJenis]]);
        }

        $tanggalInput = $request->input('tanggal_maintenance') ?? $request->input('tanggal_servis');
        if ($tanggalInput) {
            $request->merge(['tanggal_maintenance' => $tanggalInput]);
        }

        $validated = $request->validate([
            'mesin_id'            => 'nullable|exists:mesins,id',
            'komponen_id'         => 'nullable|exists:komponens,id',
            'jenis'               => 'required|in:Servis Preventif,Perawatan Rutin,Perbaikan Kerusakan',
            'catatan'             => 'nullable|string|max:1000',
            'reset_jam_komponen'  => 'nullable',
            'tanggal_maintenance' => 'required|date',
        ]);

        if (empty($validated['mesin_id']) && empty($validated['komponen_id'])) {
            return back()
                ->withInput()
                ->withErrors(['komponen_id' => 'Pilih komponen atau mesin terlebih dahulu.']);
        }

        $resetJam = $request->has('reset_jam_komponen')
            ? $request->boolean('reset_jam_komponen')
            : true;

        DB::transaction(function () use ($validated, $resetJam) {
            $jamSaatIni = 0;
            $mesinId    = !empty($validated['mesin_id']) ? (int) $validated['mesin_id'] : null;

            if (!empty($validated['komponen_id'])) {
                $komponen   = Komponen::lockForUpdate()->findOrFail($validated['komponen_id']);
                $jamSaatIni = (float) ($komponen->jam_terpakai ?? 0);
                $mesinId    = (int) ($komponen->mesin_id ?? $mesinId);

                if ($resetJam) {
                    $komponen->update(['jam_terpakai' => 0]);

                    DB::table('log_anomali_notifikasis')
                        ->where('komponen_id', $komponen->id)
                        ->where('tipe', 'Peringatan Servis')
                        ->update(['is_read' => true]);
                }
            }

            DB::table('riwayat_maintenances')->insert([
                'mesin_id'            => $mesinId,
                'komponen_id'         => $validated['komponen_id'] ?? null,
                'user_id'             => Auth::id(),
                'jenis'               => $validated['jenis'],
                'jam_saat_servis'     => $jamSaatIni,
                'catatan'             => $validated['catatan'] ?? null,
                'reset_jam_komponen'  => $resetJam,
                'tanggal_maintenance' => $validated['tanggal_maintenance'],
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        });

        return back()->with('success', 'Riwayat maintenance berhasil dicatat dan jam komponen diperbarui.');
    }

    public function riwayat()
    {
        $riwayats = RiwayatMaintenance::with(['komponen', 'mesin', 'user'])
            ->orderByDesc('tanggal_maintenance')
            ->orderByDesc('id')
            ->paginate(15);

        return view('maintenance.riwayat', compact('riwayats'));
    }

    public function dataSensor(Request $request)
    {
        $mesins        = Mesin::orderBy('nama')->get();
        $mesinId       = $request->get('mesin_id');
        $dariTanggal   = $request->get('dari');
        $sampaiTanggal = $request->get('sampai');

        $query = DataSensor::with('mesin')->orderByDesc('waktu')->orderByDesc('id');

        if ($mesinId) {
            $query->where('mesin_id', $mesinId);
        }

        if ($dariTanggal) {
            $query->whereDate('waktu', '>=', $dariTanggal);
        }

        if ($sampaiTanggal) {
            $query->whereDate('waktu', '<=', $sampaiTanggal);
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('data-sensor', [
            'mesins'        => $mesins,
            'logs'          => $logs,
            'mesinId'       => $mesinId,
            'dariTanggal'   => $dariTanggal,
            'sampaiTanggal' => $sampaiTanggal,
        ]);
    }
}