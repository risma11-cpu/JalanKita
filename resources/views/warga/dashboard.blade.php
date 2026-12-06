@extends('layouts.dashboard')
@section('title', 'Dashboard')

@section('content')
@php
    $s = \App\Enums\ReportStatus::class;
    $nama = auth()->user()->name;

    $kartu = [
        ['Total Laporan Saya', $total, 'assignment', 'bg-surface-container text-primary', 'bg-surface-container-high text-on-surface'],
        ['Menunggu Verifikasi', $counts[$s::Menunggu->value] ?? 0, 'hourglass_top', 'bg-tertiary-fixed text-on-tertiary-fixed-variant', 'bg-tertiary-fixed text-on-tertiary-fixed-variant'],
        ['Dalam Proses', $counts[$s::Proses->value] ?? 0, 'engineering', 'bg-secondary-fixed text-on-secondary-fixed-variant', 'bg-secondary-fixed text-on-secondary-fixed-variant'],
        ['Selesai', $done, 'check_circle', 'bg-primary-fixed text-[#334863]', 'bg-primary-fixed text-[#334863]'],
    ];

    $saringan = ['semua' => 'Semua', $s::Menunggu->value => 'Menunggu', $s::Proses->value => 'Proses', $s::Selesai->value => 'Selesai'];
    $th = 'px-space-sm py-space-md text-label-sm uppercase';
    $td = 'px-space-sm py-space-md';
@endphp

