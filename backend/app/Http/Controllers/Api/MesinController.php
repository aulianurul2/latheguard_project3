<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mesin;
use Illuminate\Http\Request;

class MesinController extends Controller
{
    public function index()
    {
        $mesins = Mesin::with('sensorTerkini')->get();

        return response()->json([
            'status' => 'success',
            'data' => $mesins,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tipe' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
            'tanggal_pasang' => 'nullable|date',
            'total_jam_berbobot' => 'nullable|numeric',
            'status_operasional' => 'nullable|string|max:50',
        ]);

        $mesin = Mesin::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Mesin berhasil ditambahkan',
            'data' => $mesin,
        ], 201);
    }

    public function show(string $id)
    {
        $mesin = Mesin::with('sensorTerkini')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $mesin,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $mesin = Mesin::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'sometimes|string|max:255',
            'tipe' => 'sometimes|string|max:255',
            'lokasi' => 'nullable|string|max:255',
            'tanggal_pasang' => 'nullable|date',
            'total_jam_berbobot' => 'nullable|numeric',
            'status_operasional' => 'nullable|string|max:50',
        ]);

        $mesin->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Mesin berhasil diperbarui',
            'data' => $mesin,
        ]);
    }

    public function destroy(string $id)
    {
        $mesin = Mesin::findOrFail($id);
        $mesin->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Mesin berhasil dihapus',
        ]);
    }
}