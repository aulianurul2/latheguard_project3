<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Mesin;
use Illuminate\Http\Request;

class MesinWebController extends Controller
{
    public function index()
    {
        $mesins = Mesin::orderByDesc('id')->get();

        $ringkasan = [
            'total'     => $mesins->count(),
            'aktif'     => $mesins->where('status_operasional', 'aktif')->count(),
            'nonaktif'  => $mesins->where('status_operasional', '!=', 'aktif')->count(),
            'total_jam' => $mesins->sum('total_jam_berbobot'),
        ];

        return view('mesins.index', compact('mesins', 'ringkasan'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:255'],
            'tipe'               => ['nullable', 'string', 'max:255'],
            'lokasi'             => ['nullable', 'string', 'max:255'],
            'tanggal_pasang'     => ['nullable', 'date'],
            'total_jam_berbobot' => ['nullable', 'numeric', 'min:0'],
            'status_operasional' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['total_jam_berbobot'] = $validated['total_jam_berbobot'] ?? 0;
        $validated['status_operasional'] = $validated['status_operasional'] ?? 'aktif';

        Mesin::create($validated);

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Data mesin berhasil ditambahkan.');
    }

    public function update(Request $request, Mesin $mesin)
    {
        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:255'],
            'tipe'               => ['nullable', 'string', 'max:255'],
            'lokasi'             => ['nullable', 'string', 'max:255'],
            'tanggal_pasang'     => ['nullable', 'date'],
            'total_jam_berbobot' => ['nullable', 'numeric', 'min:0'],
            'status_operasional' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['total_jam_berbobot'] = $validated['total_jam_berbobot'] ?? 0;
        $validated['status_operasional'] = $validated['status_operasional'] ?? 'aktif';

        $mesin->update($validated);

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Data mesin berhasil diperbarui.');
    }

    public function destroy(Mesin $mesin)
    {
        $mesin->delete();

        return redirect()
            ->route('mesins.index')
            ->with('success', 'Data mesin berhasil dihapus.');
    }
}