<div class="flex w-full flex-col gap-space-xl">
    {{-- Sambutan --}}
    <section class="relative flex flex-col gap-space-lg overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm md:flex-row md:items-center md:justify-between">
        <div class="pointer-events-none absolute top-0 right-0 -mt-16 -mr-16 h-64 w-64 rounded-full bg-gradient-to-br from-primary-fixed/40 via-secondary-fixed/20 to-transparent"></div>
        <div class="relative z-10 flex min-w-0 flex-col gap-space-xs">
            <div class="flex flex-wrap items-center gap-space-sm">
                <span class="rounded-full bg-surface-container px-space-sm py-space-xs text-label-sm text-on-surface-variant">{{ now()->translatedFormat('d F Y') }}</span>
                <span class="text-label-sm text-secondary">Kabupaten Pidie, Aceh</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg text-primary">Selamat datang kembali, {{ $nama }}</h1>
            <p class="max-w-2xl text-body-md text-on-surface-variant">Pantau perkembangan laporan kerusakan jalan dan jembatan yang telah Anda sampaikan melalui JalanKita.</p>
        </div>
        <a href="{{ route('warga.reports.create') }}" class="relative z-10 inline-flex shrink-0 items-center justify-center gap-space-sm rounded-xl bg-primary-container px-space-lg py-space-md text-label-lg text-on-primary shadow-sm transition-all hover:bg-primary">
            <x-icon name="add_circle" class="text-[20px]" />
            <span>+ Buat Laporan Baru</span>
        </a>
    </section>

    {{-- Kartu ringkasan --}}
    <section class="grid grid-cols-1 gap-space-lg sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($kartu as [$label, $angka, $ikon, $warnaIkon, $warnaPil])
            <div class="flex flex-col justify-between gap-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm transition-shadow hover:shadow-md">
                <div class="flex items-center justify-between gap-space-sm">
                    <span class="text-label-md text-on-surface-variant">{{ $label }}</span>
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $warnaIkon }}">
                        <x-icon :name="$ikon" class="text-[20px]" />
                    </div>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="font-headline-xl text-headline-xl text-primary tabular-nums">{{ $angka }}</span>
                    <span class="rounded-full px-space-sm py-space-xs text-label-sm {{ $warnaPil }}">Laporan</span>
                </div>
            </div>
        @endforeach
    </section>

    <section class="grid grid-cols-1 items-start gap-space-lg xl:grid-cols-12">
        {{-- Laporan terbaru --}}
        <div class="flex min-w-0 flex-col gap-space-lg rounded-xl bg-surface-container-lowest p-space-lg shadow-sm xl:col-span-8">
            <div class="flex flex-col gap-space-md sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-headline-md text-headline-md text-primary">Daftar Laporan Terbaru Milik Saya</h2>
                    <p class="text-body-sm text-on-surface-variant">Menampilkan laporan terbaru milik akun Anda.</p>
                </div>
                <div class="flex flex-wrap items-center gap-space-xs self-start rounded-xl bg-surface-container-low p-space-xs">
                    @foreach ($saringan as $nilai => $label)
                        <button type="button" data-saring="{{ $nilai }}" aria-pressed="{{ $nilai === 'semua' ? 'true' : 'false' }}" class="cursor-pointer rounded-lg px-space-sm py-space-xs text-label-sm text-on-surface-variant transition-colors hover:bg-surface-container aria-pressed:bg-primary-container aria-pressed:text-on-primary">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-surface-container-low text-on-surface-variant">
                            <th class="{{ $th }} rounded-l-lg">ID Laporan</th>
                            <th class="{{ $th }}">Lokasi &amp; Judul</th>
                            <th class="{{ $th }} hidden 2xl:table-cell">Kategori</th>
                            <th class="{{ $th }} hidden 2xl:table-cell">Tanggal</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} rounded-r-lg text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latest as $report)
                            <tr data-baris="{{ $report->status->value }}" class="transition-colors hover:bg-surface-container-low/60">
                                <td class="{{ $td }} text-label-md whitespace-nowrap text-primary tabular-nums">{{ $report->code }}</td>
                                <td class="{{ $td }}">
                                    <div class="max-w-44 truncate text-label-lg text-on-surface 2xl:max-w-56">{{ $report->title }}</div>
                                    <div class="text-body-sm whitespace-nowrap text-on-surface-variant 2xl:hidden">{{ $report->category->typeLabel() }} • {{ $report->created_at->translatedFormat('d M Y') }}</div>
                                </td>
                                <td class="{{ $td }} hidden text-body-sm whitespace-nowrap text-on-surface-variant 2xl:table-cell">{{ $report->category->typeLabel() }}</td>
                                <td class="{{ $td }} hidden text-body-sm whitespace-nowrap text-on-surface-variant tabular-nums 2xl:table-cell">{{ $report->created_at->translatedFormat('d M Y') }}</td>
                                <td class="{{ $td }} whitespace-nowrap"><x-status-badge :status="$report->status" /></td>
                                <td class="{{ $td }} text-right whitespace-nowrap">
                                    <button type="button" onclick="document.getElementById('detail-{{ $report->id }}').showModal()" class="cursor-pointer rounded-lg bg-surface-container px-space-md py-space-xs text-label-md text-primary transition-colors hover:bg-surface-container-high">Detail</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-space-xl text-center text-body-md text-on-surface-variant">Anda belum membuat laporan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p id="saringan-kosong" hidden class="py-space-lg text-center text-body-md text-on-surface-variant">Tidak ada laporan dengan status ini pada daftar terbaru.</p>
            </div>
        </div>

        <div class="flex min-w-0 flex-col gap-space-lg xl:col-span-4">
            {{-- Tingkat penyelesaian --}}
            <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center justify-between gap-space-sm">
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-primary">Tingkat Penyelesaian</h3>
                        <p class="text-body-sm text-on-surface-variant">Progres penanganan laporan Anda</p>
                    </div>
                    <span class="font-headline-md text-headline-md text-secondary tabular-nums">{{ $percent }}%</span>
                </div>
                <div class="flex items-center gap-space-lg">
                    <svg class="h-20 w-20 shrink-0 text-secondary" fill="none" viewBox="0 0 80 80" aria-hidden="true">
                        <circle cx="40" cy="40" r="32" stroke="currentColor" stroke-opacity="0.15" stroke-width="8" />
                        @if ($percent > 0)
                            <circle cx="40" cy="40" r="32" stroke="currentColor" stroke-dasharray="201" stroke-dashoffset="{{ 201 - (201 * $percent / 100) }}" stroke-linecap="round" stroke-width="8" transform="rotate(-90 40 40)" />
                        @endif
                    </svg>
                    <div class="flex flex-col gap-space-xs">
                        <div class="text-body-sm text-on-surface">{{ $done }} dari {{ $total }} laporan tercatat selesai oleh admin.</div>
                        <div class="text-label-sm text-on-surface-variant">Pencatatan administratif</div>
                    </div>
                </div>
            </div>

            {{-- Peta --}}
            <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-headline-sm text-headline-sm text-primary">Sebaran Lokasi Laporan</h3>
                    <x-icon name="location_on" class="text-[18px] text-secondary" />
                </div>
                <x-map :markers="$markers" class="h-56 !rounded-xl" />
                <div class="flex items-center justify-between text-body-sm text-on-surface-variant">
                    <span>Wilayah Kab. Pidie</span>
                    <span class="text-label-sm text-primary">{{ count($markers) }} Titik Terdaftar</span>
                </div>
            </div>
        </div>
    </section>

    <section class="flex items-start gap-space-md rounded-xl bg-surface-container-low p-space-md sm:items-center">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-container text-on-primary">
            <x-icon name="verified_user" class="text-[18px]" />
        </div>
        <p class="text-body-sm text-on-surface-variant">Seluruh laporan dan dokumentasi Anda bersifat privat dan hanya dapat diakses oleh Anda serta admin.</p>
    </section>
