@extends('layouts.base')

@section('body')
<header class="fixed top-0 left-0 z-[1100] w-full border-b-[3px] border-black bg-white">
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-margin-mobile md:px-margin">
        <a href="{{ route('home') }}" class="flex items-center gap-space-sm">
            <div class="flex size-11 items-center justify-center rounded-xl border-[3px] border-black bg-primary-container text-black shadow-sm">
                <x-icon name="alt_route" />
            </div>
            <div class="flex flex-col">
                <div class="flex items-center gap-1.5">
                    <span class="font-headline-sm text-headline-sm font-bold text-black">JalanKita</span>
                    <span class="rounded-md border-2 border-black bg-[#ffd447] px-1.5 py-0.5 text-[10px] leading-none font-bold text-black">PIDIE</span>
                </div>
                <span class="hidden text-label-sm text-on-surface-variant sm:block">Pelaporan Jalan &amp; Jembatan</span>
            </div>
        </a>

        <nav class="hidden items-center gap-space-lg md:flex">
            <a href="{{ route('home') }}" class="border-b-4 border-primary-container text-label-lg font-bold text-black">Beranda</a>
            <a href="{{ route('home') }}#cara-melapor" class="border-b-4 border-transparent text-label-lg font-bold text-black transition-colors hover:border-primary-container">Cara Melapor</a>
            <a href="{{ route('home') }}#tentang" class="border-b-4 border-transparent text-label-lg font-bold text-black transition-colors hover:border-primary-container">Tentang</a>
        </nav>

        <div class="flex items-center gap-space-sm">
            @guest
                <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-xl border-[3px] border-black bg-white px-space-md text-label-lg font-bold text-black shadow-sm transition-transform hover:-translate-y-0.5">Masuk</a>
            @endguest
            <a href="{{ route('warga.reports.create') }}" class="hidden h-10 items-center gap-1.5 rounded-xl bg-primary-container px-space-md text-label-lg text-on-primary sm:inline-flex">
                <x-icon name="campaign" class="text-[18px]" /> Lapor Cepat
            </a>
            <a href="{{ route('dashboard') }}" aria-label="Akun saya" class="ml-space-xs flex size-10 items-center justify-center rounded-full border-[3px] border-black bg-[#ff85e4] text-black shadow-sm transition-transform hover:-translate-y-0.5">
                <x-icon name="person" class="text-[20px]" />
            </a>
        </div>
    </div>
</header>

<main class="w-full pt-20">@yield('content')</main>

<footer id="tentang" class="w-full border-t-[3px] border-black bg-[#ffd447]">
    <div class="mx-auto max-w-7xl px-margin-mobile py-space-xl md:px-margin">
        <div class="mb-space-xl grid grid-cols-1 gap-space-lg md:grid-cols-12">
            <div class="space-y-space-sm md:col-span-5">
                <div class="flex items-center gap-space-sm">
                    <div class="flex size-10 items-center justify-center rounded-xl border-[3px] border-black bg-white text-black shadow-sm">
                        <x-icon name="account_balance" class="text-[20px]" />
                    </div>
                    <div>
                        <span class="font-headline-sm text-headline-sm font-bold text-black">JalanKita Pidie</span>
                        <p class="text-body-sm text-black">Sistem Informasi Pelaporan &amp; Pemantauan Jalan dan Jembatan</p>
                    </div>
                </div>
                <p class="max-w-md text-body-md text-black">Media pelaporan kerusakan jalan dan jembatan di Kabupaten Pidie yang dapat dipantau oleh pelapor.</p>
                <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-black bg-white px-space-sm py-space-xs text-label-sm font-bold text-black">
                    <x-icon name="verified_user" class="text-[16px]" /> Laporan bersifat privat
                </span>
            </div>

            <div class="space-y-space-xs md:col-span-3">
                <h4 class="font-headline-sm text-headline-sm text-black">Layanan</h4>
                <ul class="space-y-space-xs text-body-md font-medium text-black">
                    <li><a class="underline-offset-4 hover:underline" href="{{ route('warga.reports.create') }}">Formulir Laporan</a></li>
                    <li><a class="underline-offset-4 hover:underline" href="{{ route('home') }}#cara-melapor">Cara Melapor</a></li>
                    <li><a class="underline-offset-4 hover:underline" href="{{ route('home') }}#kategori">Kategori Kerusakan</a></li>
                </ul>
            </div>

            <div class="space-y-space-xs md:col-span-4">
                <h4 class="font-headline-sm text-headline-sm text-black">Tentang Proyek</h4>
                <p class="text-body-sm text-black">Proyek akademik, bukan situs resmi instansi pemerintah. Status Selesai merupakan pencatatan administratif, bukan jaminan perbaikan fisik.</p>
            </div>
        </div>
        <p class="border-t-[3px] border-black pt-space-md text-body-sm font-medium text-black">© {{ now()->year }} JalanKita · Kabupaten Pidie, Aceh</p>
    </div>
</footer>
@endsection