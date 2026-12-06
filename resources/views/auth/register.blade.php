@extends('layouts.auth')
@section('title', 'Daftar')

@section('content')
@php
    $tahapan = [
        ['Isi Formulir Akun', 'Masukkan nama, email, dan nomor telepon yang aktif.'],
        ['Kirim Laporan Kerusakan', 'Unggah foto, tandai lokasi pada peta, dan jelaskan kondisinya.'],
        ['Pantau Status Laporan', 'Lihat hasil verifikasi dan catatan tindak lanjut di akun Anda.'],
    ];
    $fitur = [
        ['history_edu', 'Riwayat Status', 'Perubahan tercatat'],
        ['published_with_changes', 'Status Laporan', 'Pantau dari akun'],
        ['pin_drop', 'Titik Lokasi', 'Ditandai di peta'],
    ];
    $kolom = [
        // nama, label, tipe, ikon, contoh, autocomplete, lebar penuh
        ['name', 'Nama Lengkap', 'text', 'badge', 'Contoh: Bahrul Walidin', 'name', true],
        ['email', 'Alamat Email', 'email', 'mail', 'nama@email.com', 'email', false],
        ['phone', 'No. Telepon', 'tel', 'call', '0812-xxxx-xxxx', 'tel', false],
        ['password', 'Kata Sandi', 'password', 'lock', 'Minimal 8 karakter', 'new-password', false],
        ['password_confirmation', 'Konfirmasi Sandi', 'password', 'lock_reset', 'Ketik ulang kata sandi', 'new-password', false],
    ];
@endphp

