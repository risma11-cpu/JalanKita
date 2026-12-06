@extends('layouts.public')

@section('content')
@php
    $wrap = 'mx-auto max-w-7xl px-margin-mobile md:px-margin';

    $ringkasan = [
        ['task_alt', 'bg-[#5ce1e6]', '2 Objek', 'Kerusakan Jalan dan Jembatan'],
        ['location_city', 'bg-[#ffd447]', '23', 'Kecamatan di Kabupaten Pidie'],
        ['lock', 'bg-[#ff85e4]', 'Privat', 'Laporan hanya untuk pelapor dan admin'],
    ];

    $langkah = [
        ['verified_user', 'Masuk ke JalanKita', 'Buat akun baru atau masuk dengan email dan kata sandi Anda.', 'lock', 'Akun Pribadi'],
        ['add_a_photo', 'Isi Laporan', 'Pilih jenis kerusakan jalan atau jembatan, tulis deskripsi kondisi faktual, serta unggah foto kondisi nyata di lokasi.', 'photo_camera', 'Unggah Bukti Lapangan'],
        ['pin_drop', 'Tentukan Lokasi', 'Tentukan titik lokasi kerusakan secara presisi melalui peta interaktif digital atau deteksi koordinat GPS otomatis perangkat Anda.', 'my_location', 'Presisi Geospasial'],
        ['published_with_changes', 'Pantau Laporan', 'Pantau status verifikasi dan catatan tindak lanjut langsung di akun pribadi Anda.', 'update', 'Riwayat Status'],
    ];

    $kategori = [
        [
            'judul' => 'Kerusakan Jalan', 'nomor' => '01', 'ikon' => 'edit_road',
            'warnaIkon' => 'bg-primary-container text-black', 'glow' => '',
            'ringkas' => 'Jalan Berlubang, Retak Struktural, Amblas, atau Permukaan Aspal Terkelupas.',
            'uraian' => 'Laporkan kerusakan pada jalan kabupaten, poros kecamatan, hingga jalan penghubung desa yang mengganggu kenyamanan dan keamanan berkendara.',
            'kasus' => ['Lubang Jalan >15 cm', 'Amblas Bahu Jalan', 'Aspal Mengelupas & Bergelombang', 'Retak Buaya / Ambles'],
            'foto' => 'images/jalan.jpg', 'ikonFoto' => 'check_circle', 'aksi' => 'Laporkan Jalan Rusak',
            'hover' => 'hover:-translate-y-0.5',
        ],
        [
            'judul' => 'Kerusakan Jembatan', 'nomor' => '02', 'ikon' => 'carpenter',
            'warnaIkon' => 'bg-sky text-black', 'glow' => '',
            'ringkas' => 'Kerusakan Struktur Girder, Oprit Jembatan Amblas, Kerusakan Lantai, atau Pagar Pengaman Rusak.',
            'uraian' => 'Laporkan kerusakan jembatan penghubung lintas sungai dan irigasi di Pidie sebelum akses warga terputus atau membahayakan.',
            'kasus' => ['Oprit Jembatan Turun & Retak', 'Pagar Pengaman Patah / Hilang', 'Retak Abutmen / Pondasi', 'Lantai Jembatan Berlubang'],
            'foto' => 'images/jembatan.jpg', 'ikonFoto' => 'verified', 'aksi' => 'Laporkan Jembatan Rusak',
            'hover' => 'hover:-translate-y-0.5',
        ],
    ];

    $titik = ['bg-error', 'bg-on-tertiary-container', 'bg-secondary', 'bg-primary-container'];
    $warnaLangkah = ['bg-[#ff85e4]', 'bg-[#ffb84d]', 'bg-[#5ce1e6]', 'bg-primary-container'];
@endphp

