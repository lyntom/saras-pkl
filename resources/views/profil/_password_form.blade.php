<form action="{{ route('profil.password') }}" method="POST"
      x-data="{ changed: false }" @input="changed = $el.elements.password.value.length > 0"
      class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
    @csrf
    @method('PUT')

    <h3 class="font-bold text-gray-900 text-sm uppercase tracking-wide border-b pb-2">Ubah Kata Sandi</h3>

    <x-password-input name="current_password" label="Password Saat Ini" required
                      autocomplete="current-password" placeholder="Masukkan kata sandi saat ini" :show-error="false" />
    <x-password-input name="password" label="Password Baru" required
                      autocomplete="new-password" placeholder="Masukkan kata sandi baru" :show-error="false" />
    <x-password-input name="password_confirmation" label="Konfirmasi Password Baru" required
                      autocomplete="new-password" placeholder="Ulangi kata sandi baru" :show-error="false" />

    <div class="pt-2">
        <button type="submit" x-show="changed" style="display: none;"
                class="w-full bg-[#0085ff] hover:bg-blue-600 text-white font-semibold text-sm py-2.5 rounded-xl shadow transition">
            Simpan Password
        </button>
    </div>
</form>
