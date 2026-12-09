<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Komponen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JadwalPerawatanController extends Controller
{
    public function index(Request $request)
    {
        $filterStatus = $request->get('status', 'perlu_perhatian'); // perlu_perhatian | semua | terlambat | mendekati

        $komponens = Komponen::with(['mesin', 'kategori'])->get()->map(function ($k) {
            $interval = (float) ($k->interval_jam ?? 0);
            $terpakai = (float) ($k->jam_terpakai ?? 0);
            $persen   = $interval > 0 ? round(($terpakai / $interval) * 100, 1) : 0;
            $sisaJam  = round(max(0, $interval - $terpakai), 1);

            $statusJadwal = $persen >= 100
                ? 'terlambat'
                : ($persen >= 80 ? 'mendekati' : 'normal');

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

        $daftar = match ($filterStatus) {
            'terlambat' => $komponens->where('status_jadwal', 'terlambat'),
            'mendekati' => $komponens->where('status_jadwal', 'mendekati'),
            'semua'     => $komponens,
            default     => $komponens->filter(fn ($k) => $k->persen_jadwal >= 80),
        };

        return response()->json([
            'status'    => true,
            'ringkasan' => $ringkasan,
            'data'      => $daftar->sortByDesc('persen_jadwal')->values(),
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

        $tanggal = $request->input('tanggal_maintenance') ?? $request->input('tanggal_servis') ?? now();
        $request->merge(['tanggal_maintenance' => $tanggal]);

        $validated = $request->validate([
            'mesin_id'            => 'nullable|exists:mesins,id',
            'komponen_id'         => 'nullable|exists:komponens,id',
            'jenis'               => 'required|in:Servis Preventif,Perawatan Rutin,Perbaikan Kerusakan',
            'catatan'             => 'nullable|string|max:1000',
            'reset_jam_komponen'  => 'nullable|boolean',
            'tanggal_maintenance' => 'required|date',
        ]);

        if (empty($validated['mesin_id']) && empty($validated['komponen_id'])) {
            return response()->json([
                'status'  => false,
                'message' => 'Pilih komponen atau mesin terlebih dahulu.',
            ], 422);
        }

        $resetJam  = $validated['reset_jam_komponen'] ?? true;
        $riwayatId = null;

        DB::transaction(function () use ($validated, $resetJam, $request, &$riwayatId) {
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

            $riwayatId = DB::table('riwayat_maintenances')->insertGetId([
                'mesin_id'            => $mesinId,
                'komponen_id'         => $validated['komponen_id'] ?? null,
                'user_id'             => $request->user()?->id,
                'jenis'               => $validated['jenis'],
                'jam_saat_servis'     => $jamSaatIni,
                'catatan'             => $validated['catatan'] ?? null,
                'reset_jam_komponen'  => $resetJam,
                'tanggal_maintenance' => $validated['tanggal_maintenance'],
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Maintenance berhasil dicatat dan jam komponen diperbarui.',
            'id'      => $riwayatId,
        ], 201);
    }

    public function show(string $id)
    {
        $komponen = Komponen::with(['mesin', 'kategori'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $komponen,
        ]);
    }

    public function update(Request $request, string $id)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Gunakan endpoint POST /api/maintenance untuk mencatat servis dan reset jam.',
        ], 405);
    }

    public function destroy(string $id)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Operasi hapus tidak diizinkan.',
        ], 405);
    }
}