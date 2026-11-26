@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Undangan Masuk')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-gray-900">Undangan Masuk</h1>
        <x-button :href="route('kehadiran.index')" variant="secondary">Undangan Saya</x-button>
    </div>
    <form method="GET" action="{{ route('undangan.masuk') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <x-input-field name="q" label="Cari Acara atau Tempat" :value="$q" />
        <x-button>Terapkan</x-button>
    </form>
    <div class="space-y-4">
        @forelse ($undangans as $undangan)
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="space-y-1">
                    <h2 class="font-semibold text-gray-900">{{ $undangan->nama_acara }}</h2>
                    <p class="text-sm text-gray-600">{{ $undangan->tanggal_pelaksanaan->format('d/m/Y') }} · {{ substr((string) $undangan->waktu_mulai, 0, 5) }} WITA · {{ $undangan->tempat_acara }}</p>
                    <p class="text-xs text-gray-500">{{ $undangan->pesertas_count }} peserta</p>
                </div>
                @can('kelolaPeserta', $undangan)
                    <x-button :href="route('undangan.peserta.edit', $undangan)">Kelola Peserta</x-button>
                @endcan
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-gray-500">Belum ada undangan yang diteruskan kepada Anda.</p>
        @endforelse
    </div>
    {{ $undangans->links() }}
</div>
@endsection
