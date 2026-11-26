@php
    $user = $user ?? auth()->user();
@endphp

<!-- Bagian Foto Profil -->
<div class="flex flex-col items-center justify-center p-6 bg-white border border-gray-200 rounded-2xl shadow-sm"
     x-data="{
         photoPreview: null,
         fileName: '',
         handlePhotoSelect(e) {
             const file = e.target.files[0];
             if (file) {
                 this.fileName = file.name;
                 this.photoPreview = URL.createObjectURL(file);
             }
         },
         cancelPhoto() {
             this.photoPreview = null;
             this.fileName = '';
             if ($refs.photoInput) {
                 $refs.photoInput.value = '';
             }
         }
     }">

    <!-- Lingkaran Avatar Foto Profil -->
    <div class="w-36 h-36 rounded-full border-2 border-gray-800 flex items-center justify-center text-gray-800 mb-3 bg-gray-50 overflow-hidden relative shadow-inner">
        <!-- Live Preview gambar saat user baru memilih file -->
        <template x-if="photoPreview">
            <img :src="photoPreview" alt="Preview Foto" class="w-full h-full object-cover">
        </template>

        <!-- Foto profil saat ini (atau icon default) -->
        <div x-show="!photoPreview" class="w-full h-full flex items-center justify-center">
            @if (!empty($user->foto_profil))
                <img src="{{ asset('storage/' . $user->foto_profil) }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
            @else
                <svg xmlns="http://www.w3.org/2000/svg" class="w-20 h-20 text-gray-800" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            @endif
        </div>
    </div>

    <!-- Form Aksi Foto Profil -->
    <form action="{{ route('profil.foto.update') }}" method="POST" enctype="multipart/form-data" class="w-full flex flex-col items-center">
        @csrf
        <input type="file"
               name="foto_profil"
               x-ref="photoInput"
               @change="handlePhotoSelect($event)"
               class="hidden"
               accept="image/png, image/jpeg, image/jpg, image/webp">

        <!-- Tombol default: Ganti Foto Profil & Hapus Foto -->
        <div x-show="!photoPreview" class="flex items-center space-x-2">
            <button type="button"
                    @click="$refs.photoInput.click()"
                    class="text-blue-600 hover:text-blue-800 text-sm font-semibold underline transition cursor-pointer">
                Ganti Foto Profil
            </button>

            @if (!empty($user->foto_profil))
                <span class="text-gray-300">|</span>
                <button type="button"
                        @click="if (confirm('Yakin ingin menghapus foto profil ini?')) $refs.deleteFotoForm.submit()"
                        class="text-red-500 hover:text-red-700 text-sm font-semibold underline transition cursor-pointer">
                    Hapus
                </button>
            @endif
        </div>

        <!-- Tombol saat file baru dipilih: Simpan Foto & Batal -->
        <div x-show="photoPreview" style="display: none;" class="w-full flex flex-col items-center space-y-2 pt-1">
            <span class="text-xs text-gray-600 truncate max-w-[200px]" x-text="fileName"></span>
            <div class="flex items-center space-x-2">
                <button type="submit"
                        class="bg-[#0085ff] hover:bg-blue-600 text-white font-semibold text-xs px-4 py-2 rounded-xl shadow transition cursor-pointer">
                    Simpan Foto
                </button>
                <button type="button"
                        @click="cancelPhoto()"
                        class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs px-3 py-2 rounded-xl transition cursor-pointer">
                    Batal
                </button>
            </div>
        </div>
    </form>

    @if (!empty($user->foto_profil))
        <form action="{{ route('profil.foto.destroy') }}" method="POST" x-ref="deleteFotoForm" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
