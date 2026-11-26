<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SARAS</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="relative min-h-screen flex items-center justify-center bg-gray-900 overflow-hidden">

    <!-- Background Gedung Terang dengan Efek Blur & Selimut Gelap -->
    <div class="absolute inset-0 z-0">
        <img src="{{ url('asset/gedungsamping.jpeg') }}" alt="Background Gedung" class="w-full h-full object-cover filter blur-[3px]">
        <div class="absolute inset-0 bg-black/50"></div>
    </div>

    <!-- Container Utama -->
    <div class="relative z-10 flex flex-col items-center max-w-xl w-full px-4 text-center space-y-6">

        <!-- Logo & Judul Aplikasi -->
        <div class="space-y-3">
            <img src="{{ asset('asset/logoSamarinda.png') }}" alt="Logo Kota Samarinda" class="h-20 w-auto mx-auto drop-shadow-md">
            <h1 class="text-4xl font-bold tracking-wider text-white">
                SA<span class="text-yellow-400">RAS</span>
            </h1>
            <p class="text-xs sm:text-sm text-gray-200 font-medium px-4">
                Sistem Arsip Surat Masuk & Keluar Dinas Perumahan dan Kawasan Permukiman Kota Samarinda
            </p>
        </div>

        <!-- Card Login Form -->
        <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl p-8 w-full max-w-md space-y-6 border border-white/20">

            <form action="{{ route('login.process') }}" method="POST" class="space-y-4 text-left">
                @csrf

                <x-form-errors class="text-xs" />

                <!-- Input Username -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Username atau Email</label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <!-- Identitas login -->
                        <input type="text" name="username" value="{{ old('username', old('email')) }}" required autocomplete="username" autocapitalize="none" placeholder="Username atau Email" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-green-600 bg-white shadow-inner">
                    </div>
                </div>

                <!-- Input Password -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Password</label>
                    <x-password-input name="password" :show-error="false" required placeholder="Password" class="pl-10 pr-10 py-3 shadow-inner focus:ring-green-600">
                        <span class="absolute left-3 text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                    </x-password-input>
                </div>

                <!-- Tombol Login & Proses -->
                <div class="pt-2">
                    <button type="submit" class="w-full bg-[#349123] hover:bg-[#2b7a1d] text-white font-bold py-3 rounded-xl shadow-lg transition duration-200 cursor-pointer">
                        Login
                    </button>
                </div>
            </form>

        </div>

    </div>

</body>
</html>
