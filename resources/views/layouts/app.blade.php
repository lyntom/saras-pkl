@php
    $navPrefix = $navPrefix ?? auth()->user()?->viewPrefix() ?? 'arsiparis';
    $pengelola = in_array($navPrefix, ['admin', 'arsiparis'], true);
    $menu = [
        ['label' => 'Dashboard', 'path' => 'dashboard', 'active' => request()->is($navPrefix.'/dashboard*') || request()->routeIs('dashboard')],
    ];
    if ($pengelola) {
        if ($navPrefix === 'admin' && auth()->user()?->can('kelola-akun')) {
            $menu[] = ['label' => 'Kelola User', 'path' => 'kelola-user', 'active' => request()->is($navPrefix.'/kelola-user*', 'pengguna*') || request()->routeIs('pengguna.*')];
        }
        $menu[] = ['label' => 'Surat Masuk', 'path' => 'surat-masuk', 'active' => request()->is($navPrefix.'/surat-masuk*', 'surat-masuk*') || request()->routeIs('surat-masuk.*')];
        $menu[] = ['label' => 'Surat Keluar', 'path' => 'surat-keluar', 'active' => request()->is($navPrefix.'/surat-keluar*', 'surat-keluar*') || request()->routeIs('surat-keluar.*')];
        $menu[] = ['label' => 'Undangan', 'path' => 'undangan', 'active' => request()->is($navPrefix.'/undangan*', 'undangan*') || request()->routeIs('undangan.*')];
        $menu[] = ['label' => 'Log Whatsapp', 'path' => 'log-whatsapp', 'active' => request()->is($navPrefix.'/log-whatsapp*', 'wa-log*') || request()->routeIs('wa-log.*')];
    } else {
        $tugas = $navPrefix === 'staf' ? 'tugas' : 'disposisi';
        $menu[] = ['label' => $navPrefix === 'staf' ? 'Tugas/Disposisi' : 'Disposisi Saya', 'path' => $tugas, 'active' => request()->is($navPrefix.'/'.$tugas.'*') || request()->routeIs('disposisi.*', 'surat-masuk.disposisi', 'laporan.*')];
        if (auth()->user()?->hasRole(\App\Enums\Role::KepalaDinas)) {
            $menu[] = ['label' => 'Undangan Masuk', 'path' => 'undangan-masuk', 'active' => request()->is($navPrefix.'/undangan-masuk*', $navPrefix.'/undangan/*/peserta') || request()->routeIs('undangan.masuk', 'undangan.peserta.*')];
        }
        $menu[] = ['label' => 'Undangan Saya', 'path' => 'undangan', 'active' => request()->is($navPrefix.'/undangan') || request()->routeIs('kehadiran.*')];
    }
    if (auth()->user()?->wajib_ganti_sandi) {
        $menu = [];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $layoutTitle ?? 'SARAS')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-gray-50 overflow-y-scroll">
    <header class="bg-[#349123] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ auth()->user()?->wajib_ganti_sandi ? route('profil.password.edit') : (auth()->check() ? url('/'.auth()->user()->viewPrefix().'/dashboard') : route('dashboard')) }}" data-dashboard-link aria-label="Dashboard SARAS" class="flex items-center space-x-2">
                <img src="{{ asset('asset/logoSamarinda.png') }}" alt="Logo Samarinda" class="h-9 w-auto">
                <span class="text-2xl font-bold tracking-wider"><span class="text-white">SA</span><span class="text-yellow-400">RAS</span></span>
            </a>

            <nav class="hidden md:flex items-center space-x-6 text-sm font-medium">
                @foreach ($menu as $item)
                    <a href="{{ url('/'.$navPrefix.'/'.$item['path']) }}" class="relative py-1 {{ $item['active'] ? 'text-white font-semibold after:absolute after:bottom-0 after:left-0 after:w-full after:h-0.5 after:bg-yellow-400' : 'text-gray-100 hover:text-yellow-200 hover:after:absolute hover:after:bottom-0 hover:after:left-0 hover:after:w-full hover:after:h-0.5 hover:after:bg-yellow-400 transition' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center space-x-4 text-sm font-medium">
                <a href="{{ auth()->user()?->wajib_ganti_sandi ? route('profil.password.edit') : route($navPrefix.'.profil') }}" class="text-gray-100 hover:text-yellow-200 transition">
                    Selamat Datang, <span class="text-yellow-400 font-semibold">{{ auth()->user()?->name }}</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-[#8b0000] hover:bg-[#6b0000] text-white px-3.5 py-1.5 rounded-md text-xs font-semibold shadow transition cursor-pointer">Log Out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-grow w-full">
        @include('layouts._flash')
        @yield('content')
    </main>
</body>
</html>