<div class="mx-auto w-full max-w-7xl px-margin-mobile py-space-xl lg:px-margin">
    <div class="mb-space-lg flex items-center gap-space-sm text-label-md text-on-surface-variant">
        <a href="{{ route('home') }}" class="flex items-center gap-space-xs transition-colors hover:underline">
            <x-icon name="home" class="text-[16px]" /> Beranda
        </a>
        <span class="text-outline-variant">/</span>
        <span class="font-semibold text-primary">Pendaftaran Akun Warga</span>
    </div>

    <div class="grid grid-cols-1 items-start gap-space-xl lg:grid-cols-12">
        {{-- Kolom informasi --}}
        <div class="flex flex-col gap-space-lg lg:col-span-5">
            <div class="relative overflow-hidden rounded-2xl border-[3px] border-black bg-[#5ce1e6] p-space-lg shadow-md">
                <div class="relative mb-space-md inline-flex w-fit items-center gap-space-xs rounded-lg border-[3px] border-black bg-[#ffd447] px-space-sm py-space-xs text-label-sm text-black shadow-sm">
                    <x-icon name="how_to_reg" class="text-[14px]" />
                    <span>Registrasi Warga Pidie</span>
                </div>
                <h2 class="relative mb-space-sm font-headline-lg text-headline-lg leading-tight tracking-tight text-primary">Bergabung Mewujudkan Pidie Bebas Jalan &amp; Jembatan Rusak</h2>
                <p class="relative text-body-md text-on-surface-variant">Buat akun untuk melaporkan kerusakan jalan dan jembatan di Kabupaten Pidie, lalu pantau perkembangannya.</p>
            </div>

            <div class="flex flex-col gap-space-md rounded-2xl border-[3px] border-black bg-white p-space-lg shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-label-lg tracking-wider text-primary uppercase">Tahapan Partisipasi</span>
                    <span class="rounded-md border-2 border-black bg-[#ff85e4] px-space-sm py-space-xs text-label-sm text-black">3 Langkah</span>
                </div>
                <div class="mt-space-xs space-y-space-md">
                    @foreach ($tahapan as [$judul, $teks])
                        <div class="flex items-start gap-space-md">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-headline-sm text-headline-sm border-2 border-black text-black {{ ['bg-primary-container','bg-[#ffd447]','bg-[#ff85e4]'][$loop->index % 3] }}">{{ $loop->iteration }}</div>
                            <div class="flex min-w-0 flex-col">
                                <span class="font-headline-sm text-headline-sm text-primary">{{ $judul }}</span>
                                <span class="text-body-sm text-on-surface-variant">{{ $teks }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-3 gap-space-sm">
                @foreach ($fitur as [$ikon, $judul, $teks])
                    <div class="flex flex-col items-center justify-center gap-space-xs rounded-xl border-[3px] border-black bg-white p-space-md text-center shadow-sm">
                        <x-icon :name="$ikon" class="text-[24px] text-black" />
                        <span class="text-label-sm font-bold text-primary">{{ $judul }}</span>
                        <span class="text-[11px] leading-3 text-on-surface-variant">{{ $teks }}</span>
                    </div>
                @endforeach
            </div>

            <div class="flex items-start gap-space-md rounded-xl border-[3px] border-black bg-[#fff6c9] p-space-md shadow-sm">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border-2 border-black bg-white text-primary">
                    <x-icon name="shield_person" class="text-[20px]" />
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="text-label-md text-primary">Kerahasiaan &amp; Perlindungan Data Pribadi</span>
                    <p class="text-body-sm text-on-surface-variant">Data akun dan nomor kontak Anda hanya digunakan untuk pengelolaan laporan dan tidak ditampilkan kepada umum.</p>
                </div>
            </div>

            <div class="relative h-40 overflow-hidden rounded-2xl border-[3px] border-black bg-surface-container shadow-md">
                @if (file_exists(public_path('images/survei.jpg')))
                    <img src="{{ asset('images/survei.jpg') }}" alt="Pengukuran jalan di lapangan" class="h-full w-full object-cover">
                @endif
                <div class="absolute inset-0 flex items-end bg-gradient-to-t from-primary/80 via-primary/30 to-transparent p-space-md">
                    <div class="flex items-center gap-space-sm text-on-primary">
                        <x-icon name="engineering" class="text-[18px]" />
                        <span class="text-label-sm">Pelaporan untuk seluruh kecamatan di Kabupaten Pidie</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Formulir --}}
        <div class="lg:col-span-7">
            <div class="flex flex-col gap-space-lg rounded-2xl border-[3px] border-black bg-white p-space-lg shadow-lg lg:p-space-xl">
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between gap-space-sm">
                        <h1 class="font-headline-lg text-headline-lg text-primary">Buat Akun Warga Baru</h1>
                        <span class="shrink-0 rounded-md border-2 border-black bg-primary-container px-space-sm py-space-xs text-label-sm font-semibold text-black">Gratis</span>
                    </div>
                    <p class="text-body-md text-on-surface-variant">Lengkapi data di bawah ini untuk mulai berpartisipasi menyampaikan laporan kerusakan jalan dan jembatan.</p>
                </div>

                <x-alerts />

                <form method="POST" action="{{ route('register.store') }}" class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    @csrf
                    @foreach ($kolom as [$nama, $label, $tipe, $ikon, $contoh, $isiOtomatis, $penuh])
                        <div class="flex flex-col gap-space-xs {{ $penuh ? 'md:col-span-2' : '' }}">
                            <label for="{{ $nama }}" class="text-label-lg text-primary">{{ $label }} <span class="text-error">*</span></label>
                            <div class="relative flex items-center">
                                <x-icon :name="$ikon" class="pointer-events-none absolute left-space-md text-[20px] text-on-surface-variant" />
                                <input id="{{ $nama }}" type="{{ $tipe }}" name="{{ $nama }}" value="{{ $tipe === 'password' ? '' : old($nama) }}" placeholder="{{ $contoh }}" autocomplete="{{ $isiOtomatis }}" required class="h-12 w-full rounded-xl pl-11 text-body-md text-on-surface {{ $tipe === 'password' ? 'pr-11' : 'pr-space-md' }}">
                                @if ($tipe === 'password')
                                    <button type="button" data-toggle-password="#{{ $nama }}" aria-label="Tampilkan {{ $label }}" class="absolute right-space-sm flex h-8 w-8 items-center justify-center text-on-surface-variant transition-colors hover:text-primary">
                                        <x-icon name="visibility" class="text-[18px]" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    <div class="flex flex-wrap items-center gap-space-xs rounded-lg border-2 border-black bg-[#fff6c9] p-space-sm text-label-sm text-on-surface-variant md:col-span-2">
                        <span class="mr-space-xs flex items-center gap-space-xs font-medium text-primary">
                            <x-icon name="info" class="text-[16px] text-secondary" /> Syarat Keamanan:
                        </span>
                        @foreach (['Min. 8 karakter', 'Huruf besar & kecil', 'Angka'] as $syarat)
                            <span class="rounded border-2 border-black bg-white px-space-xs py-0.5">{{ $syarat }}</span>
                        @endforeach
                    </div>

                    <div class="mt-space-xs flex items-start gap-space-sm rounded-lg border-2 border-black bg-[#ffe3ec] p-space-md md:col-span-2">
                        <input id="terms" type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-1 h-4 w-4 shrink-0 cursor-pointer accent-primary">
                        <label for="terms" class="cursor-pointer text-body-sm text-on-surface select-none">Saya menyetujui data akun dan laporan saya diproses oleh admin JalanKita Kabupaten Pidie dalam rangka pengelolaan laporan jalan dan jembatan.</label>
                    </div>

                    <button type="submit" class="mt-space-sm flex h-12 w-full items-center justify-center gap-space-sm rounded-xl bg-primary-container font-headline-sm text-headline-sm text-on-primary md:col-span-2">
                        <span>Daftar Akun Baru</span>
                        <x-icon name="person_add" class="text-[20px]" />
                    </button>
                </form>

                <div class="flex flex-col items-center justify-center gap-space-sm pt-space-xs text-center">
                    <p class="text-body-md text-on-surface-variant">
                        Sudah memiliki akun warga?
                        <a href="{{ route('login') }}" class="ml-1 font-bold text-black underline">Masuk di sini</a>
                    </p>
                    <div class="my-space-xs h-[3px] w-full bg-black"></div>
                    <div class="flex items-center gap-space-xs text-label-sm text-on-surface-variant">
                        <x-icon name="verified" class="text-[16px] text-secondary" />
                        <span>Layanan gratis • Laporan hanya dapat dilihat pelapor dan admin</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection