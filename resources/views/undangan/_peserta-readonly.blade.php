<div class="space-y-3">
    <h3 class="text-sm font-semibold text-gray-700">Peserta Undangan</h3>
    <p class="text-xs text-gray-500">Peserta dikelola oleh Kepala Dinas tujuan undangan.</p>
    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Konfirmasi Kehadiran</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($undangan->pesertas as $peserta)
                    <tr>
                        <td class="px-4 py-3">{{ $peserta->user?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :status="$peserta->statusTampilan()" />
                            @if ($peserta->alasan_tidak_hadir)
                                <p class="mt-1 text-xs text-gray-500">{{ $peserta->alasan_tidak_hadir }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-4 py-3 text-gray-500">Belum ada peserta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
