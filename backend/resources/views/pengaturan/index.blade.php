@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
@php
    $isPengelola = in_array(strtolower((string) ($user->role ?? '')), ['owner', 'admin'], true);
@endphp
<div class="container-fluid p-0">
    <div class="mb-4">
        <h3 class="fw-bold mb-1">Pengaturan</h3>
        <p class="text-muted mb-0">
            Kelola profil bengkel, kredensial login akunmu, serta akses pengguna <strong>admin</strong> dan <strong>teknisi</strong>.
        </p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Kolom Kiri: Profil Bengkel & Akun Saya --}}
        <div class="col-lg-6">
            {{-- 1. Profil Bengkel --}}
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Profil Bengkel</h5>
                    <p class="text-muted small mb-3">Identitas utama bengkel yang tampil pada sistem dan laporan.</p>

                    <form action="{{ route('pengaturan.bengkel.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Bengkel</label>
                            <input type="text"
                                   name="nama_bengkel"
                                   value="{{ old('nama_bengkel', $profilBengkel['nama_bengkel']) }}"
                                   class="form-control"
                                   {{ $isPengelola ? 'required' : 'disabled' }}>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Deskripsi Sistem</label>
                            <input type="text"
                                   name="deskripsi_sistem"
                                   value="{{ old('deskripsi_sistem', $profilBengkel['deskripsi_sistem']) }}"
                                   class="form-control"
                                   {{ $isPengelola ? '' : 'disabled' }}>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label fw-semibold">Alamat Bengkel</label>
                                <input type="text"
                                       name="alamat_bengkel"
                                       value="{{ old('alamat_bengkel', $profilBengkel['alamat_bengkel']) }}"
                                       class="form-control"
                                       placeholder="Jl. ..."
                                       {{ $isPengelola ? '' : 'disabled' }}>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Kontak / Telepon</label>
                                <input type="text"
                                       name="kontak_bengkel"
                                       value="{{ old('kontak_bengkel', $profilBengkel['kontak_bengkel']) }}"
                                       class="form-control"
                                       placeholder="08xx-xxxx-xxxx"
                                       {{ $isPengelola ? '' : 'disabled' }}>
                            </div>
                        </div>

                        @if($isPengelola)
                            <button type="submit"
                                    class="btn text-white fw-semibold px-4"
                                    style="background-color: #30b9d4; border-color: #30b9d4;">
                                Simpan Profil Bengkel
                            </button>
                        @else
                            <small class="text-muted">Hanya role <strong>admin</strong> yang dapat mengubah profil bengkel.</small>
                        @endif
                    </form>
                </div>
            </div>

            {{-- 2. Akun Saya (Nama, Email, Password) --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h5 class="fw-bold mb-0">Akun Saya</h5>
                        <span class="badge bg-info-subtle text-dark text-uppercase">{{ $user->role ?? 'user' }}</span>
                    </div>
                    <p class="text-muted small mb-3">Perbarui nama tampilan, email login, atau password akun aktif.</p>

                    <form action="{{ route('pengaturan.akun.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text"
                                   name="name"
                                   value="{{ old('name', $user->name) }}"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Login</label>
                            <input type="email"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
                                   class="form-control"
                                   required>
                        </div>

                        <hr class="my-3">
                        <div class="small fw-semibold text-muted mb-2">Ganti Password (kosongkan jika tidak ingin mengubah)</div>

                        <div class="mb-3">
                            <label class="form-label">Password Saat Ini</label>
                            <input type="password" name="password_saat_ini" class="form-control">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="password_baru" class="form-control" placeholder="Minimal 8 karakter">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" name="password_baru_confirmation" class="form-control">
                            </div>
                        </div>

                        <button type="submit"
                                class="btn text-white fw-semibold px-4"
                                style="background-color: #30b9d4; border-color: #30b9d4;">
                            Simpan Akun Saya
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Manajemen Pengguna (Admin & Teknisi) --}}
        <div class="col-lg-6">
            @if($isPengelola)
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-1">Tambah Pengguna Baru</h5>
                        <p class="text-muted small mb-3">Daftarkan email dengan hak akses <strong>admin</strong> atau <strong>teknisi</strong>.</p>

                        <form action="{{ route('pengaturan.pengguna.store') }}" method="POST">
                            @csrf

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Nama</label>
                                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Role Akses</label>
                                    <select name="role" class="form-select" required>
                                        <option value="teknisi" {{ old('role') === 'teknisi' ? 'selected' : '' }}>Teknisi</option>
                                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Email</label>
                                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@bengkel.id" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Password Awal</label>
                                    <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required>
                                </div>
                            </div>

                            <button type="submit"
                                    class="btn text-white fw-semibold px-4"
                                    style="background-color: #30b9d4; border-color: #30b9d4;">
                                + Tambah Pengguna
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Daftar Pengguna Terdaftar</h5>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Pengguna</th>
                                        <th>Role</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($daftarPengguna as $akun)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $akun->name }}</div>
                                                <small class="text-muted">{{ $akun->email }}</small>
                                            </td>
                                            <td>
                                                <form action="{{ route('pengaturan.pengguna.role', $akun->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="role"
                                                            onchange="this.form.submit()"
                                                            class="form-select form-select-sm w-auto">
                                                        <option value="teknisi" {{ $akun->role === 'teknisi' ? 'selected' : '' }}>teknisi</option>
                                                        <option value="admin" {{ $akun->role === 'admin' ? 'selected' : '' }}>admin</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="text-end">
                                                @if($akun->id !== $user->id)
                                                    <form action="{{ route('pengaturan.pengguna.destroy', $akun->id) }}"
                                                          method="POST"
                                                          class="d-inline"
                                                          onsubmit="return confirm('Hapus akun {{ $akun->name }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                @else
                                                    <span class="badge bg-light text-muted border">Akun Aktif</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">Belum ada pengguna lain.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-2">Akses Manajemen Pengguna</h5>
                        <p class="text-muted mb-0">
                            Sebagai <strong>teknisi</strong>, kamu dapat mengelola profil dan password akunmu sendiri di panel kiri. Penambahan email dan pengaturan role <strong>admin / teknisi</strong> dikelola oleh <strong>admin</strong>.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection