@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Buat Disposisi Awal')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative">

        <div class="flex justify-between items-center border-b pb-4">
            <x-back-link :href="route('disposisi.index')" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition"><span>&larr; Kembali</span></x-back-link>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Buat Disposisi Awal</h2>

            <div class="w-16"></div>
        </div>


        <x-form-errors />

        @if ($suratMasuk)
        <form action="{{ route('disposisi.store', $suratMasuk) }}" method="POST" class="space-y-6">
            @csrf

            <div class="border border-gray-300 rounded-xl p-5 bg-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-end">

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Sifat Surat <span class="text-red-500">*</span></label>
                    <select name="sifat_surat" required class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled selected>Pilih Sifat Surat</option>
                        <option value="biasa" @selected(old('sifat_surat') === 'biasa')>Biasa</option>
                        <option value="penting" @selected(old('sifat_surat') === 'penting')>Penting</option>
                        <option value="rahasia" @selected(old('sifat_surat') === 'rahasia')>Rahasia</option>
                        <option value="sangat_segera" @selected(old('sifat_surat') === 'sangat_segera')>Sangat Segera</option>
                    </select>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex-grow">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Teruskan ke <span class="text-red-500">*</span></label>
                        <select name="kepada_user_id" aria-label="Teruskan ke" required class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" disabled @selected(! old('kepada_user_id'))>Pilih penerima disposisi</option>
                            @if (auth()->user()->role === \App\Enums\Role::KepalaDinas)
                                <option value="{{ auth()->id() }}" @selected((string) old('kepada_user_id') === (string) auth()->id())>
                                    Saya sendiri (menangani langsung)
                                </option>
                            @endif
                            @foreach ($tujuanOptions as $user)
                                <option value="{{ $user->id }}" @selected(old('kepada_user_id') == $user->id)>
                                    {{ $user->name }} ({{ $user->jabatan_lengkap ?? $user->role->label() }})
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-xs text-gray-500">
                            Satu surat hanya memiliki satu disposisi awal. Pilihan "Saya sendiri" dan "teruskan ke Sekretaris" saling meniadakan.
                        </p>
                    </div>

                </div>

            </div>

            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan/Arahan</label>
                <textarea name="catatan_arahan" rows="4" placeholder="Masukkan arahan atau catatan..." class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('catatan_arahan') }}</textarea>
            </div>

            @include('disposisi._instruksi-form')

            <div class="flex justify-end items-center pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition cursor-pointer">
                    Simpan
                </button>
            </div>

        </form>
        @else
        <div class="p-8 text-center text-gray-500">
            Tidak ada surat masuk yang memerlukan disposisi awal.
            <div class="mt-4">
                <a href="{{ route('disposisi.index') }}" class="text-blue-600 underline">Kembali ke Daftar Disposisi</a>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