<div class="flex w-full flex-col">
    {{-- HERO --}}
    <section class="relative w-full overflow-hidden border-b-[3px] border-black bg-[#fffce0]">

        <div class="{{ $wrap }} relative z-10 py-space-xl lg:py-24">
            <div class="grid grid-cols-1 items-center gap-space-xl lg:grid-cols-12">
                <div class="flex flex-col items-start lg:col-span-7">
                    <div class="mb-space-md inline-flex items-center gap-2 rounded-lg border-[3px] border-black bg-sky px-space-sm py-1.5 shadow-sm">
                        <span class="h-2.5 w-2.5 animate-ping rounded-full bg-error"></span>
                        <span class="-ml-4 h-2.5 w-2.5 rounded-full border border-black bg-error"></span>
                        <span class="text-label-sm font-semibold tracking-wide text-black uppercase">Pelaporan Warga • Kabupaten Pidie</span>
                    </div>

                    <h1 class="mb-space-sm font-headline-xl text-headline-xl font-extrabold tracking-tight text-black">
                        Selamat Datang di <span class="underline decoration-primary-container decoration-[8px] underline-offset-4">JalanKita!</span>
                    </h1>
                    <p class="mb-space-lg max-w-2xl text-body-lg leading-relaxed text-on-surface-variant">
                        Yuk, bersama kita wujudkan jalan dan jembatan yang lebih baik. Temukan kerusakan di sekitar Anda? Laporkan melalui JalanKita agar dapat diperiksa dan dipantau perkembangannya.
                    </p>

                    <div class="mb-space-lg flex w-full flex-col items-stretch gap-space-md sm:w-auto sm:flex-row sm:items-center">
                        <a href="{{ route('warga.reports.create') }}" class="group inline-flex h-13 items-center justify-center gap-2.5 rounded-xl bg-primary-container px-8 text-label-lg font-bold text-on-primary">
                            <x-icon name="campaign" class="text-[20px] text-black transition-transform group-hover:scale-110" />
                            <span>Laporkan Kerusakan</span>
                            <x-icon name="arrow_forward" class="text-[18px] text-black transition-transform group-hover:translate-x-1" />
                        </a>
                        <a href="#cara-melapor" class="inline-flex h-13 items-center justify-center gap-2 rounded-xl border-[3px] border-black bg-white px-7 text-label-lg font-bold text-black shadow-md transition-transform duration-200 hover:-translate-y-0.5">
                            <x-icon name="help_outline" class="text-[20px]" />
                            <span>Pelajari Cara Melapor</span>
                        </a>
                    </div>

                    <div class="inline-flex max-w-xl items-center gap-3 rounded-xl border-[3px] border-black bg-white p-3.5 shadow-md">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-black bg-[#ff85e4] text-black">
                            <x-icon name="shield_person" class="text-[20px]" />
                        </div>
                        <p class="text-body-sm leading-snug text-on-surface-variant">
                            <strong class="font-semibold text-black">Jaminan Privasi:</strong> Laporan dan foto Anda hanya dapat dilihat oleh Anda dan admin, tidak ditampilkan kepada umum.
                        </p>
                    </div>
                </div>

                {{-- Ilustrasi + dua badge melayang --}}
                <div class="relative flex items-center justify-center lg:col-span-5">
                                        <div class="absolute top-2 left-0 z-20 animate-gentle-float sm:-left-4">
                        <div class="flex items-center gap-2.5 rounded-xl border-[3px] border-black bg-white px-3.5 py-2 shadow-md">
                            <div class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-black bg-sky text-black">
                                <x-icon name="schedule" class="text-[16px]" />
                            </div>
                            <div class="flex flex-col">
                                <span class="text-label-sm font-bold text-black">Lapor Kapan Saja</span>
                                <span class="text-[10px] leading-none text-on-surface-variant">Kabupaten Pidie</span>
                            </div>
                        </div>
                    </div>

                    <div class="absolute right-0 bottom-6 z-20 animate-gentle-float sm:-right-4" style="animation-delay: -2s;">
                        <div class="flex items-center gap-2.5 rounded-xl border-[3px] border-black bg-white px-3.5 py-2 shadow-md">
                            <div class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-black bg-[#ffd447] text-black">
                                <x-icon name="verified" class="text-[16px]" />
                            </div>
                            <div class="flex flex-col">
                                <span class="text-label-sm font-bold text-black">Laporan Privat</span>
                                <span class="text-[10px] leading-none text-on-surface-variant">Hanya Anda &amp; admin</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative z-10 w-full overflow-hidden rounded-2xl border-[3px] border-black bg-[#6dd9ee] shadow-xl select-none">
                        @php $sigli = collect(['sigli.jpg', 'sigli.png'])->first(fn ($f) => file_exists(public_path('images/'.$f))); @endphp
                        @if ($sigli)
                            <img src="{{ asset('images/'.$sigli) }}" alt="Ilustrasi Tugu Sigli, Kabupaten Pidie" class="block h-auto w-full">
                        @else
                            <div class="mx-auto w-full max-w-sm p-4">@includeIf('partials.maskot')</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- TIGA KARTU RINGKASAN --}}
    <section class="w-full border-b-[3px] border-black bg-white py-space-lg">
        <div class="{{ $wrap }} grid grid-cols-1 gap-space-md md:grid-cols-3">
            @foreach ($ringkasan as [$ikon, $warna, $angka, $teks])
                <div data-reveal style="--d: {{ $loop->index * 120 }}ms" class="flex items-center gap-space-md rounded-xl border-[3px] border-black p-space-md shadow-md {{ $warna }}">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border-[3px] border-black bg-white text-black">
                        <x-icon :name="$ikon" class="text-[28px]" />
                    </div>
                    <div>
                        <div class="font-headline-lg text-headline-lg font-bold tracking-tight text-black">{{ $angka }}</div>
                        <p class="text-body-sm font-medium text-black">{{ $teks }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4 LANGKAH --}}
    <section id="cara-melapor" class="w-full scroll-mt-20 bg-surface py-space-xl lg:py-24">
        <div class="{{ $wrap }}">
            <div data-reveal class="mx-auto mb-space-xl flex max-w-3xl flex-col items-center text-center">
                <span class="mb-space-xs rounded-lg border-[3px] border-black bg-[#ffd447] px-3 py-1 text-label-sm font-bold tracking-wider text-black uppercase shadow-sm">Alur Mudah &amp; Cepat</span>
                <h2 class="mb-space-sm font-headline-xl text-headline-xl text-black">4 Langkah Mudah Melaporkan Kerusakan</h2>
                <p class="text-body-md text-on-surface-variant">Partisipasi aktif Anda membantu percepatan perbaikan infrastruktur publik di Pidie. Ikuti langkah sederhana berikut:</p>
            </div>

            <div class="grid grid-cols-1 gap-space-md md:grid-cols-2 lg:grid-cols-4">
                @foreach ($langkah as [$ikon, $judul, $teks, $ikonKecil, $label])
                    <div data-reveal style="--d: {{ $loop->index * 140 }}ms" class="group flex flex-col rounded-2xl border-[3px] border-black p-space-lg shadow-md transition-transform duration-200 hover:-translate-y-1 {{ $warnaLangkah[$loop->index] }}">
                        <div class="mb-space-md flex items-center justify-between">
                            <div class="flex h-14 w-14 items-center justify-center rounded-xl border-[3px] border-black bg-white text-black">
                                <x-icon :name="$ikon" class="text-[28px]" />
                            </div>
                            <span class="font-headline-lg text-headline-lg font-extrabold text-black/30">0{{ $loop->iteration }}</span>
                        </div>
                        <h3 class="mb-space-xs font-headline-sm text-headline-sm font-bold text-black">{{ $judul }}</h3>
                        <p class="text-body-md leading-relaxed text-black">{{ $teks }}</p>
                        <div class="mt-space-md flex items-center gap-1.5 pt-space-sm text-label-sm font-semibold text-black">
                            <x-icon :name="$ikonKecil" class="text-[16px]" />
                            <span>{{ $label }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div data-reveal class="mt-space-xl flex flex-col items-center justify-between gap-space-md rounded-2xl border-[3px] border-black bg-[#fff6c9] p-space-lg shadow-md sm:flex-row">
                <div class="flex items-center gap-space-md">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 border-black bg-sky text-black">
                        <x-icon name="info" class="text-[22px]" />
                    </div>
                    <p class="text-body-md text-on-surface">Belum pernah melapor sebelumnya? <strong class="font-semibold text-black">Buat akun</strong> terlebih dahulu untuk mengirim laporan.</p>
                </div>
                <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-primary-container px-5 py-2.5 text-label-md text-on-primary">
                    <span>Daftar Akun Baru</span>
                    <x-icon name="arrow_forward" class="text-[16px]" />
                </a>
            </div>
        </div>
    </section>

    {{-- KATEGORI --}}
    <section id="kategori" class="w-full scroll-mt-20 border-y-[3px] border-black bg-white py-space-xl lg:py-24">
        <div class="{{ $wrap }}">
            <div data-reveal class="mx-auto mb-space-xl flex max-w-3xl flex-col items-center text-center">
                <span class="mb-space-xs rounded-lg border-[3px] border-black bg-[#ff85e4] px-3 py-1 text-label-sm font-bold tracking-wider text-black uppercase shadow-sm">Fokus Pelaporan</span>
                <h2 class="mb-space-sm font-headline-xl text-headline-xl text-black">Kategori Kerusakan Yang Ditangani</h2>
                <p class="text-body-md text-on-surface-variant">JalanKita khusus menerima laporan untuk dua pilar mobilitas utama di seluruh wilayah Kabupaten Pidie.</p>
            </div>

            <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                @foreach ($kategori as $k)
                    <div data-reveal style="--d: {{ $loop->index * 160 }}ms" class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border-[3px] border-black bg-[#fff6c9] p-space-lg shadow-lg lg:p-space-xl">
                        <div class="relative">
                            <div class="mb-space-md flex items-center justify-between">
                                <div class="flex h-14 w-14 items-center justify-center rounded-2xl border-[3px] border-black shadow-md {{ $k['warnaIkon'] }}">
                                    <x-icon :name="$k['ikon']" class="text-[32px]" />
                                </div>
                                <span class="rounded-md border-2 border-black bg-white px-3 py-1 text-label-sm font-semibold text-black">Kategori {{ $k['nomor'] }}</span>
                            </div>

                            <h3 class="mb-space-xs font-headline-lg text-headline-lg font-bold text-black">{{ $k['judul'] }}</h3>
                            <p class="mb-space-sm text-body-lg font-bold text-black">{{ $k['ringkas'] }}</p>
                            <p class="mb-space-lg text-body-md leading-relaxed text-black">{{ $k['uraian'] }}</p>

                            <div class="mb-space-lg space-y-space-xs">
                                <span class="block text-label-sm font-semibold tracking-wider text-on-surface-variant uppercase">Contoh Kasus Sering Dilaporkan:</span>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    @foreach ($k['kasus'] as $kasus)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-black bg-white px-3 py-1.5 text-label-md font-medium text-black">
                                            <span class="h-2 w-2 rounded-full border border-black {{ $titik[$loop->index] }}"></span>
                                            {{ $kasus }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="relative mb-space-md h-48 w-full overflow-hidden rounded-2xl border-[3px] border-black sm:h-56">
                                @if (file_exists(public_path($k['foto'])))
                                    <img src="{{ asset($k['foto']) }}" alt="{{ $k['judul'] }}" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                                @else
                                    <div class="h-full w-full bg-gradient-to-br from-secondary to-primary-container"></div>
                                @endif
                                <div class="absolute inset-0 flex items-end bg-gradient-to-t from-primary/80 via-primary/20 to-transparent p-4">
                                    <span class="flex items-center gap-1.5 text-label-sm font-medium text-white">
                                        <x-icon :name="$k['ikonFoto']" class="text-[16px] text-[#ffd447]" />
                                        {{ $k['judul'] }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('warga.reports.create') }}" class="relative inline-flex w-full items-center justify-between rounded-xl border-[3px] border-black bg-primary-container p-space-md text-label-lg font-bold text-black shadow-md transition-transform duration-200 {{ $k['hover'] }}">
                            <span>{{ $k['aksi'] }}</span>
                            <x-icon name="arrow_forward" class="text-[20px]" />
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- BANNER AJAKAN --}}
    <section class="w-full py-space-xl lg:py-24">
        <div class="{{ $wrap }}">
            <div data-reveal class="relative overflow-hidden rounded-3xl border-[3px] border-black bg-[#5ce1e6] p-space-lg text-black shadow-xl md:p-space-xl lg:p-16">

                <div class="relative z-10 grid grid-cols-1 items-center gap-space-lg lg:grid-cols-12">
                    <div class="flex flex-col items-start lg:col-span-8">
                        <span class="mb-space-sm inline-flex items-center gap-2 rounded-lg border-[3px] border-black bg-[#ffd447] px-3 py-1 text-label-sm font-semibold tracking-wider text-black uppercase shadow-sm">
                            <x-icon name="campaign" class="text-[16px] text-black" />
                            Aksi Nyata Bersama Warga
                        </span>
                        <h2 class="mb-space-xs font-headline-xl text-headline-xl tracking-tight text-black">Melihat kerusakan jalan atau jembatan di sekitar Anda?</h2>
                        <p class="mb-space-md font-headline-md text-headline-md font-medium text-black">Jangan hanya dilewati. Mari laporkan melalui JalanKita.</p>
                        <p class="mb-space-lg max-w-xl text-body-md leading-relaxed text-black">Setiap laporan diperiksa oleh admin, dan perkembangannya dapat Anda pantau.</p>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-label-sm font-semibold text-black">
                            <div class="flex items-center gap-1.5"><x-icon name="fact_check" class="text-[18px] text-black" /><span>Diverifikasi oleh admin</span></div>
                            <span class="hidden text-black sm:inline">•</span>
                            <div class="flex items-center gap-1.5"><x-icon name="shield" class="text-[18px] text-black" /><span>Laporan bersifat privat</span></div>
                        </div>
                    </div>

                    <div class="flex flex-col items-start justify-center lg:col-span-4 lg:items-end">
                        <a href="{{ route('warga.reports.create') }}" class="group inline-flex w-full items-center justify-center gap-3 rounded-xl border-[3px] border-black bg-white px-8 py-4 font-headline-sm text-headline-sm font-bold text-black shadow-lg transition-transform duration-200 hover:-translate-y-1 sm:w-auto">
                            <span>Mulai Buat Laporan</span>
                            <x-icon name="arrow_forward" class="text-[22px] text-black transition-transform group-hover:translate-x-1.5" />
                        </a>
                        <span class="mt-space-xs text-label-sm font-semibold text-black">Gratis • Tanpa Pungutan Biaya</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection