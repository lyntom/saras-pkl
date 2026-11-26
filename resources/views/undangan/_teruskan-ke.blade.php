<div>
    <x-select name="diteruskan_ke" label="Teruskan ke" required>
        <option value="">Pilih Kepala Dinas</option>
        @foreach ($kadisOptions as $kadis)
            <option value="{{ $kadis->id }}" @selected((string) old('diteruskan_ke') === (string) $kadis->id)>
                {{ $kadis->name }} — {{ $kadis->jabatan_lengkap ?? ($kadis->status_jabatan === 'definitif' ? '' : ucfirst($kadis->status_jabatan).' ').$kadis->role->label() }}
            </option>
        @endforeach
    </x-select>
    <p class="mt-1 text-xs text-gray-500">Kepala Dinas tujuan akan mengelola peserta dan mengonfirmasi kehadirannya.</p>
</div>
