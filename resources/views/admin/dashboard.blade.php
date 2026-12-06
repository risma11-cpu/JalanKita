@extends('layouts.dashboard')
@section('title', 'Dashboard Admin')

@section('content')
@php
    $s = \App\Enums\ReportStatus::class;
    $jumlah = fn ($status) => (int) ($counts[$status->value] ?? 0);
    $persen = fn ($nilai) => $total ? round($nilai / $total * 100, 1) : 0;
    $teksPersen = fn ($nilai) => str_replace('.', ',', (string) $persen($nilai)).'%';
    $daftar = fn ($status = null) => route('admin.reports.index', $status ? ['status' => $status->value] : []);

    $dariRekap = ($period === 'hari' ? now() : ($period === '7hari' ? now()->subDays(6) : now()->startOfMonth()))->format('Y-m-d'); $periode = [
        'hari' => 'Hari Ini',
        '7hari' => '7 Hari',
        'bulan' => 'Bulan Ini ('.now()->translatedFormat('M Y').')',
        
    ];

    // Label, angka, ikon, warna ikon, tautan, catatan kecil, warna catatan.
    $kartu = [
        ['Menunggu Verifikasi', $s::Menunggu, 'pending_actions', 'bg-tertiary-fixed text-on-tertiary-container', $jumlah($s::Menunggu) ? 'Perlu Tindakan Cepat' : 'Antrean Kosong', 'bg-tertiary-fixed text-on-tertiary-fixed-variant'],
        ['Diverifikasi', $s::Diverifikasi, 'fact_check', 'bg-surface-container-high text-secondary', 'Antrean Penugasan', 'bg-surface-container text-secondary'],
        ['Dalam Proses', $s::Proses, 'engineering', 'bg-secondary-fixed text-secondary', 'Tim Bertugas', 'bg-secondary-fixed text-secondary'],
        ['Selesai', $s::Selesai, 'task_alt', 'bg-surface-container-low text-black', $teksPersen($jumlah($s::Selesai)).' Selesai', 'bg-surface-container text-primary'],
        ['Ditolak', $s::Ditolak, 'block', 'bg-error-container text-error', 'Data Duplikat/Invalid', 'bg-error-container text-on-error-container'],
    ];

    $jenis = [
        'jalan' => ['Kerusakan Jalan', 'bg-primary-container'],
        'jembatan' => ['Kerusakan Jembatan', 'bg-secondary-container'],
    ];

    // Titik grafik tren pada bidang 400 x 120.
    $puncak = max(1, $trend->max('total'));
    $titik = [];
    foreach ($trend as $i => $bulan) {
        $titik[] = [10 + $i * 76, round(110 - $bulan['total'] / $puncak * 90, 1)];
    }
    $garis = 'M '.implode(' L ', array_map(fn ($p) => $p[0].' '.$p[1], $titik));

    $panel = 'rounded-xl bg-surface-container-lowest shadow-sm';
    $kpi = $panel.' flex flex-col justify-between p-space-md transition-transform duration-200 hover:-translate-y-0.5';
    $lencana = 'inline-flex items-center rounded-full px-2 py-0.5 text-label-sm font-semibold';
    $kontrol = 'flex h-7 w-7 items-center justify-center rounded-lg bg-surface-container text-on-surface transition-colors hover:bg-surface-container-high';
    $segmen = 'rounded-md px-2.5 py-1 text-label-sm text-on-surface-variant transition-colors hover:text-on-surface aria-pressed:bg-surface-container-lowest aria-pressed:font-semibold aria-pressed:text-secondary aria-pressed:shadow-sm';
    $th = 'px-3 py-3 font-semibold';
    $td = 'px-3 py-3.5';
    $tombolHalaman = 'flex h-8 min-w-8 items-center justify-center rounded-lg px-space-xs text-label-sm';
@endphp

