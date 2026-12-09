<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DataSensor;
use App\Models\Kategori;
use App\Models\Komponen;
use App\Models\Mesin;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $komponens = Komponen::with(['mesin', 'kategori'])->get();

        $komponenDenganStatus = $komponens->map(function ($k) {
            $interval = (float) ($k->interval_jam ?? 0);
            $terpakai = (float) ($k->jam_terpakai ?? 0);
            $persen   = $interval > 0 ? ($terpakai / $interval) * 100 : 0;

            if ($persen >= 100) {
                $statusJadwal = 'terlambat';
            } elseif ($persen >= 80) {
                $statusJadwal = 'mendekati';
            } else {
                $statusJadwal = 'normal';
            }

            $k->status_jadwal = $statusJadwal;
            return $k;
        });

        $totalKomponen = $komponenDenganStatus->count();
        $normal        = $komponenDenganStatus->where('status_jadwal', 'normal')->count();
        $mendekati     = $komponenDenganStatus->where('status_jadwal', 'mendekati')->count();
        $terlambat     = $komponenDenganStatus->where('status_jadwal', 'terlambat')->count();

        $komponenRusak = 0;
        if (Schema::hasColumn('komponens', 'status')) {
            $komponenRusak = $komponens->whereIn('status', ['rusak', 'perlu_perbaikan', 'kritis'])->count();
        } elseif (Schema::hasColumn('komponens', 'kondisi')) {
            $komponenRusak = $komponens->whereIn('kondisi', ['rusak', 'perlu_perbaikan', 'kritis'])->count();
        }

        $jumlahKategori = Kategori::count();
        $totalMesin     = Mesin::count();
        $mesinAktif     = $totalMesin;

        $mesinUtama     = Mesin::orderBy('id')->first();
        $sensorTerakhir = $mesinUtama
            ? DataSensor::where('mesin_id', $mesinUtama->id)->orderByDesc('waktu')->orderByDesc('id')->first()
            : null;

        $persenNormal    = $totalKomponen > 0 ? round(($normal / $totalKomponen) * 100) : 0;
        $persenMendekati = $totalKomponen > 0 ? round(($mendekati / $totalKomponen) * 100) : 0;
        $persenTerlambat = $totalKomponen > 0 ? round(($terlambat / $totalKomponen) * 100) : 0;

        return view('dashboard', compact(
            'totalKomponen',
            'normal',
            'mendekati',
            'terlambat',
            'komponenRusak',
            'jumlahKategori',
            'totalMesin',
            'mesinAktif',
            'mesinUtama',
            'sensorTerakhir',
            'persenNormal',
            'persenMendekati',
            'persenTerlambat'
        ));
    }
}