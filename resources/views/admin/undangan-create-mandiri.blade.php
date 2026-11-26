@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Tambah Undangan Baru')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative" x-data="{ jenisAgenda: '{{ old('jenis_pelaksanaan', 'offline') }}' }">

        <!-- HEADER -->
        <div class="flex justify-between items-center border-b pb-4">
            <a href="{{ url('/admin/undangan') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali ke Daftar Undangan</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Tambah Undangan Baru</h2>
            <div class="w-16"></div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700 border border-red-200">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('undangan.store-mandiri') }}" method="POST" class="space-y-6">
            @csrf

            {{-- Detail Agenda Undangan --}}
            <div class="space-y-1">
                <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Detail Agenda</h3>
                <div class="border border-gray-200 rounded-xl p-5 space-y-5 bg-gray-50">
                    @include('undangan._form', [
                        'undangan' => null,
                        'jenisOptions' => $jenisOptions,
                        'kadisOptions' => $kadisOptions,
                    ])
                </div>
            </div>

            <div class="flex justify-end items-center pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition">
                    Simpan Undangan
                </button>
            </div>
        </form>

    </div>
</div>
@endsection
