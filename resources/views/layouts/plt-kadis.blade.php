<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SARAS - Plt. Kadis')</title>
    <!-- Favicon Default / Globe -->
    <link rel="icon" href="{{ asset('favicon.ico') }}">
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

    <!-- HEADER / NAVBAR UTAMA PLT. KADIS -->
    <header class="bg-[#349123] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            
            <!-- Logo & Judul Aplikasi -->
            <div class="flex items-center space-x-2">
                <img src="{{ asset('asset/logoSamarinda.png') }}" alt="Logo Samarinda" class="h-9 w-auto">
                <span class="text-2xl font-bold tracking-wider">
                    <span class="text-white">SA</span><span class="text-yellow-400">RAS</span>
                </span>
            </div>

            <!-- Menu Navigasi KHUSUS PLT. KADIS -->
            <nav class="hidden md:flex items-center space-x-6 text-sm font-medium">
                <a href="{{ url('/plt-kadis/dashboard') }}" class="relative py-1 {{ request()->is('plt-kadis/dashboard*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Dashboard</a>
                
                <a href="{{ url('/plt-kadis/disposisi') }}" class="relative py-1 {{ request()->is('plt-kadis/disposisi*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Disposisi Saya</a>
                
                <a href="{{ url('/plt-kadis/undangan') }}" class="relative py-1 {{ request()->is('plt-kadis/undangan*') ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">Undangan</a>
            </nav>

            <!-- User Profile & Logout -->
            <div class="flex items-center space-x-4 text-sm font-medium">
                <a href="{{ url('/plt-kadis/profil') }}" class="text-gray-100 hover:text-yellow-200 transition">
                    Selamat Datang, <span class="text-yellow-400 font-semibold">PLT. Kadis</span>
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