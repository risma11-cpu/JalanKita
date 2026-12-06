@extends('layouts.dashboard')

@php
    $admin = $user->isAdmin();
    $judul = $admin ? 'Pengaturan Akun' : 'Profil Saya';
    $peran = $admin ? 'Admin JalanKita' : 'Warga Kab. Pidie';
    $foto = $user->avatarUrl();

    $rincian = [
        ['mail', 'Email', $user->email],
        ['call', 'No. WhatsApp', $user->phone ?: 'Belum diisi'],
        ['calendar_month', 'Terdaftar Sejak', $user->created_at?->translatedFormat('d F Y') ?? '-'],
    ];

    // [nama, label, tipe, ikon, nilai, autocomplete, panjang maksimal, wajib, lebar penuh]
    $dataAkun = [
        ['name', 'Nama Lengkap', 'text', 'person', old('name', $user->name), 'name', 100, true, true],
        ['email', 'Email', 'email', 'mail', old('email', $user->email), 'email', 255, true, false],
        ['phone', 'No. WhatsApp', 'tel', 'call', old('phone', $user->phone), 'tel', 20, ! $admin, false],
    ];
    $kataSandi = [
        ['current_password', 'Kata Sandi Saat Ini', 'password', 'lock', '', 'current-password', 255, true, true],
        ['password', 'Kata Sandi Baru', 'password', 'key', '', 'new-password', 255, true, false],
        ['password_confirmation', 'Ulangi Kata Sandi Baru', 'password', 'lock_reset', '', 'new-password', 255, true, false],
    ];

    $formulir = [
        [route('profile.update'), 'Data Akun', 'Nama dan kontak yang dipakai pada akun Anda.', 'manage_accounts', $dataAkun, 'Simpan Perubahan', 'save'],
        [route('profile.password'), 'Ganti Kata Sandi', 'Gunakan kata sandi yang tidak dipakai di tempat lain.', 'shield_lock', $kataSandi, 'Ganti Kata Sandi', 'lock_reset'],
    ];
@endphp

@section('title', $judul)

