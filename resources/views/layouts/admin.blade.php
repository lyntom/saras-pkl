<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SARAS - Admin')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-gray-50 overflow-y-scroll">

    <!-- HEADER / NAVBAR UTAMA -->
    <header class="bg-[#349123] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            
            <!-- Logo & Judul -->
            <div class="flex items-center space-x-2">
                <img src="{{ asset('asset/logoSamarinda.png') }}" alt="Logo Samarinda" class="h-9 w-auto">
                <span class="text-2xl font-bold tracking-wider">
                    <span class="text-white">SA</span><span class="text-yellow-400">RAS</span>
                </span>
            </div>

            <!-- Menu Navigasi Admin Lengkap -->
            <nav class="hidden md:flex items-center space-x-6 text-sm font-medium">
                <!-- Dashboard -->
                <a href="{{ url('/admin/dashboard') }}" class="relative py-1 {{ request()->is('admin/dashboard*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Dashboard</a>
                
                <!-- Kelola User -->
                <a href="{{ url('/admin/kelola-user') }}" class="relative py-1 {{ request()->is('admin/kelola-user*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Kelola User</a>
                
                <!-- Surat Masuk -->
                <a href="{{ url('/admin/surat-masuk') }}" class="relative py-1 {{ request()->is('admin/surat-masuk*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Surat Masuk</a>
                
                <!-- Surat Keluar -->
                <a href="{{ url('/admin/surat-keluar') }}" class="relative py-1 {{ request()->is('admin/surat-keluar*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Surat Keluar</a>
                
                <!-- Undangan -->
                <a href="{{ url('/admin/undangan') }}" class="relative py-1 {{ request()->is('admin/undangan*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Undangan</a>
                
                <!-- Log Whatsapp -->
                <a href="{{ url('/admin/log-whatsapp') }}" class="relative py-1 {{ request()->is('admin/log-whatsapp*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Log Whatsapp</a>
            </nav>

            <!-- User Profile & Logout -->
            <div class="flex items-center space-x-4 text-sm font-medium">
                <!-- Tautan Profil Admin yang Aman dan Spesifik -->
                <a href="{{ route('admin.profil') }}" class="text-gray-100 hover:text-yellow-200 transition">
                    Selamat Datang, <span class="text-yellow-400 font-semibold">Admin</span>
                </a>
                
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-[#8b0000] hover:bg-[#6b0000] text-white px-3.5 py-1.5 rounded-md text-xs font-semibold shadow transition cursor-pointer">
                        Log Out
                    </button>
                </form>
            </div>

        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-grow w-full">
        @yield('content')
    </main>

</body>
</html>