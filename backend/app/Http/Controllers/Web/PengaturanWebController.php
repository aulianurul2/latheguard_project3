<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PengaturanWebController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isPengelola = $this->adalahPengelolaUtama($user->role ?? null);

        $profilBengkel = $this->ambilProfilBengkel();
        $daftarPengguna = $isPengelola
            ? User::orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get()
            : collect();

        return view('pengaturan.index', compact(
            'user',
            'isPengelola',
            'profilBengkel',
            'daftarPengguna'
        ));
    }

    public function updateProfilBengkel(Request $request)
    {
        $this->pastikanAdmin($request);

        $validated = $request->validate([
            'nama_bengkel'     => ['required', 'string', 'max:120'],
            'deskripsi_sistem' => ['nullable', 'string', 'max:200'],
            'alamat_bengkel'   => ['nullable', 'string', 'max:255'],
            'kontak_bengkel'   => ['nullable', 'string', 'max:60'],
        ]);

        if (Schema::hasTable('settings')) {
            foreach ($validated as $key => $value) {
                DB::table('settings')->updateOrInsert(
                    ['key' => $key],
                    [
                        'value'      => $value ?? '',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

        return back()->with('success', 'Profil bengkel berhasil diperbarui.');
    }

    public function updateAkunSaya(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:120'],
            'email'                 => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password_saat_ini'     => ['nullable', 'required_with:password_baru', 'current_password'],
            'password_baru'         => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'password_saat_ini.current_password' => 'Password saat ini tidak sesuai.',
            'password_baru.min'                  => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed'            => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password_baru'])) {
            $user->password = Hash::make($validated['password_baru']);
        }

        $user->save();

        return back()->with('success', 'Profil login dan keamanan akun berhasil disimpan.');
    }

    public function simpanPengguna(Request $request)
    {
        $this->pastikanAdmin($request);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'role'     => ['required', Rule::in(['admin', 'teknisi'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'role'     => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Akun ' . $validated['role'] . ' baru berhasil ditambahkan.');
    }

    public function updateRolePengguna(Request $request, User $pengguna)
    {
        $this->pastikanAdmin($request);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'teknisi'])],
        ]);

        if ($pengguna->id === $request->user()->id && $validated['role'] !== 'admin') {
            return back()->with('error', 'Tidak bisa menurunkan role akun sendiri yang sedang aktif.');
        }

        $pengguna->update(['role' => $validated['role']]);

        return back()->with('success', 'Role pengguna ' . $pengguna->name . ' diubah menjadi ' . $validated['role'] . '.');
    }

    public function hapusPengguna(Request $request, User $pengguna)
    {
        $this->pastikanAdmin($request);

        if ($pengguna->id === $request->user()->id) {
            return back()->with('error', 'Akun yang sedang digunakan tidak bisa dihapus.');
        }

        $nama = $pengguna->name;
        $pengguna->delete();

        return back()->with('success', 'Akun ' . $nama . ' berhasil dihapus.');
    }

    private function adalahPengelolaUtama(?string $role): bool
    {
        return in_array(strtolower((string) $role), ['owner', 'admin'], true);
    }
    private function pastikanAdmin(Request $request): void
    {
        $role = strtolower((string) ($request->user()->role ?? ''));

        if (!in_array($role, ['owner', 'admin'], true)) {
            abort(403, 'Hanya owner atau admin yang dapat mengubah pengaturan ini.');
        }
    }

    
    private function ambilProfilBengkel(): array
    {
        $defaults = [
            'nama_bengkel'     => 'Bengkel SahaTek',
            'deskripsi_sistem' => 'Sistem Pemantauan & Penjadwalan Servis Mesin',
            'alamat_bengkel'   => '',
            'kontak_bengkel'   => '',
        ];

        if (!Schema::hasTable('settings')) {
            return $defaults;
        }

        $rows = DB::table('settings')
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key');

        foreach ($defaults as $key => $val) {
            if ($rows->has($key) && $rows->get($key) !== '') {
                $defaults[$key] = $rows->get($key);
            }
        }

        return $defaults;
    }
}