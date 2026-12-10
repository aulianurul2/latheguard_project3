<?php

namespace App\Services;

use App\Models\Mesin;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeminiAnalisisService
{
    public function analisisMesin(
        ?Mesin $mesin,
        mixed $sensorTerakhir,
        array $rataSensor,
        Collection $riwayatSensor,
        bool $forceRefresh = false
    ): array {
        $apiKey = config('services.gemini.api_key');
        $model  = config('services.gemini.model', 'gemini-2.5-flash');
        $ttl    = max(30, (int) config('services.gemini.cache_ttl', 180));

        $mesinId    = $mesin?->id ?? 0;
        $sensorKey  = data_get($sensorTerakhir, 'id')
            ?? data_get($sensorTerakhir, 'waktu')
            ?? 'none';
        $cacheKey   = "analisis_ai_mesin_{$mesinId}_{$sensorKey}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $ttl, function () use (
            $mesin,
            $sensorTerakhir,
            $rataSensor,
            $riwayatSensor,
            $apiKey,
            $model
        ) {
            $konteks = $this->susunKonteks($mesin, $sensorTerakhir, $rataSensor, $riwayatSensor);

            if (empty($apiKey)) {
                return $this->fallbackAturan($konteks, 'API key Gemini belum dikonfigurasi.');
            }

            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                        [
                            'systemInstruction' => [
                                'parts' => [
                                    [
                                        'text' => 'Anda adalah asisten analisis pemeliharaan mesin bengkel (khususnya mesin bubut dan peralatan bengkel). '
                                            . 'Analisis data sensor dan jadwal servis berikut dalam bahasa Indonesia yang ringkas, jelas, dan praktis untuk operator bengkel. '
                                            . 'Jika suara/getaran/suhu naik dan jadwal servis/oli mendekati atau lewat batas, soroti kemungkinan gesekan/keset akibat pelumasan/oli belum diganti.',
                                    ],
                                ],
                            ],
                            'contents' => [
                                [
                                    'parts' => [
                                        [
                                            'text' => json_encode($konteks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                                        ],
                                    ],
                                ],
                            ],
                            'generationConfig' => [
                                'temperature'      => 0.2,
                                'responseMimeType' => 'application/json',
                                'responseSchema'   => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'status' => [
                                            'type' => 'STRING',
                                            'enum' => ['Normal', 'Waspada', 'Kritis'],
                                        ],
                                        'ringkasan' => [
                                            'type' => 'STRING',
                                        ],
                                        'dugaan_penyebab' => [
                                            'type' => 'STRING',
                                        ],
                                        'saran_tindakan' => [
                                            'type' => 'STRING',
                                        ],
                                    ],
                                    'required' => ['status', 'ringkasan', 'dugaan_penyebab', 'saran_tindakan'],
                                ],
                            ],
                        ]
                    );

                if (! $response->successful()) {
                    return $this->fallbackAturan($konteks, 'Respons Gemini API tidak berhasil.');
                }

                $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');
                $decoded = is_string($rawText) ? json_decode($rawText, true) : null;

                if (! is_array($decoded) || empty($decoded['status']) || empty($decoded['ringkasan'])) {
                    return $this->fallbackAturan($konteks, 'Format respons Gemini tidak sesuai.');
                }

                return [
                    'status'          => $decoded['status'],
                    'ringkasan'       => $decoded['ringkasan'],
                    'dugaan_penyebab' => $decoded['dugaan_penyebab'] ?? '-',
                    'saran_tindakan'  => $decoded['saran_tindakan'] ?? '-',
                    'sumber'          => 'gemini',
                    'diperbarui_pada' => now()->format('d/m/Y H:i:s'),
                ];
            } catch (\Throwable $e) {
                return $this->fallbackAturan($konteks, 'Koneksi ke Gemini API gagal.');
            }
        });
    }

    private function susunKonteks(
        ?Mesin $mesin,
        mixed $sensorTerakhir,
        array $rataSensor,
        Collection $riwayatSensor
    ): array {
        $intervalHari = $mesin?->interval_servis_hari;
        $terakhirServis = ! empty($mesin?->terakhir_servis_at)
            ? Carbon::parse($mesin->terakhir_servis_at)
            : null;

        $hariSejakServis = $terakhirServis ? $terakhirServis->diffInDays(now(), false) : null;
        $servisTerlewat  = (! is_null($intervalHari) && ! is_null($hariSejakServis))
            ? ($hariSejakServis >= (int) $intervalHari)
            : null;

        $ringkasanRiwayat = $riwayatSensor->take(-5)->map(function ($row) {
            return [
                'waktu'       => data_get($row, 'waktu') ?? data_get($row, 'created_at'),
                'suhu'        => data_get($row, 'suhu'),
                'getaran_rms' => data_get($row, 'getaran_rms'),
                'suara'       => data_get($row, 'suara'),
                'status'      => data_get($row, 'status'),
                'beban'       => data_get($row, 'beban'),
            ];
        })->values()->all();

        return [
            'mesin' => [
                'nama'                 => $mesin?->nama ?? 'Mesin Utama',
                'tipe'                 => $mesin?->tipe,
                'mode_pemantauan'      => $mesin?->mode_pemantauan,
                'status_operasional'   => $mesin?->status_operasional,
                'total_jam_berbobot'   => $mesin?->total_jam_berbobot,
                'interval_servis_hari' => $intervalHari,
                'terakhir_servis_at'   => $terakhirServis?->toDateString(),
                'hari_sejak_servis'    => $hariSejakServis,
                'servis_jatuh_tempo'   => $servisTerlewat,
            ],
            'sensor_terakhir' => [
                'suhu'        => data_get($sensorTerakhir, 'suhu'),
                'getaran_rms' => data_get($sensorTerakhir, 'getaran_rms'),
                'suara'       => data_get($sensorTerakhir, 'suara'),
                'status'      => data_get($sensorTerakhir, 'status'),
                'beban'       => data_get($sensorTerakhir, 'beban'),
                'waktu'       => data_get($sensorTerakhir, 'waktu') ?? data_get($sensorTerakhir, 'created_at'),
            ],
            'rata_rata_sensor' => $rataSensor,
            'riwayat_terbaru'  => $ringkasanRiwayat,
        ];
    }

    private function fallbackAturan(array $konteks, string $catatan): array
    {
        $suhu    = (float) data_get($konteks, 'sensor_terakhir.suhu', 0);
        $getaran = (float) data_get($konteks, 'sensor_terakhir.getaran_rms', 0);
        $suara   = (float) data_get($konteks, 'sensor_terakhir.suara', 0);

        $rataSuara   = (float) data_get($konteks, 'rata_rata_sensor.suara', 0);
        $rataGetaran = (float) data_get($konteks, 'rata_rata_sensor.getaran', 0);
        $servisTempo = (bool) data_get($konteks, 'mesin.servis_jatuh_tempo', false);

        $suaraTinggi   = ($rataSuara > 0 && $suara > $rataSuara * 1.2) || $suara >= 95;
        $getaranTinggi = ($rataGetaran > 0 && $getaran > $rataGetaran * 1.25) || $getaran >= 0.8;
        $suhuTinggi    = $suhu >= 75;

        if ($suhuTinggi || ($suaraTinggi && $getaranTinggi)) {
            return [
                'status'          => 'Kritis',
                'ringkasan'       => 'Terdeteksi lonjakan parameter sensor yang perlu segera diperiksa.',
                'dugaan_penyebab' => $servisTempo
                    ? 'Potensi gesekan/keset berlebih akibat jadwal servis atau penggantian oli yang sudah jatuh tempo.'
                    : 'Peningkatan suhu, getaran, atau suara di atas kondisi normal.',
                'saran_tindakan'  => 'Hentikan beban berat sementara, periksa pelumasan/oli dan kondisi bearing/spindle, lalu lakukan servis.',
                'sumber'          => 'aturan_lokal',
                'catatan'         => $catatan,
                'diperbarui_pada' => now()->format('d/m/Y H:i:s'),
            ];
        }

        if ($suaraTinggi || $getaranTinggi || $servisTempo) {
            return [
                'status'          => 'Waspada',
                'ringkasan'       => $suaraTinggi
                    ? 'Sinyal suara meningkat dibanding pola normal/rata-rata.'
                    : 'Ada parameter atau jadwal servis yang perlu perhatian.',
                'dugaan_penyebab' => $suaraTinggi
                    ? 'Kemungkinan suara gesekan/keset karena pelumasan atau oli belum diganti.'
                    : 'Jadwal servis rutin mendekati atau melewati interval.',
                'saran_tindakan'  => 'Cek tingkat dan kondisi oli/pelumas mesin serta jadwalkan pengecekan rutin.',
                'sumber'          => 'aturan_lokal',
                'catatan'         => $catatan,
                'diperbarui_pada' => now()->format('d/m/Y H:i:s'),
            ];
        }

        return [
            'status'          => 'Normal',
            'ringkasan'       => 'Tidak ada pola anomali signifikan pada bacaan sensor terakhir.',
            'dugaan_penyebab' => 'Kondisi operasi dan pelumasan berada dalam batas wajar.',
            'saran_tindakan'  => 'Lanjutkan pemantauan rutin dan catat perawatan sesuai jadwal.',
            'sumber'          => 'aturan_lokal',
            'catatan'         => $catatan,
            'diperbarui_pada' => now()->format('d/m/Y H:i:s'),
        ];
    }
}