@include('pengguna._form-script')
<div class="space-y-5" x-data="formPengguna({{ Illuminate\Support\Js::from($formPenggunaData) }})">
@php
    // Dipakai bersama create & edit. $pengguna mungkin null (create).
    $p = $pengguna ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <x-input-field name="name" label="Nama Lengkap" :value="$p?->name" required />
    <x-input-field name="username" label="Username" :value="$p?->username" required minlength="3" maxlength="30" pattern="[a-z0-9._\-]{3,30}" autocapitalize="none" autocomplete="username" oninput="this.value = this.value.toLowerCase()" />
    <x-input-field name="email" label="Email" type="email" :value="$p?->email" required />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="role" class="block text-sm font-medium text-gray-700">Role <span class="text-red-500">*</span></label>
        <select id="role" name="role" x-model="role" @change="ubahRole()" required
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">Pilih Role</option>
            @foreach ($roleOptions as $r)
                <option value="{{ $r->value }}" @selected(old('role', $p?->role?->value) === $r->value)>
                    {{ $r->label() }}
                </option>
            @endforeach
        </select>
        @error('role')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div x-show="mendukungStatus" x-cloak>
        <label for="status_jabatan" class="block text-sm font-medium text-gray-700">Status Jabatan</label>
        <select id="status_jabatan" name="status_jabatan" x-model="statusJabatan" :disabled="!mendukungStatus"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm">
            <option value="definitif">Definitif</option>
            <option value="plt">Plt.</option>
            <option value="plh">Plh.</option>
        </select>
        @error('status_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="jabatan_lengkap" class="block text-sm font-medium text-gray-700">Jabatan Lengkap (Preview otomatis)</label>
        <input id="jabatan_lengkap" type="text" readonly :value="jabatanPreview"
               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm" />
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <x-input-field name="nip" label="NIP (kosongkan bila Non-NIP)" :value="$p?->nip" />
    <x-input-field name="no_whatsapp" label="No. WhatsApp (mis. 0812xxxx)" :value="$p?->no_whatsapp" />
</div>

@php
    $sekretariatId = $bidangs->firstWhere('nama_bidang', 'Sekretariat')?->id;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="bidang_id" class="block text-sm font-medium text-gray-700">Bidang</label>
        <select id="bidang_id" name="bidang_id" x-model="bidangId" @change="ubahBidang()" :required="wajibBidang" :disabled="role === 'sekretaris'"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— Tidak ditetapkan —</option>
            @foreach ($bidangs as $bidang)
                <option :disabled="role === 'kepala_bidang' && {{ $bidang->id }} === sekretariatId" value="{{ $bidang->id }}" @selected(old('bidang_id', $p?->bidang_id) == $bidang->id)>
                    {{ $bidang->nama_bidang }}
                </option>
            @endforeach
        </select>
        @error('bidang_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div x-show="tampilSubBagian" x-cloak x-transition>
        <label for="sub_bagian_id" class="block text-sm font-medium text-gray-700">Sub Bagian</label>
        <select id="sub_bagian_id" name="sub_bagian_id" x-model="subBagianId" @change="ubahSubBagian()" :required="role === 'kepala_sub_bagian'" :disabled="!tampilSubBagian"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— Tidak ditetapkan —</option>
            @foreach ($subBagians as $sb)
                    <option x-show="!bidangId || bidangId == '{{ $sb->bidang_id }}'" :disabled="bidangId && bidangId != '{{ $sb->bidang_id }}'" value="{{ $sb->id }}" @selected(old('sub_bagian_id', $p?->sub_bagian_id) == $sb->id)>
                        {{ $sb->nama_sub_bagian }}
                    </option>
            @endforeach
        </select>
        @error('sub_bagian_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>

<div>
    <label for="status" class="block text-sm font-medium text-gray-700">Status Akun <span class="text-red-500">*</span></label>
    <select id="status" name="status" required
            class="mt-1 block w-full max-w-xs rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500">
        @foreach ($statusOptions as $st)
            <option value="{{ $st->value }}" @selected(old('status', $p?->status?->value ?? 'aktif') === $st->value)>
                {{ $st->label() }}
            </option>
        @endforeach
    </select>
    @error('status')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

</div>
