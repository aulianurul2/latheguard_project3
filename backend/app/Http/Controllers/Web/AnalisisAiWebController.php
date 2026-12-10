<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DataSensor;
use App\Models\Mesin;
use App\Services\GeminiAnalisisService;
use Illuminate\Http\Request;

class AnalisisAiWebController extends Controller
{
    public function index(Request $request, GeminiAnalisisService $gemini)
    {
        $mesinUtama = Mesin::where('mode_pemantauan', 'iot')->first()
            ?? Mesin::first();

        $riwayatSensor = $mesinUtama
            ? DataSensor::where('mesin_id', $mesinUtama->id)
                ->orderByDesc('waktu')
                ->orderByDesc('id')
                ->take(20)
                ->get()
                ->reverse()
                ->values()
            : collect();

        $sensorTerakhir = $riwayatSensor->last();

        $rataSensor = [
            'suhu'    => $riwayatSensor->isNotEmpty() ? round((float) $riwayatSensor->avg('suhu'), 1) : null,
            'getaran' => $riwayatSensor->isNotEmpty() ? round((float) $riwayatSensor->avg('getaran_rms'), 3) : null,
            'suara'   => $riwayatSensor->isNotEmpty() ? round((float) $riwayatSensor->avg('suara'), 1) : null,
        ];

        $forceRefresh = $request->boolean('refresh');

        $analisisAi = $gemini->analisisMesin(
            $mesinUtama,
            $sensorTerakhir,
            $rataSensor,
            $riwayatSensor,
            $forceRefresh
        );

        return view('analisis-ai.index', compact(
            'mesinUtama',
            'sensorTerakhir',
            'rataSensor',
            'riwayatSensor',
            'analisisAi'
        ));
    }
}