@section('content')
<div class="flex flex-col gap-space-md">
    <div>
        @if ($admin)
            <span class="mb-1 inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-2.5 py-0.5 text-label-sm font-semibold text-on-secondary-container">
                <span class="h-1.5 w-1.5 rounded-full bg-secondary"></span> Sistem Informasi Bina Marga &amp; Jembatan
            </span>
        @endif
        <h1 class="font-headline-lg text-headline-lg text-primary">{{ $judul }}</h1>
        <p class="text-body-md text-on-surface-variant">Kelola data diri dan keamanan akun JalanKita.</p>
    </div>

    <div class="grid grid-cols-1 items-start gap-space-md lg:grid-cols-12">
        {{-- Kartu identitas --}}
        <aside class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm lg:col-span-4">
            <div class="h-20 bg-gradient-to-br from-primary to-primary-container"></div>
            <div class="-mt-10 flex flex-col items-center px-space-md pb-space-md text-center">
                @if ($foto)
                    <img src="{{ $foto }}" alt="Foto profil" class="h-20 w-20 rounded-full border-4 border-surface-container-lowest bg-surface-container object-cover">
                @else
                    <span class="flex h-20 w-20 items-center justify-center rounded-full border-4 border-surface-container-lowest bg-secondary font-display text-headline-lg text-on-secondary uppercase">{{ mb_substr($user->name, 0, 1) }}</span>
                @endif
                <h2 class="mt-space-sm max-w-full text-headline-sm break-words text-on-surface">{{ $user->name }}</h2>
                <p class="text-body-sm text-on-surface-variant">{{ $peran }}</p>
                <span class="mt-space-sm inline-flex items-center gap-1 rounded-full bg-secondary-fixed px-2.5 py-1 text-label-sm text-on-secondary-container">
                    <x-icon name="verified_user" class="text-[14px]" /> Akun Aktif
                </span>

                {{-- Ganti foto profil: terkirim otomatis begitu berkas dipilih. --}}
                @if ($admin)
                    <div class="mt-space-md flex flex-wrap justify-center gap-space-sm">
                        <form method="POST" action="{{ route('admin.profile.photo.update') }}" enctype="multipart/form-data">
                            @csrf
                            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png" data-autosubmit class="peer sr-only">
                            <label for="avatar" class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-primary px-space-md text-label-md text-on-primary transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-secondary hover:bg-primary-container">
                                <x-icon name="photo_camera" class="text-[18px]" /> {{ $foto ? 'Ganti Foto' : 'Unggah Foto' }}
                            </label>
                        </form>

                        @if ($user->hasAvatar())
                            <form method="POST" action="{{ route('admin.profile.photo.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-surface-container px-space-md text-label-md text-error transition-colors hover:bg-error-container">
                                    <x-icon name="delete" class="text-[18px]" /> Hapus Foto
                                </button>
                            </form>
                        @endif
                    </div>
                    <p class="mt-1 text-label-sm text-on-surface-variant">JPG atau PNG, maksimal 5 MB.</p>
                    @if ($errors->has('avatar'))
                        <p class="text-body-sm text-error" role="alert">{{ $errors->first('avatar') }}</p>
                    @endif
                @endif

                <dl class="mt-space-md flex w-full flex-col gap-2 text-left">
                    @foreach ($rincian as [$ikon, $label, $nilai])
                        <div class="flex items-center gap-space-sm rounded-lg bg-surface-container-low p-2.5">
                            <x-icon :name="$ikon" class="text-[20px] text-secondary" />
                            <div class="min-w-0">
                                <dt class="text-label-sm text-on-surface-variant">{{ $label }}</dt>
                                <dd class="text-label-md break-all text-on-surface">{{ $nilai }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>
        </aside>

        {{-- Formulir data akun dan kata sandi --}}
        <div class="flex min-w-0 flex-col gap-space-md lg:col-span-8">
            @foreach ($formulir as [$tujuan, $namaForm, $keterangan, $ikonForm, $daftarKolom, $tombol, $ikonTombol])
                <form method="POST" action="{{ $tujuan }}" class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm md:p-space-lg">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center justify-between gap-space-sm border-b border-[#E5EAF0] pb-space-sm">
                        <div>
                            <h2 class="text-headline-sm text-on-surface">{{ $namaForm }}</h2>
                            <p class="text-body-sm text-on-surface-variant">{{ $keterangan }}</p>
                        </div>
                        <x-icon :name="$ikonForm" class="text-secondary" />
                    </div>

                    <div class="mt-space-md grid grid-cols-1 gap-space-md md:grid-cols-2">
                        @foreach ($daftarKolom as [$nama, $label, $tipe, $ikon, $nilai, $isiOtomatis, $maksimal, $wajib, $penuh])
                            <div class="flex min-w-0 flex-col gap-1 {{ $penuh ? 'md:col-span-2' : '' }}">
                                <label for="{{ $nama }}" class="text-label-md text-primary">
                                    {{ $label }}
                                    @if ($wajib)
                                        <span class="text-error">*</span>
                                    @else
                                        <span class="font-normal text-outline">(opsional)</span>
                                    @endif
                                </label>
                                <div class="relative flex items-center">
                                    <x-icon :name="$ikon" class="pointer-events-none absolute left-3 text-[18px] text-outline" />
                                    <input id="{{ $nama }}" type="{{ $tipe }}" name="{{ $nama }}" value="{{ $nilai }}" autocomplete="{{ $isiOtomatis }}" maxlength="{{ $maksimal }}" @required($wajib) @if ($errors->has($nama)) aria-invalid="true" aria-describedby="galat-{{ $nama }}" @endif
                                           class="h-11 w-full rounded-lg bg-surface-container-low pl-10 text-body-md text-on-surface transition-all focus:ring-2 focus:ring-secondary focus:outline-none aria-invalid:ring-2 aria-invalid:ring-error {{ $tipe === 'password' ? 'pr-11' : 'pr-3' }}">
                                    @if ($tipe === 'password')
                                        <button type="button" data-toggle-password="#{{ $nama }}" aria-label="Tampilkan {{ $label }}" class="absolute right-2 flex h-8 w-8 items-center justify-center text-on-surface-variant transition-colors hover:text-primary">
                                            <x-icon name="visibility" class="text-[18px]" />
                                        </button>
                                    @endif
                                </div>
                                @if ($errors->has($nama))
                                    <p id="galat-{{ $nama }}" class="text-body-sm text-error">{{ $errors->first($nama) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-space-md flex flex-col gap-space-sm sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-space-xs text-label-sm text-on-surface-variant">
                            @if ($ikonForm === 'shield_lock')
                                <x-icon name="info" class="text-[16px] text-secondary" />
                                @foreach (['Min. 8 karakter', 'Huruf besar & kecil', 'Angka'] as $syarat)
                                    <span class="rounded bg-surface-container-low px-2 py-1">{{ $syarat }}</span>
                                @endforeach
                            @else
                                <span><span class="text-error">*</span> Wajib diisi. Email ditulis dengan huruf kecil.</span>
                            @endif
                        </div>
                        <button type="submit" class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-space-lg text-label-lg text-on-primary shadow-sm transition-all hover:bg-primary-container">
                            <x-icon :name="$ikonTombol" class="text-[18px]" /> {{ $tombol }}
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection