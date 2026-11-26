@extends('layouts.app')

@section('title', 'Tambah Akun Pegawai')

@section('content')
    <div class="mb-6">
        <a href="{{ route('pengguna.index') }}" class="text-sm text-brand-700 hover:text-brand-800 hover:underline">&larr; Kembali ke daftar</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-900">Tambah Akun Pegawai</h1>
    </div>

    <form method="POST" action="{{ route('pengguna.store') }}"
          class="max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
        @csrf
        @include('pengguna._form')

        {{-- Password awal hanya diisi saat pembuatan akun. Penggantian setelahnya
             lewat form "Atur Ulang Kata Sandi" di halaman edit pengguna. --}}
        <div class="grid gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">
            <div>
                <x-password-input name="password" label="Kata Sandi Awal" required autocomplete="new-password" />
            </div>
            <div>
                <x-password-input name="password_confirmation" label="Ulangi Kata Sandi" required autocomplete="new-password" />
            </div>
        </div>

        <div class="flex gap-3 pt-2">
            <x-button type="submit" variant="primary">Simpan</x-button>
            <x-button href="{{ route('pengguna.index') }}" variant="secondary">Batal</x-button>
        </div>
    </form>
@endsection
