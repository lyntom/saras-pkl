@extends('layouts.app')

@section('title', 'Edit Akun Pegawai')

@section('content')
    <div class="mb-6">
        <a href="{{ route('pengguna.index') }}" class="text-sm text-brand-700 hover:text-brand-800 hover:underline">&larr; Kembali ke daftar</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-900">Edit Akun Pegawai</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $pengguna->email }}</p>
    </div>

    <form method="POST" action="{{ route('pengguna.update', $pengguna) }}"
          class="max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
        @csrf
        @method('PUT')
        @include('pengguna._form')

        <div class="flex gap-3 border-t border-gray-100 pt-5">
            <x-button type="submit" variant="primary">Perbarui</x-button>
            <x-button href="{{ route('pengguna.index') }}" variant="secondary">Batal</x-button>
        </div>
    </form>

    <div class="max-w-2xl">
        @include('pengguna._reset-password_form')
    </div>
@endsection
