@extends('layouts.base')

@section('body')
<div class="flex min-h-screen flex-col">
    <header class="fixed top-0 z-50 w-full border-b-[3px] border-black bg-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-margin-mobile lg:px-margin">
            <a href="{{ route('home') }}" class="flex items-center gap-space-sm">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl border-[3px] border-black bg-primary-container text-black shadow-sm">
                    <x-icon name="alt_route" class="text-[22px]" />
                </div>
                <div class="flex flex-col">
                    <span class="flex items-center gap-1.5 font-headline-sm text-headline-sm font-bold tracking-tight text-black">JalanKita <span class="rounded-md border-2 border-black bg-[#ffd447] px-1.5 leading-5">Pidie</span></span>
                    <span class="hidden text-label-sm tracking-wider text-on-surface-variant uppercase sm:block">Kabupaten Pidie</span>
                </div>
            </a>
            <nav class="flex items-center gap-space-lg">
                <a href="{{ route('home') }}" class="border-b-4 border-primary-container text-label-lg font-bold text-black">Beranda</a>
                <a href="{{ route('home') }}#cara-melapor" class="hidden border-b-4 border-transparent text-label-lg font-bold text-black transition-colors hover:border-primary-container sm:inline-block">Cara Melapor</a>
            </nav>
            <a href="{{ route('login') }}" aria-label="Masuk" class="flex h-10 w-10 items-center justify-center rounded-full border-[3px] border-black bg-[#ff85e4] text-black shadow-sm transition-transform hover:-translate-y-0.5">
                <x-icon name="person" class="text-[20px]" />
            </a>
        </div>
    </header>

    <main class="flex w-full flex-1 flex-col pt-16">@yield('content')</main>

    <footer class="w-full border-t-[3px] border-black bg-[#ffd447]">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-space-md px-margin-mobile py-space-lg text-center md:flex-row md:text-left lg:px-margin">
            <div class="flex flex-col gap-space-xs">
                <p class="text-label-md font-bold text-black">© {{ now()->year }} JalanKita • Kabupaten Pidie, Aceh</p>
                <p class="text-body-sm text-black">Sistem Informasi Pelaporan dan Pemantauan Kerusakan Jalan dan Jembatan</p>
            </div>
            <p class="rounded-md border-2 border-black bg-primary-container px-2 py-1 text-label-sm text-black">Proyek akademik, bukan situs resmi instansi pemerintah</p>
        </div>
    </footer>
</div>
@endsection