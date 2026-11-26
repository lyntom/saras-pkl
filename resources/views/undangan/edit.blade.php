@extends('layouts.app')

@section('title', 'Ubah Detail Undangan')

@php
    $kembali = $undangan->surat_masuk_id
        ? route('surat-masuk.show', $undangan->surat_masuk_id)
        : route('undangan.index');

    $breadcrumbs = $undangan->surat_masuk_id
        ? [
            ['label' => 'Surat Masuk', 'url' => route('surat-masuk.index')],
            ['label' => 'Detail', 'url' => $kembali],
            ['label' => 'Ubah Undangan'],
        ]
        : [
            ['label' => 'Undangan', 'url' => route('undangan.index')],
            ['label' => 'Ubah Undangan'],
        ];
@endphp

@section('breadcrumb')
    <x-breadcrumb :items="$breadcrumbs" />
@endsection

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Ubah Detail Undangan</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $undangan->nama_acara }}</p>
        </div>

        <form method="POST" action="{{ route('undangan.update', $undangan) }}"
              class="mx-auto max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
            @csrf
            @method('PUT')
            @include('undangan._form')

            <div class="flex gap-3 border-t border-gray-100 pt-5">
                <x-button variant="primary">Simpan Perubahan</x-button>
                <x-button :href="$kembali" variant="secondary">Batal</x-button>
            </div>
        </form>

        <form method="POST" action="{{ route('undangan.reminder-kehadiran', $undangan) }}" class="mt-4">
            @csrf
            <x-button variant="secondary">Kirim Reminder Kehadiran</x-button>
        </form>
    </div>
@endsection
