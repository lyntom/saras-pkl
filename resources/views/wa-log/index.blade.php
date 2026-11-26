@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Log Notifikasi WhatsApp')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KOTAK UTAMA LOG WHATSAPP -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6">

        <!-- HEADER ATAS: Tombol Kembali di Kiri, Judul di Tengah, Penyeimbang di Kanan -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali -->
            <a href="{{ url('/'.$pagePrefix.'/dashboard') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Log Notifikasi WhatsApp</h2>

            <!-- Spacer kosong untuk menyeimbangkan posisi judul di tengah -->
            <div class="w-16"></div>
        </div>

        <!-- TABEL LOG WHATSAPP -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 border-r border-gray-300">Waktu Kirim</th>
                        <th class="py-3 px-4 border-r border-gray-300">Jenis</th>
                        <th class="py-3 px-4 border-r border-gray-300">Penerima</th>
                        <th class="py-3 px-4 border-r border-gray-300">Nomor Tujuan</th>
                        <th class="py-3 px-4 border-r border-gray-300">Status</th>
                        <th class="py-3 px-4">Isi Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    @forelse ($logs as $log)
                        <tr class="{{ $loop->even ? 'bg-gray-100' : 'bg-white' }} hover:bg-gray-50">
                            <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">
                                {{ $log->waktu_kirim ? $log->waktu_kirim->format('d/m/Y H:i') . ' WITA' : '-' }}
                            </td>
                            <td class="py-3 px-4 border-r border-gray-300 align-middle">
                                <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">
                                    {{ $log->jenis_notifikasi->label() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 border-r border-gray-300 align-middle">
                                {{ $log->user?->name ?? 'Pegawai' }}
                            </td>
                            <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs font-mono">
                                {{ $log->nomor_tujuan }}
                            </td>
                            <td class="py-3 px-4 border-r border-gray-300 align-middle">
                                @if ($log->status_kirim === \App\Enums\StatusKirim::Berhasil || (is_object($log->status_kirim) && $log->status_kirim->value === 'berhasil') || $log->status_kirim === 'berhasil')
                                    <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Berhasil</span>
                                @else
                                    <span class="border border-rose-400 text-rose-600 bg-rose-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Gagal</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 align-middle text-left text-xs text-gray-700">
                                <p class="line-clamp-2" title="{{ $log->isi_pesan }}">{{ $log->isi_pesan }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">
                                Belum ada riwayat notifikasi WhatsApp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="mt-4 pt-2">
            {{ $logs->links() }}
        </div>

    </div>

</div>
@endsection
