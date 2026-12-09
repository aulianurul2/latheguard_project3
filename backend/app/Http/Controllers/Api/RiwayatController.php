<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RiwayatMaintenance;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $query = RiwayatMaintenance::with(['komponen', 'mesin', 'user'])
            ->orderByDesc('tanggal_maintenance')
            ->orderByDesc('id');

        if ($request->filled('mesin_id')) {
            $query->where('mesin_id', $request->get('mesin_id'));
        }

        if ($request->filled('komponen_id')) {
            $query->where('komponen_id', $request->get('komponen_id'));
        }

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->get('jenis'));
        }

        $riwayats = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'status' => true,
            'data'   => $riwayats,
        ]);
    }

    public function store(Request $request)
    {
        return app(JadwalPerawatanController::class)->store($request);
    }

    public function show(string $id)
    {
        $riwayat = RiwayatMaintenance::with(['komponen', 'mesin', 'user'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $riwayat,
        ]);
    }

    public function update(Request $request, string $id)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Riwayat maintenance bersifat log dan tidak dapat diubah.',
        ], 405);
    }

    public function destroy(string $id)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Riwayat maintenance tidak diizinkan untuk dihapus.',
        ], 405);
    }
}