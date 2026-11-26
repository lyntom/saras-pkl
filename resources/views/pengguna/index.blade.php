@extends('layouts.app')

@section('title', 'Akun Pegawai')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Akun Pegawai</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola akun &amp; hak akses pegawai Disperkim.</p>
        </div>
        <x-button href="{{ route('pengguna.create') }}" variant="primary">+ Tambah Akun</x-button>
    </div>

    {{-- Pencarian (nama/email/NIP) + filter role --}}
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $q }}"
               placeholder="Cari nama, email, atau NIP…"
               class="block w-full max-w-sm rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        <select name="role" class="rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">Semua role</option>
            @foreach ($roleOptions as $r)
                <option value="{{ $r->value }}" @selected($role === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>
        <x-button type="submit" variant="primary">Cari</x-button>
        @if ($q !== '' || $role)
            <x-button href="{{ route('pengguna.index') }}" variant="secondary">Reset</x-button>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Bidang</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($penggunas as $pengguna)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $pengguna->name }}</div>
                            @if ($pengguna->jabatan_lengkap)
                                <div class="text-xs text-gray-500">{{ $pengguna->jabatan_lengkap }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $pengguna->email }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">{{ $pengguna->role->label() }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $pengguna->bidang?->nama_bidang ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <x-status-badge :status="$pengguna->status" />
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('pengguna.edit', $pengguna) }}" class="font-medium text-brand-700 hover:text-brand-800 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('pengguna.destroy', $pengguna) }}" class="ml-3 inline"
                                  onsubmit="return confirm('Hapus akun {{ $pengguna->name }}? Tindakan tidak bisa dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-red-700 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada akun pegawai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $penggunas->links() }}
    </div>
@endsection