</div>

{{-- Jendela ringkas untuk tombol Detail --}}
@foreach ($latest as $report)
    <dialog id="detail-{{ $report->id }}" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-surface-container-lowest shadow-xl backdrop:bg-primary/40 backdrop:backdrop-blur-sm">
        <div class="flex flex-col gap-space-md p-space-lg">
            <div class="flex items-center justify-between">
                <span class="text-label-md text-secondary tabular-nums">{{ $report->code }}</span>
                <form method="dialog"><button aria-label="Tutup" class="flex cursor-pointer rounded-lg p-space-xs text-on-surface-variant hover:bg-surface-container"><x-icon name="close" class="text-[20px]" /></button></form>
            </div>
            @if ($foto = $report->photos->first())
                <img src="{{ route('photos.report', $foto) }}" alt="Foto laporan {{ $report->code }}" loading="lazy" class="h-44 w-full rounded-xl bg-surface-container object-cover">
            @endif
            <div class="flex flex-col gap-space-xs">
                <h3 class="font-headline-sm text-headline-sm text-primary">{{ $report->title }}</h3>
                <div class="flex items-center gap-space-md text-body-sm text-on-surface-variant">
                    <span>Kategori: {{ $report->category->typeLabel() }}</span>
                    <span>•</span>
                    <span>{{ $report->created_at->translatedFormat('d M Y') }}</span>
                </div>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-surface-container-low p-space-md">
                <span class="text-label-sm text-on-surface-variant">Status Terkini</span>
                <x-status-badge :status="$report->status" />
            </div>
            <div class="flex justify-end gap-space-sm">
                <a href="{{ route('warga.reports.show', $report) }}" class="rounded-xl bg-surface-container px-space-lg py-space-sm text-label-md text-primary">Buka Detail</a>
                <form method="dialog"><button class="cursor-pointer rounded-xl bg-primary-container px-space-lg py-space-sm text-label-md text-on-primary">Tutup</button></form>
            </div>
        </div>
    </dialog>
@endforeach

<script>
    document.querySelectorAll('[data-saring]').forEach((tombol) => tombol.addEventListener('click', () => {
        const pilihan = tombol.dataset.saring;
        document.querySelectorAll('[data-saring]').forEach((lain) => lain.setAttribute('aria-pressed', lain === tombol));
        let tampil = 0;
        document.querySelectorAll('[data-baris]').forEach((baris) => {
            baris.hidden = pilihan !== 'semua' && baris.dataset.baris !== pilihan;
            if (!baris.hidden) tampil++;
        });
        document.getElementById('saringan-kosong').hidden = tampil > 0 || !document.querySelector('[data-baris]');
    }));
</script>
@endsection