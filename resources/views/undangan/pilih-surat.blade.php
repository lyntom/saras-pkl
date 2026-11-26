@extends(auth()->user()?->hasRole(\App\Enums\Role::Arsiparis) ? 'layouts.arsiparis' : 'layouts.admin')

@section('title', 'SARAS - Tambah Agenda Undangan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">

        <!-- HEADER ATAS -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-gray-200 pb-4">
            <div class="flex items-center space-x-3">
                <a href="{{ route('undangan.index') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                    <span>&larr; Kembali ke Daftar Undangan</span>
                </a>
            </div>

            <div class="flex items-center space-x-2">
                <a href="{{ route('undangan.create-mandiri') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition flex items-center space-x-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Catat Surat Undangan Baru</span>
                </a>
            </div>
        </div>

        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-bold text-gray-900">Pilih Surat Masuk Kategori Undangan</h2>
            <p class="text-xs sm:text-sm text-gray-500">
                Pilih surat masuk berjenis undangan di bawah ini untuk membuat rincian agenda acara dan daftar peserta, atau catat surat baru jika belum terdaftar.
            </p>
        </div>

        <!-- TABEL SURAT MASUK KATEGORI UNDANGAN -->
        <div class="overflow-x-auto border border-gray-300 rounded-xl">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center w-14 border-r border-gray-300">No</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Nomor Surat Asal</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Asal Instansi</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Perihal</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tanggal Diterima</th>
                        <th class="py-3 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs text-gray-700 divide-y divide-gray-300">
                    @forelse($suratMasuks as $index => $surat)
                        <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-gray-100 transition border-b border-gray-300">
                            <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">
                                {{ $suratMasuks->firstItem() ? $suratMasuks->firstItem() + $index : $index + 1 }}
                            </td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 font-mono align-middle">
                                {{ $surat->nomor_surat_asal }}
                            </td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                                {{ $surat->asal_instansi }}
                            </td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">
                                {{ $surat->perihal }}
                            </td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                                {{ $surat->tanggal_diterima ? $surat->tanggal_diterima->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center align-middle">
                                <a href="{{ route('undangan.lengkapi', $surat->id) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow transition inline-flex items-center space-x-1">
                                    <span>Pilih Surat</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-gray-500">
                                <p class="text-sm font-medium">Tidak ada surat masuk kategori undangan yang belum dibuatkan agenda.</p>
                                <p class="text-xs text-gray-400 mt-1">Silakan catat surat undangan baru terlebih dahulu.</p>
                                <div class="mt-4">
                                    <a href="{{ route('undangan.create-mandiri') }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        <span>Tambah Undangan Baru</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suratMasuks->hasPages())
            <div class="pt-2">
                {{ $suratMasuks->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
