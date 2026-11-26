@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Buat Lanjutan Disposisi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="flex items-center space-x-3 pb-2">
        <x-back-link :href="route('disposisi.index')" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition"><span>&larr; Kembali</span></x-back-link>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-16">Buat Lanjutan Disposisi</h2>
    </div>


    <x-form-errors />

    @if ($disposisi && $suratMasuk)
    <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
            <h3 class="font-bold text-gray-900 text-lg">{{ $suratMasuk->perihal }}</h3>
            <p class="text-xs text-gray-600">{{ $suratMasuk->asal_instansi }} &middot; No. {{ $suratMasuk->nomor_surat_asal }} diterima {{ $suratMasuk->tanggal_diterima?->format('d/m/Y') }}</p>
        </div>
        @if ($suratMasuk->file_scan || $suratMasuk->file_surat)
            <div class="shrink-0">
                <x-preview-surat :surat-masuk="$suratMasuk" label="Buka File Surat" />
            </div>
        @endif
    </div>

    <form action="{{ route('disposisi.teruskan.store', $disposisi) }}" method="POST" class="bg-white border border-gray-300 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        @csrf

        <div class="space-y-1.5 max-w-lg">
            <label class="block text-xs font-bold text-gray-800 uppercase">Teruskan ke</label>
            <select name="kepada_user_id" aria-label="Teruskan ke" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="" disabled @selected(! old('kepada_user_id'))>Pilih penerima disposisi</option>
                @foreach ($tujuanOptions as $user)
                    <option value="{{ $user->id }}" @selected(old('kepada_user_id') == $user->id) @disabled(in_array($user->id, $sudahDiteruskan ?? []))>
                        {{ $user->name }} ({{ $user->jabatan_lengkap ?? $user->role->label() }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-800 uppercase">Catatan/Arahan</label>
            <textarea rows="4" name="catatan_arahan" class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm">{{ old('catatan_arahan') }}</textarea>
        </div>

        @include('disposisi._instruksi-form')

        <div class="flex justify-end pt-2 gap-3">
            <a href="{{ route('disposisi.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition">
                Batal
            </a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-2.5 rounded-xl shadow transition cursor-pointer">
                Simpan & Teruskan
            </button>
        </div>
    </form>
    @else
    <div class="p-8 text-center text-gray-500 bg-white rounded-2xl border border-gray-200">
        Tidak ada disposisi yang perlu diteruskan.
        <div class="mt-4">
            <a href="{{ route('disposisi.index') }}" class="text-blue-600 underline">Kembali ke Daftar Disposisi</a>
        </div>
    </div>
    @endif

</div>
@endsection