<div class="flex w-full flex-col gap-space-lg">
    {{-- Kepala halaman --}}
    <div class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-space-xs">
                <span class="inline-flex h-2 w-2 animate-pulse rounded-full bg-secondary"></span>
                <span class="text-label-sm font-semibold tracking-wider text-secondary uppercase">Data Terkini &bull; Pidie GIS &bull; {{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg tracking-tight text-on-surface">Ikhtisar Dashboard Pengawasan &amp; Pengelolaan Laporan</h1>
            <p class="max-w-2xl text-body-md text-on-surface-variant">Sistem Pemantauan Kerusakan Jalan dan Jembatan Kabupaten Pidie &mdash; Konsolidasi data laporan warga yang dikelola admin JalanKita.</p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-space-sm lg:shrink-0 lg:flex-nowrap">
            <nav class="inline-flex flex-wrap rounded-xl bg-surface-container-low p-1 shadow-sm" aria-label="Periode data">
                @foreach ($periode as $nilai => $label)
                    <a href="{{ route('admin.dashboard', $nilai === 'semua' ? [] : ['periode' => $nilai]) }}" class="rounded-lg px-3 py-1.5 text-label-md transition-colors {{ $period === $nilai ? 'bg-surface-container-lowest font-semibold text-secondary shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ route('admin.reports.index', ['ekspor' => 'excel', 'dari' => $dariRekap]) }}" class="inline-flex items-center gap-space-xs rounded-xl bg-primary-container px-4 py-2 text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary"><x-icon name="file_download" class="text-[16px]" /> Unduh Rekap Cepat</a>
        </div>
    </div>

    {{-- Enam kartu angka --}}
    <div class="grid grid-cols-2 gap-space-md md:grid-cols-3 xl:grid-cols-6">
        <a href="{{ $daftar() }}" class="{{ $kpi }}">
            <div class="mb-2 flex items-start justify-between gap-2">
                <span class="text-label-sm font-medium tracking-wide text-on-surface-variant uppercase">Total Laporan</span>
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-container text-black"><x-icon name="folder_open" class="text-[18px]" /></div>
            </div>
            <div>
                <span class="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface tabular-nums">{{ number_format($total, 0, ',', '.') }}</span>
                <div class="mt-1 flex items-center gap-1 text-on-secondary-container">
                    <x-icon name="trending_up" class="text-[14px]" />
                    <span class="text-label-sm font-semibold">+{{ $newThisMonth }}</span>
                    <span class="text-body-sm text-on-surface-variant">bln ini</span>
                </div>
            </div>
        </a>
        @foreach ($kartu as [$label, $status, $ikon, $warnaIkon, $catatan, $warnaCatatan])
            <a href="{{ $daftar($status) }}" class="{{ $kpi }}">
                <div class="mb-2 flex items-start justify-between gap-2">
                    <span class="text-label-sm font-medium tracking-wide text-on-surface-variant uppercase">{{ $label }}</span>
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $warnaIkon }}"><x-icon :name="$ikon" class="text-[18px]" /></div>
                </div>
                <div>
                    <span class="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface tabular-nums">{{ number_format($jumlah($status), 0, ',', '.') }}</span>
                    <div class="mt-1"><span class="{{ $lencana }} {{ $warnaCatatan }}">{{ $catatan }}</span></div>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
        {{-- Peta sebaran --}}
        <section class="{{ $panel }} flex min-h-[580px] flex-col p-space-lg lg:col-span-7" data-map-section>
            <div class="mb-4 flex flex-col justify-between gap-space-sm lg:flex-row lg:items-center">
                <div>
                    <div class="flex items-center gap-space-xs">
                        <x-icon name="travel_explore" class="text-[18px] text-secondary" />
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Peta Sebaran Kerusakan Pidie</h2>
                    </div>
                    <p class="text-body-sm text-on-surface-variant">Pemetaan geospasial titik kerusakan jalan &amp; jembatan lintas {{ count(config('jalankita.districts')) }} kecamatan.</p>
                </div>
                <div class="no-print flex flex-wrap items-center gap-2">
                    <select data-map-district aria-label="Saring peta menurut kecamatan" class="h-9 rounded-lg bg-surface-container-low px-3 text-label-md text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none">
                        <option value="">Semua Kecamatan ({{ count(config('jalankita.districts')) }})</option>
                        @foreach (config('jalankita.districts') as $district)
                            <option value="{{ $district }}">Kec. {{ $district }}</option>
                        @endforeach
                    </select>
                    <div class="inline-flex rounded-lg bg-surface-container-low p-0.5">
                        <button type="button" data-map-type="" aria-pressed="true" class="{{ $segmen }}">Semua</button>
                        <button type="button" data-map-type="jalan" aria-pressed="false" class="{{ $segmen }}">Jalan</button>
                        <button type="button" data-map-type="jembatan" aria-pressed="false" class="{{ $segmen }}">Jembatan</button>
                    </div>
                </div>
            </div>

            <div class="relative isolate min-h-[420px] w-full flex-1 overflow-hidden rounded-xl bg-surface-container">
                <div class="absolute inset-0 z-0" data-admin-map data-items="{{ json_encode($markers) }}" data-lat="{{ config('jalankita.map.lat') }}" data-lng="{{ config('jalankita.map.lng') }}" data-zoom="{{ config('jalankita.map.zoom') }}"></div>

                <p data-map-empty hidden class="pointer-events-none absolute top-1/2 left-1/2 z-10 -translate-x-1/2 -translate-y-1/2 rounded-lg bg-surface-container-lowest/95 px-space-md py-space-sm text-center text-label-md text-on-surface-variant shadow-md">Tidak ada titik laporan untuk pilihan ini.</p>

                <div class="absolute right-3 bottom-3 left-3 z-10 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-surface-container-lowest/90 p-2.5 shadow-md backdrop-blur-md">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="text-label-sm font-bold tracking-wide text-on-surface-variant uppercase">Status Marker:</span>
                        @foreach ($s::cases() as $status)
                            <div class="flex items-center gap-1.5 text-label-sm text-on-surface">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $status->color() }}"></span>
                                {{ $status->label() }} ({{ $jumlah($status) }})
                            </div>
                        @endforeach
                    </div>
                    <div class="no-print flex items-center gap-1">
                        <button type="button" data-map-zoom="1" title="Perbesar peta" aria-label="Perbesar peta" class="{{ $kontrol }}"><x-icon name="add" class="text-[16px]" /></button>
                        <button type="button" data-map-zoom="-1" title="Perkecil peta" aria-label="Perkecil peta" class="{{ $kontrol }}"><x-icon name="remove" class="text-[16px]" /></button>
                        <button type="button" data-map-home title="Pusatkan Pidie" aria-label="Pusatkan Pidie" class="{{ $kontrol }}"><x-icon name="my_location" class="text-[16px]" /></button>
                    </div>
                </div>
            </div>
            @if ($total > count($markers))
                <p class="mt-2 text-body-sm text-on-surface-variant">Peta menampilkan {{ count($markers) }} laporan terbaru.</p>
            @endif

            <template data-popup>
                <div class="flex w-60 flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span data-field="code" class="text-label-sm font-bold tracking-wider text-secondary"></span>
                        <span data-field="status" class="{{ $lencana }} bg-secondary-fixed text-secondary"></span>
                    </div>
                    <div data-field="title" class="line-clamp-2 font-headline-sm text-headline-sm leading-snug text-on-surface"></div>
                    <div class="flex items-center gap-1 text-body-sm text-on-surface-variant">
                        <x-icon name="location_on" class="text-[14px] text-secondary" />
                        <span data-field="location" class="truncate"></span>
                    </div>
                    <a data-link href="#" class="mt-1 inline-flex items-center justify-center gap-1 rounded-lg bg-primary px-2.5 py-1.5 text-label-sm text-white! transition-colors hover:bg-secondary">
                        Lihat Detail <x-icon name="arrow_forward" class="text-[14px]" />
                    </a>
                </div>
            </template>
        </section>

        <div class="flex flex-col gap-space-md lg:col-span-5">
            {{-- Proporsi jenis --}}
            <section class="{{ $panel }} p-space-md">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Proporsi Kategori Insiden</h2>
                        <p class="text-body-sm text-on-surface-variant">Komparasi infrastruktur terdampak kerusakan</p>
                    </div>
                    <x-icon name="pie_chart" class="text-secondary" />
                </div>
                <div class="flex h-3 w-full overflow-hidden rounded-full bg-surface-container">
                    @foreach ($jenis as $tipe => [$label, $warna])
                        <div class="h-full {{ $warna }}" style="width: {{ $persen((int) ($types[$tipe] ?? 0)) }}%" title="{{ $label }}"></div>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-2 pt-3">
                    @foreach ($jenis as $tipe => [$label, $warna])
                        <div class="flex flex-col rounded-lg bg-surface-container-low p-2.5">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $warna }}"></span>
                                <span class="text-label-md font-semibold text-on-surface">{{ $label }}</span>
                            </div>
                            <div class="mt-1 flex items-baseline justify-between">
                                <span class="font-headline-sm text-headline-sm font-bold text-on-surface">{{ (int) ($types[$tipe] ?? 0) }}</span>
                                <span class="text-label-sm font-bold text-secondary">{{ $teksPersen((int) ($types[$tipe] ?? 0)) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Tren bulanan --}}
            <section class="{{ $panel }} p-space-md">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">Tren Laporan Masuk</h2>
                        <p class="text-body-sm text-on-surface-variant">Periode {{ $trend->first()['label'] }} &mdash; {{ $trend->last()['label'] }} {{ now()->format('Y') }}</p>
                    </div>
                    <span class="rounded-md bg-surface-container px-2 py-0.5 text-label-sm font-semibold text-secondary">6 Bulan</span>
                </div>
                <div class="h-32 w-full pt-2">
                    <svg class="h-full w-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 400 120" role="img" aria-label="Grafik tren laporan enam bulan terakhir">
                        <defs>
                            <linearGradient id="areaTren" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#2d638a" stop-opacity="0.25" />
                                <stop offset="100%" stop-color="#2d638a" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <line x1="0" x2="400" y1="30" y2="30" stroke="#dce9ff" stroke-dasharray="3,3" />
                        <line x1="0" x2="400" y1="70" y2="70" stroke="#dce9ff" stroke-dasharray="3,3" />
                        <line x1="0" x2="400" y1="110" y2="110" stroke="#dce9ff" />
                        <path d="{{ $garis }} L 390 110 L 10 110 Z" fill="url(#areaTren)" />
                        <path d="{{ $garis }}" fill="none" stroke="#142b45" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" />
                        @foreach ($titik as [$x, $y])
                            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $loop->last ? 5 : 4 }}" fill="{{ $loop->last ? '#2d638a' : '#ffffff' }}" stroke="{{ $loop->last ? '#ffffff' : '#142b45' }}" stroke-width="2" />
                        @endforeach
                    </svg>
                </div>
                <div class="flex items-center justify-between pt-2 text-label-sm text-outline">
                    @foreach ($trend as $bulan)
                        <span class="{{ $loop->last ? 'font-bold text-secondary' : '' }}">{{ $bulan['label'] }} ({{ $bulan['total'] }})</span>
                    @endforeach
                </div>
            </section>

            {{-- Kecamatan terbanyak --}}
            <section class="{{ $panel }} p-space-md">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-on-surface">3 Kecamatan Paling Rawan</h2>
                        <p class="text-body-sm text-on-surface-variant">Frekuensi laporan tertinggi &amp; risiko kerusakan jalan</p>
                    </div>
                    <x-icon name="warning" class="text-outline" />
                </div>
                <ol class="flex flex-col gap-2">
                    @forelse ($topDistricts as $row)
                        <li class="flex items-center justify-between gap-2 rounded-lg bg-surface-container-low p-2.5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-6 w-6 items-center justify-center rounded-md text-xs font-bold {{ $loop->first ? 'bg-tertiary-fixed text-on-tertiary-container' : 'bg-surface-container-high text-secondary' }}">{{ $loop->iteration }}</span>
                                <div>
                                    <h3 class="text-label-md font-semibold text-on-surface">Kecamatan {{ $row->district }}</h3>
                                    <span class="text-body-sm {{ $loop->first && $row->aktif ? 'text-on-tertiary-container' : 'text-on-surface-variant' }}">{{ (int) $row->aktif }} laporan belum selesai</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-label-md font-bold text-on-surface">{{ $row->total }}</span>
                                <span class="block text-label-sm text-on-surface-variant">laporan</span>
                            </div>
                        </li>
                    @empty
                        <li class="rounded-lg bg-surface-container-low p-2.5 text-body-sm text-on-surface-variant">Belum ada data pada periode ini.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>

    {{-- Laporan terbaru --}}
    <section class="{{ $panel }} flex flex-col gap-space-md p-space-lg" data-table-section>
        <div class="flex flex-col justify-between gap-space-sm sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2">
                    <x-icon name="view_list" class="text-secondary" />
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Laporan Kerusakan Terbaru</h2>
                </div>
                <p class="text-body-sm text-on-surface-variant">Data laporan masuk yang butuh ditindaklanjuti admin JalanKita.</p>
            </div>
            <div class="no-print flex items-center gap-2">
                <div class="relative">
                    <x-icon name="filter_alt" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-[16px] text-outline" />
                    <input type="search" data-table-filter aria-label="Saring tabel" placeholder="Saring tabel..." class="h-9 w-44 rounded-lg bg-surface-container-low pr-3 pl-8 text-body-sm text-on-surface placeholder:text-outline focus:ring-1 focus:ring-secondary focus:outline-none md:w-56">
                </div>
                <a href="{{ $daftar() }}" class="flex h-9 items-center gap-1 rounded-lg bg-surface-container px-3 text-label-sm text-on-surface transition-colors hover:bg-surface-container-high">
                    <x-icon name="tune" class="text-[14px]" /> Filter Lanjutan
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase">
                        <th class="{{ $th }} rounded-l-lg">Kode Laporan</th>
                        <th class="{{ $th }}">Pelapor (Privasi)</th>
                        <th class="{{ $th }}">Kategori Insiden</th>
                        <th class="{{ $th }}">Lokasi Terdata</th>
                        <th class="{{ $th }}">Waktu Masuk</th>
                        <th class="{{ $th }}">Status Tindakan</th>
                        <th class="{{ $th }} no-print rounded-r-lg text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container text-body-md text-on-surface">
                    @forelse ($latest as $report)
                        @php
                            [$aksi, $ikonAksi, $warnaAksi] = match ($report->status) {
                                $s::Selesai => ['Lihat Arsip', 'history', 'bg-surface-container text-secondary hover:bg-surface-container-high'],
                                $s::Ditolak => ['Alasan Tolak', 'info', 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container'],
                                default => ['Periksa & Detail', 'arrow_forward', 'bg-primary-container text-on-primary hover:bg-secondary'],
                            };
                        @endphp
                        <tr data-row class="transition-colors hover:bg-surface-container-low/50">
                            <td class="{{ $td }} text-label-md font-bold whitespace-nowrap text-primary">{{ $report->code }}</td>
                            <td class="{{ $td }}">
                                <div class="flex items-center gap-1.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-surface-container text-label-sm font-bold text-secondary">{{ mb_strtoupper(mb_substr($report->user->name, 0, 1)) }}</span>
                                    <span class="text-body-sm">{{ $report->user->name }}{{ $report->user->phone ? ' ('.mb_substr($report->user->phone, 0, 4).'****)' : '' }}</span>
                                </div>
                            </td>
                            <td class="{{ $td }}">
                                <div class="text-label-md font-semibold whitespace-nowrap">Kerusakan {{ $report->category->typeLabel() }}</div>
                                <div class="text-body-sm text-on-surface-variant">{{ $report->category->name }}</div>
                            </td>
                            <td class="{{ $td }}">
                                <div class="line-clamp-2 text-body-sm font-medium">{{ $report->location_name }}</div>
                                <div class="text-label-sm text-outline">Kec. {{ $report->district }}</div>
                            </td>
                            <td class="{{ $td }} text-body-sm whitespace-nowrap text-on-surface-variant">
                                {{ $report->created_at->translatedFormat('d M Y') }}<br>{{ $report->created_at->format('H:i') }} WIB
                            </td>
                            <td class="{{ $td }}"><x-status-badge :status="$report->status" class="font-semibold" /></td>
                            <td class="{{ $td }} no-print text-right">
                                <a href="{{ route('admin.reports.show', $report) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-label-sm whitespace-nowrap transition-colors {{ $warnaAksi }}">
                                    {{ $aksi }} <x-icon :name="$ikonAksi" class="text-[14px]" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-body-md text-on-surface-variant">Belum ada laporan pada periode ini.</td>
                        </tr>
                    @endforelse
                    <tr data-table-empty hidden>
                        <td colspan="7" class="px-4 py-8 text-center text-body-md text-on-surface-variant">Tidak ada baris yang cocok di halaman ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-space-sm pt-1 sm:flex-row">
            <div class="text-body-sm text-on-surface-variant">
                Menampilkan <span class="font-semibold text-on-surface">{{ $latest->firstItem() ?? 0 }} - {{ $latest->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-on-surface">{{ $latest->total() }}</span> laporan terdata di Kabupaten Pidie
            </div>
            <nav class="no-print flex items-center gap-1" aria-label="Halaman">
                @if ($latest->onFirstPage())
                    <span class="{{ $tombolHalaman }} bg-surface-container text-outline opacity-50"><x-icon name="chevron_left" class="text-[16px]" /></span>
                @else
                    <a href="{{ $latest->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $tombolHalaman }} bg-surface-container text-on-surface hover:bg-surface-container-high"><x-icon name="chevron_left" class="text-[16px]" /></a>
                @endif

                @foreach ($latest->getUrlRange(max(1, $latest->currentPage() - 2), min($latest->lastPage(), $latest->currentPage() + 2)) as $halaman => $url)
                    <a href="{{ $url }}" class="{{ $tombolHalaman }} {{ $halaman === $latest->currentPage() ? 'bg-primary-container font-semibold text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' }}">{{ $halaman }}</a>
                @endforeach

                @if ($latest->hasMorePages())
                    <a href="{{ $latest->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $tombolHalaman }} bg-surface-container text-on-surface hover:bg-surface-container-high"><x-icon name="chevron_right" class="text-[16px]" /></a>
                @else
                    <span class="{{ $tombolHalaman }} bg-surface-container text-outline opacity-50"><x-icon name="chevron_right" class="text-[16px]" /></span>
                @endif
            </nav>
        </div>
    </section>
</div>
@endsection