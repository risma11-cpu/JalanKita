@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
@php
    $keunggulan = [
        ['engineering', 'Laporan Diverifikasi Admin', 'Setiap laporan diperiksa terlebih dahulu sebelum diproses.'],
        ['radar', 'Pelacakan Status Laporan', 'Pantau tahapan: menunggu verifikasi, diverifikasi, dalam proses, hingga selesai.'],
        ['verified_user', 'Laporan Bersifat Privat', 'Laporan dan foto hanya dapat dilihat oleh Anda dan admin.'],
    ];
    $input = 'h-12 w-full rounded-xl pl-11 text-body-md text-on-surface';
@endphp

<div class="mx-auto w-full max-w-7xl px-margin-mobile py-8 md:py-12 lg:px-margin">
    <div class="grid min-h-[640px] grid-cols-1 overflow-hidden rounded-3xl border-[3px] border-black bg-white shadow-xl lg:grid-cols-12">
        {{-- Panel kiri --}}
        <div class="relative flex flex-col justify-between overflow-hidden border-b-[3px] border-black bg-[#5ce1e6] p-8 text-black md:p-12 lg:col-span-6 lg:border-r-[3px] lg:border-b-0 lg:p-14">

            <div class="relative z-10 flex flex-col gap-space-lg">
                <div class="inline-flex items-center gap-2 self-start rounded-lg border-[3px] border-black bg-[#ffd447] px-3 py-1.5 shadow-sm">
                    <span class="h-2 w-2 animate-pulse rounded-full border border-black bg-[#ff6b6b]"></span>
                    <span class="text-label-sm font-semibold tracking-wide text-black uppercase">Pelaporan Warga • Kab. Pidie</span>
                </div>
                <div class="flex flex-col gap-2">
                    <h1 class="font-headline-lg text-headline-lg font-bold tracking-tight text-black">Pantau &amp; Laporkan Infrastruktur di Sekitar Anda</h1>
                    <p class="text-body-md leading-relaxed text-black">Sampaikan kerusakan jalan dan jembatan di sekitar Anda, lalu pantau perkembangannya dari akun Anda.</p>
                </div>
                <div class="mt-2 flex flex-col gap-4">
                    @foreach ($keunggulan as [$ikon, $judul, $teks])
                        <div class="flex items-start gap-3.5 rounded-xl border-[3px] border-black bg-white p-3.5 shadow-md">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border-2 border-black text-black {{ ['bg-primary-container', 'bg-[#ff85e4]', 'bg-[#ffd447]'][$loop->index % 3] }}">
                                <x-icon :name="$ikon" class="text-[20px]" />
                            </div>
                            <div class="flex flex-col">
                                <h3 class="font-headline-sm text-headline-sm text-black">{{ $judul }}</h3>
                                <p class="text-body-sm text-black">{{ $teks }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="relative z-10 mt-8 flex items-start gap-3 rounded-xl border-[3px] border-black bg-white p-4 shadow-sm">
                <x-icon name="info" class="text-[20px] text-black" />
                <p class="text-body-sm text-black">Status Selesai merupakan pencatatan administratif, bukan jaminan bahwa perbaikan fisik telah dilakukan.</p>
            </div>
        </div>

        {{-- Formulir --}}
        <div class="flex flex-col justify-between bg-white p-8 md:p-12 lg:col-span-6 lg:p-14">
            <div>
                <div class="mb-8 flex flex-col gap-1.5">
                    <div class="mb-1 inline-flex w-fit items-center gap-2 rounded-lg border-[3px] border-black bg-[#ff85e4] px-3 py-1 text-black shadow-sm">
                        <x-icon name="login" class="text-[20px]" />
                        <span class="text-label-md font-semibold tracking-wider uppercase">Masuk Akun</span>
                    </div>
                    <h2 class="font-headline-lg text-headline-lg font-bold text-on-surface">Masuk ke JalanKita</h2>
                    <p class="text-body-md text-on-surface-variant">Masukkan email dan kata sandi yang telah terdaftar untuk memantau atau membuat laporan baru.</p>
                </div>

                <x-alerts />

                <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                    @csrf
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-label-lg text-on-surface">Alamat Email <span class="text-error">*</span></label>
                        <div class="relative flex items-center">
                            <x-icon name="mail" class="pointer-events-none absolute left-3.5 text-[20px] text-on-surface-variant" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="contoh: nama@email.com" required autofocus autocomplete="email" class="{{ $input }} pr-4">
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="text-label-lg text-on-surface">Kata Sandi <span class="text-error">*</span></label>
                        <div class="relative flex items-center">
                            <x-icon name="lock" class="pointer-events-none absolute left-3.5 text-[20px] text-on-surface-variant" />
                            <input id="password" type="password" name="password" placeholder="Masukkan kata sandi akun Anda" required autocomplete="current-password" class="{{ $input }} pr-11">
                            <button type="button" data-toggle-password="#password" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-3.5 flex rounded p-0.5 text-on-surface-variant transition-colors hover:text-on-surface">
                                <x-icon name="visibility" class="text-[20px]" />
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <label class="flex cursor-pointer items-center gap-2 select-none">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 cursor-pointer accent-secondary">
                            <span class="text-body-sm text-on-surface-variant">Ingat saya di perangkat ini</span>
                        </label>
                        <button type="button" data-lupa-sandi aria-expanded="false" class="text-body-sm font-bold text-black underline underline-offset-2">Lupa kata sandi?</button>
                    </div>
                    <p data-lupa-info hidden class="rounded-lg border-2 border-black bg-[#fff6c9] p-3 text-body-sm text-on-surface-variant">Hubungi admin JalanKita untuk meminta kata sandi sementara, lalu ganti kata sandi Anda di menu Profil setelah masuk.</p>
                    <button type="submit" class="mt-2 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary-container text-label-lg text-on-primary">
                        <span>Masuk Sekarang</span>
                        <x-icon name="arrow_forward" class="text-[20px]" />
                    </button>
                </form>

                <div class="relative my-7">
                    <div class="h-[3px] w-full bg-black"></div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <span class="rounded-md border-2 border-black bg-[#ffd447] px-3 py-0.5 text-label-sm tracking-wider text-black uppercase">atau</span>
                    </div>
                </div>

                <div class="flex flex-col items-center justify-between gap-3 rounded-xl border-[3px] border-black bg-[#ffe3ec] p-4 text-center shadow-md sm:flex-row sm:text-left">
                    <div>
                        <p class="text-label-lg text-on-surface">Belum punya akun warga?</p>
                        <p class="text-body-sm text-on-surface-variant">Daftar gratis menggunakan email Anda.</p>
                    </div>
                    <a href="{{ route('register') }}" class="rounded-lg border-[3px] border-black bg-sky px-4 py-2 text-label-md font-bold whitespace-nowrap text-black shadow-sm transition-transform hover:-translate-y-0.5">Buat Akun Baru</a>
                </div>
            </div>

            <div class="mt-6 flex flex-col items-center justify-between gap-2 pt-8 text-label-sm text-on-surface-variant sm:flex-row">
                <div class="inline-flex items-center gap-1.5">
                    <x-icon name="lock" class="text-[16px] text-secondary" />
                    <span>Laporan Anda bersifat privat</span>
                </div>
                <span>Kabupaten Pidie</span>
            </div>
        </div>
    </div>
</div>
@endsection