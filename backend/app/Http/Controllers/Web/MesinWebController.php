<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Mesin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MesinWebController extends Controller
{
    public function index()
    {
        $mesins = Mesin::orderByDesc('id')->get();

        $ringkasan = [
            'total'           => $mesins->count(),
            'sensor_otomatis' => $mesins->filter->isSensorOtomatis()->count(),
            'jadwal_rutin'    => $mesins->reject->isSensorOtomatis()->count(),
            'aktif'           => $mesins->where('status_operasional', 'aktif')->count(),
            'total_jam'       => $mesins->filter->isSensorOtomatis()->sum('total_jam_berbobot'),
        ];

        return view('mesins.index', compact('mesins', 'ringkasan'));
    }

    public function store(Request $request)
    {
        $validated = $this->validasiData($request);

        DB::transaction(function () use ($validated) {
            $isOtomatis = ($validated['mode_pemantauan'] ?? 'berkala') === 'iot';

            if ($isOtomatis) {
                $this->pindahkanSensorDariMesinLain();
            }

            $data = $this->normalisasiData($validated);
            Mesin::create($data);
        });

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Data mesin berhasil disimpan.');
    }

    public function update(Request $request, Mesin $mesin)
    {
        $validated = $this->validasiData($request);

        DB::transaction(function () use ($validated, $mesin) {
            $isOtomatis = ($validated['mode_pemantauan'] ?? 'berkala') === 'iot';

            if ($isOtomatis) {
                $this->pindahkanSensorDariMesinLain($mesin->id);
            }

            $data = $this->normalisasiData($validated, $mesin);
            $mesin->update($data);
        });

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Perubahan data mesin berhasil disimpan.');
    }

    public function destroy(Mesin $mesin)
    {
        $mesin->delete();

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Data mesin berhasil dihapus.');
    }

    private function pindahkanSensorDariMesinLain(?int $kecualiId = null): void
    {
        $mesinLamaList = Mesin::where('mode_pemantauan', 'iot')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->get();

        foreach ($mesinLamaList as $lama) {
            $lama->update([
                'mode_pemantauan'      => 'berkala',
                'interval_servis_hari' => $lama->interval_servis_hari ?? 60,
                'terakhir_servis_at'   => $lama->terakhir_servis_at ?? ($lama->tanggal_pasang ?? now()->toDateString()),
            ]);
        }
    }

    private function validasiData(Request $request): array
    {
        return $request->validate([
            'nama'                 => ['required', 'string', 'max:255'],
            'tipe'                 => ['nullable', 'string', 'max:255'],
            'mode_pemantauan'      => ['required', 'in:iot,berkala'],
            'interval_servis_hari' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'terakhir_servis_at'   => ['nullable', 'date'],
            'lokasi'               => ['nullable', 'string', 'max:255'],
            'tanggal_pasang'       => ['nullable', 'date'],
            'total_jam_berbobot'   => ['nullable', 'numeric', 'min:0'],
            'status_operasional'   => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function normalisasiData(array $validated, ?Mesin $mesinExisting = null): array
    {
        $isOtomatis = ($validated['mode_pemantauan'] ?? 'berkala') === 'iot';

        if ($isOtomatis) {
            return [
                'nama'                 => $validated['nama'],
                'tipe'                 => $validated['tipe'] ?? null,
                'mode_pemantauan'      => 'iot',
                'interval_servis_hari' => null,
                'terakhir_servis_at'   => null,
                'lokasi'               => $validated['lokasi'] ?? null,
                'tanggal_pasang'       => $validated['tanggal_pasang'] ?? null,
                'total_jam_berbobot'   => $validated['total_jam_berbobot'] ?? ($mesinExisting->total_jam_berbobot ?? 0),
                'status_operasional'   => $validated['status_operasional'] ?? 'aktif',
            ];
        }

        return [
            'nama'                 => $validated['nama'],
            'tipe'                 => $validated['tipe'] ?? null,
            'mode_pemantauan'      => 'berkala',
            'interval_servis_hari' => $validated['interval_servis_hari'] ?? ($mesinExisting->interval_servis_hari ?? 60),
            'terakhir_servis_at'   => $validated['terakhir_servis_at'] ?? ($mesinExisting->terakhir_servis_at ?? ($validated['tanggal_pasang'] ?? now()->toDateString())),
            'lokasi'               => $validated['lokasi'] ?? null,
            'tanggal_pasang'       => $validated['tanggal_pasang'] ?? null,
            'total_jam_berbobot'   => $mesinExisting->total_jam_berbobot ?? 0,
            'status_operasional'   => $validated['status_operasional'] ?? 'aktif',
        ];
    }
}