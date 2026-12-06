@extends('layouts.base')

@php
    $user = auth()->user();
    $admin = $user->isAdmin();
    // Menu admin yang membuka daftar laporan dengan status tertentu.
    $diDaftar = fn (string $status) => request()->routeIs('admin.reports.index') && request('status') === $status;
    $berjalan = \App\Enums\ReportStatus::Proses->value;
    $laporan = request()->route('report');
    $onQueue = request()->routeIs('admin.reports.*')
        && (request('mode') === 'verifikasi' || $laporan?->status === \App\Enums\ReportStatus::Menunggu);
    $onFollowUp = $diDaftar($berjalan);

    $menu = $admin ? [
        ['Dashboard', 'dashboard', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
        ['Data Laporan', 'assignment', route('admin.reports.index'), request()->routeIs('admin.reports.*') && ! $onQueue && ! $onFollowUp],
        ['Verifikasi Laporan', 'verified', route('admin.reports.index', ['mode' => 'verifikasi']), $onQueue],
        ['Peta Kerusakan', 'map', route('admin.map'), request()->routeIs('admin.map')],
        ['Kategori Kerusakan', 'category', route('admin.categories.index'), request()->routeIs('admin.categories.*')],
        ['Data Pengguna', 'group', route('admin.users.index'), request()->routeIs('admin.users.*')],
        ['Dokumentasi Tindak Lanjut', 'engineering', route('admin.reports.index', ['status' => $berjalan]), $onFollowUp],
        ['Statistik dan Laporan', 'query_stats', route('admin.statistics'), request()->routeIs('admin.statistics')],
        ['Pengaturan', 'settings', route('profile.edit'), request()->routeIs('profile.*')],
    ] : [
        ['Dashboard', 'dashboard', route('warga.dashboard'), request()->routeIs('warga.dashboard')],
        ['Buat Laporan', 'add_circle', route('warga.reports.create'), request()->routeIs('warga.reports.create')],
        ['Laporan Saya', 'assignment', route('warga.reports.index'), request()->routeIs('warga.reports.*') && ! request()->routeIs('warga.reports.create')],
        ['Peta Laporan Saya', 'map', route('warga.map'), request()->routeIs('warga.map')],
        ['Profil', 'person', route('profile.edit'), request()->routeIs('profile.*')],
    ];

    $link = $admin ? 'gap-space-sm rounded-xl px-space-md py-2.5 border-[3px]' : 'gap-space-md rounded-xl p-space-md border-[3px]';
    $linkAktif = 'border-black bg-primary-container font-bold text-black shadow-sm';
    $linkBiasa = 'border-transparent font-semibold text-black hover:border-black hover:bg-[#ffd447]';
@endphp

@section('body')
<div id="backdrop" class="fixed inset-0 z-[1150] hidden bg-black/50 lg:hidden" data-sidebar-toggle></div>

<aside id="sidebar" class="no-print fixed top-0 left-0 z-[1200] flex h-full -translate-x-full flex-col justify-between transition-transform lg:translate-x-0 border-r-[3px] border-black bg-white text-black {{ $admin ? 'w-72' : 'w-64 py-space-lg' }}">
    <div class="flex flex-1 flex-col overflow-y-auto">
        <div class="flex shrink-0 items-center gap-space-sm px-space-lg {{ $admin ? 'h-16 border-b-[3px] border-black bg-[#ffd447]' : 'mb-space-xl' }}">
            @if ($admin && file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Logo JalanKita Pidie" class="h-8 w-auto object-contain">
            @else
                <div class="flex h-9 w-9 items-center justify-center rounded-lg border-[3px] border-black text-black {{ $admin ? 'bg-white' : 'bg-primary-container' }}">
                    <x-icon name="add_road" class="text-[20px]" />
                </div>
            @endif
            <div>
                <div class="font-headline-sm text-headline-sm font-bold leading-tight text-black">{{ $admin ? 'JalanKita' : 'JalanKita Pidie' }}</div>
                <div class="text-label-sm {{ $admin ? 'tracking-wider text-black uppercase' : 'text-on-surface-variant' }}">{{ $admin ? 'Kabupaten Pidie' : 'Portal Masyarakat' }}</div>
            </div>
        </div>

        @if ($admin)
            <div class="px-space-lg py-space-sm text-label-sm tracking-wider text-black uppercase">Menu Utama</div>
        @endif

        <nav class="flex flex-col px-space-md {{ $admin ? 'gap-1' : 'gap-space-xs' }}">
            @foreach ($menu as [$label, $icon, $url, $active])
                <a href="{{ $url }}" @if ($active) aria-current="page" @endif class="flex items-center text-label-lg transition-all {{ $link }} {{ $active ? $linkAktif : $linkBiasa }}">
                    <x-icon :name="$icon" class="text-[20px]" /> {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="{{ $admin ? 'border-t-[3px] border-black p-space-md' : 'px-space-md' }}">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center text-label-lg transition-all {{ $link }} border-black bg-[#ff6b6b] font-bold text-black shadow-sm hover:-translate-y-0.5">
                <x-icon name="logout" class="text-[20px]" /> {{ $admin ? 'Keluar Sistem' : 'Keluar' }}
            </button>
        </form>
    </div>
</aside>

<div class="{{ $admin ? 'lg:pl-72' : 'lg:pl-64' }}">
    <header class="no-print fixed top-0 right-0 left-0 z-40 flex h-16 items-center justify-between gap-space-md px-margin-mobile border-b-[3px] border-black bg-white md:px-margin {{ $admin ? 'lg:left-72' : 'lg:left-64' }}">
        <div class="flex items-center gap-space-lg">
            <button type="button" class="flex text-on-surface lg:hidden" data-sidebar-toggle aria-label="Buka menu"><x-icon name="menu" /></button>
            @if ($admin)
                <div class="hidden items-center gap-space-xs text-label-md text-on-surface-variant xl:flex">
                    <span>Sistem Informasi</span>
                    <x-icon name="chevron_right" class="text-[16px]" />
                    <span class="font-semibold text-primary">JalanKita Pidie</span>
                </div>
                <form method="GET" action="{{ route('admin.reports.index') }}" class="relative hidden items-center md:flex">
                    <x-icon name="search" class="pointer-events-none absolute left-3 text-[18px] text-outline" />
                    <input type="search" name="q" aria-label="Cari laporan" placeholder="Cari nomor laporan, judul, atau lokasi..." class="h-10 w-80 rounded-xl xl:w-96 pr-space-md pl-10 text-body-sm text-on-surface">
                </form>
            @else
                <div class="flex items-center gap-space-sm text-body-md text-on-surface-variant">
                    <x-icon name="home" class="text-[18px]" />
                    <span>/</span>
                    <span class="text-label-lg text-on-surface">Portal Warga</span>
                </div>
            @endif
        </div>

        @if ($admin)
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-space-sm border-l-[3px] border-black pl-space-md">
                @if ($foto = $user->avatarUrl())
                    <img src="{{ $foto }}" alt="Foto profil" class="h-9 w-9 rounded-full border-[3px] border-black object-cover">
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border-[3px] border-black bg-[#ff85e4] text-label-lg font-bold text-black uppercase">{{ mb_substr($user->name, 0, 1) }}</span>
                @endif
                <span class="hidden flex-col text-left sm:flex">
                    <span class="text-label-md text-on-surface">{{ $user->name }}</span>
                    <span class="text-label-sm text-on-surface-variant">Admin JalanKita</span>
                </span>
            </a>
        @else
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-space-sm">
                <div class="hidden text-right sm:block">
                    <div class="text-label-lg leading-tight text-on-surface">{{ $user->name }}</div>
                    <div class="text-body-sm text-on-surface-variant">Warga Kab. Pidie</div>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-full border-[3px] border-black bg-[#ff85e4] text-black">
                    <x-icon name="person" class="text-[18px]" />
                </div>
            </a>
        @endif
    </header>

    <main class="pt-16">
        <div class="mx-auto w-full max-w-[1520px] px-margin-mobile py-space-lg md:px-margin">
            <x-alerts />
            @yield('content')
        </div>
    </main>
</div>
@endsection