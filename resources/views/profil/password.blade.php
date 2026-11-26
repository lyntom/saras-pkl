@extends('layouts.'.$pengguna->viewPrefix())

@section('title', 'SARAS - Ganti Kata Sandi')

@section('content')
    <div class="mx-auto max-w-xl space-y-4 px-4 py-8">
        @if ($pengguna->wajib_ganti_sandi)
            <p class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                Anda wajib mengganti kata sandi sebelum menggunakan SARAS. Masukkan kata sandi yang diberikan Admin, lalu pilih kata sandi baru Anda.
            </p>
        @endif
        <x-form-errors />
        @include('profil._password_form')
    </div>
@endsection
