@extends('layouts.app')

@section('title', 'Catat Surat Masuk')

@section('breadcrumb')
    <x-breadcrumb :items="[
        ['label' => 'Surat Masuk', 'url' => route('surat-masuk.index')],
        ['label' => 'Catat Surat Masuk'],
    ]" />
@endsection

@section('content')
    <div class="mb-6 max-w-2xl">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Catat Surat Masuk</h1>
        <p class="mt-1 text-sm text-gray-500">Rekam surat masuk baru beserta berkas pindaiannya.</p>
    </div>

    <form method="POST" action="{{ route('surat-masuk.store') }}" enctype="multipart/form-data"
          class="max-w-2xl space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
        @csrf
        @include('surat-masuk._form')

        <div class="flex gap-3 border-t border-gray-100 pt-5">
            <x-button variant="primary">Simpan</x-button>
            <x-button href="{{ route('surat-masuk.index') }}" variant="secondary">Batal</x-button>
        </div>
    </form>
@endsection
