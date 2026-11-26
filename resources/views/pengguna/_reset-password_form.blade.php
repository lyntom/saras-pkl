@can('kelola-akun')
    @can('reset-kata-sandi', $pengguna)
    <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Atur Ulang Kata Sandi</h2>
        <p class="mt-1 text-sm text-gray-500">Tetapkan kata sandi baru. Pengguna harus login kembali setelah kata sandi diatur ulang.</p>

        <form action="{{ route('pengguna.reset-password', $pengguna) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')

            <x-form-errors error-bag="resetPassword" />

            <x-password-input id="reset_admin_password" name="admin_password" label="Kata sandi Anda (Admin)" required
                              autocomplete="current-password" :show-error="false" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-password-input id="reset_password" name="password" label="Kata Sandi Baru" required
                                  autocomplete="new-password" :show-error="false" />
                <x-password-input id="reset_password_confirmation" name="password_confirmation" label="Konfirmasi Kata Sandi Baru" required
                                  autocomplete="new-password" :show-error="false" />
            </div>

            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-6 py-2.5 rounded-xl shadow transition">
                Atur Ulang Kata Sandi
            </button>
        </form>
    </section>
    @else
        <p class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
            Kata sandi akun Admin diubah melalui Profil sendiri atau console.
        </p>
    @endcan
@endcan
