<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · SAPA Asentra</title>

    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="@yield('bodyClass', 'bg-slate-50') text-slate-800 text-sm font-sans antialiased">

@php
    $role = $penggunaLogin->role ?? '';

    $menu = [
        'dasbor' => 'Dasbor',
        'kotak-masuk' => 'Kotak Masuk',
        'prospek' => 'Prospek',
        'kontak' => 'Kontak',
    ];

    if (in_array($role, ['Supervisor', 'Administrator'])) {
        $menu['nomor-whatsapp'] = 'Nomor WhatsApp';
    }

    $menu['basis-pengetahuan'] = 'Basis Pengetahuan';

    if (in_array($role, ['Supervisor', 'Administrator'])) {
        $menu['pengaturan-ai'] = 'Pengaturan AI';
        $menu['antrean-risiko'] = 'Antrean & Risiko';
        $menu['laporan'] = 'Laporan';
    }

    if ($role === 'Administrator') {
        $menu['tim-akses'] = 'Tim & Akses';
    }

    if (in_array($role, ['Supervisor', 'Administrator'])) {
        $menu['log-audit'] = 'Log Audit';
    }

    $ikon = [
        'dasbor' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',
        'kotak-masuk' => '<path d="M5 5h14a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-8l-4 4v-4H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/>',
        'prospek' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.2"/>',
        'kontak' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-3.6 3.8-5.5 7.5-5.5s6.7 1.9 7.5 5.5"/>',
        'nomor-whatsapp' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/>',
        'basis-pengetahuan' => '<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H19v14H7.5A2.5 2.5 0 0 0 5 19.5v-14Z"/><path d="M5 19.5A2.5 2.5 0 0 0 7.5 22H19v-5"/>',
        'pengaturan-ai' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3Z"/><path d="M19 16v4M17 18h4"/>',
        'antrean-risiko' => '<path d="M12 3.5 21 19.5H3L12 3.5Z"/><path d="M12 10v4.5"/><path d="M12 17.2v.01"/>',
        'tim-akses' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c.6-3.3 3.1-5 6.5-5s5.9 1.7 6.5 5"/><circle cx="17" cy="9.5" r="2.5"/><path d="M17.5 14.5c2.4.2 3.7 1.7 4 4.5"/>',
        'laporan' => '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>',
        'log-audit' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M9 8h6M9 12h6M9 16h3.5"/>',
    ];
@endphp

<div class="flex min-h-screen">

    {{-- Sidebar --}}
    <aside class="w-60 shrink-0 z-10 bg-white shadow-[1px_0_3px_rgba(16,24,40,0.06)] flex flex-col h-screen sticky top-0">

        {{-- Logo --}}
        <div class="px-8 pt-7 pb-6">
            <img src="{{ asset('images/title.svg') }}" alt="Logo SAPA" class="h-9 w-auto">
        </div>

        {{-- Menu Navigasi --}}
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto">

            @foreach ($menu as $route => $label)
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2 text-[13px] [@media(max-height:600px)]:py-1.5 transition
                   {{ request()->routeIs($route)
                        ? 'bg-ink text-brand-400 font-semibold'
                        : 'text-gray-600 font-medium hover:bg-gray-100 hover:text-ink' }}">

                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        {!! $ikon[$route] ?? '' !!}
                    </svg>

                    {{ $label }}

                </a>
            @endforeach

        </nav>

        {{-- Profil Pengguna Login --}}
        <div class="border-t border-gray-100 p-4">

            <div class="flex items-center gap-3">
                <div class="size-9 shrink-0 rounded-full bg-brand-400 text-ink text-sm font-bold flex items-center justify-center">
                    {{ strtoupper(mb_substr($penggunaLogin->name ?? 'P', 0, 1)) }}
                </div>

                <div class="min-w-0">
                    <div class="text-sm font-semibold text-ink truncate">
                        {{ $penggunaLogin->name ?? 'Pengguna' }}
                    </div>

                    <div class="text-xs text-gray-500 truncate">
                        {{ $penggunaLogin->role ?? '-' }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf

                <button type="submit" class="btn btn-outline w-full !py-1.5 border-gray-200 hover:border-gray-200 hover:bg-gray-100">
                    Keluar
                </button>
            </form>

        </div>
    </aside>

    {{-- Konten Utama --}}
    <main class="flex-1 min-w-0 p-6">

        {{-- Header Halaman --}}
        <header class="flex items-start justify-between mb-6">

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">
                    @yield('title')
                </h1>

                <p class="text-sm text-slate-500 mt-0.5">
                    @yield('subtitle')
                </p>
            </div>

            <div class="flex items-center gap-2">
                @yield('actions')
            </div>

        </header>

        {{-- Notifikasi Berhasil --}}
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-brand-300 bg-brand-100 px-4 py-2.5 text-sm text-brand-900">
                {{ session('success') }}
            </div>
        @endif

        {{-- Notifikasi Error --}}
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Isi Halaman --}}
        @yield('content')

    </main>

</div>

</body>
</html>