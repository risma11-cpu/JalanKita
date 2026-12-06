@extends('layouts.dashboard')

@section('title', 'Peta Kerusakan')

@section('content')
@php
    use App\Enums\ReportStatus;

    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $jumlah = fn (ReportStatus $status) => (int) ($counts[$status->value] ?? 0);
    $semua = (int) $counts->sum();
    $menunggu = $jumlah(ReportStatus::Menunggu);
    $aktif = $menunggu + $jumlah(ReportStatus::Diverifikasi) + $jumlah(ReportStatus::Proses);
    $diterima = $semua - $jumlah(ReportStatus::Ditolak);
    $laju = $diterima ? ($jumlah(ReportStatus::Proses) + $jumlah(ReportStatus::Selesai)) / $diterima * 100 : 0;
    $rentang = $filters['rentang'] ?? '';

    // Tampilan penanda: warna dan ikon tiap status.
    $penanda = [
        'menunggu_verifikasi' => ['bg-tertiary-fixed-dim text-on-tertiary-fixed', 'report_problem'],
        'diverifikasi' => ['bg-secondary-container text-on-secondary-fixed', 'fact_check'],
        'dalam_proses' => ['bg-primary text-on-primary', 'engineering'],
        'selesai' => ['bg-secondary text-on-secondary', 'check_circle'],
        'ditolak' => ['bg-error text-white', 'block'],
    ];
    $lencana = [
        'menunggu_verifikasi' => 'bg-tertiary-fixed text-on-tertiary-fixed',
        'diverifikasi' => 'bg-surface-container-high text-primary',
        'dalam_proses' => 'bg-surface-container text-on-secondary-container',
        'selesai' => 'bg-primary-fixed text-[#334863]',
        'ditolak' => 'bg-error-container text-on-error-container',
    ];
    $segmen = [
        ['Menunggu', ReportStatus::Menunggu, 'bg-tertiary-fixed-dim'],
        ['Diverifikasi', ReportStatus::Diverifikasi, 'bg-secondary-container'],
        ['Pengerjaan', ReportStatus::Proses, 'bg-primary'],
        ['Selesai', ReportStatus::Selesai, 'bg-secondary'],
        ['Ditolak', ReportStatus::Ditolak, 'bg-error'],
    ];

    $panel = 'bg-surface-container-lowest/95 shadow-md backdrop-blur-md';
    $pilih = 'h-10 w-full cursor-pointer appearance-none rounded-lg bg-surface-container-low pr-8 pl-9 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';
    $tanggal = 'h-10 rounded-lg bg-surface-container-low px-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';
    $lapis = 'flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-label-md transition-colors';
    $kendali = 'flex h-9 w-9 items-center justify-center rounded-lg text-on-surface transition-colors hover:bg-surface-container';
    $atas = $rentang === 'kustom' ? 'lg:top-48' : 'lg:top-36';
    $unduh = array_filter([
        'district' => $filters['district'] ?? null,
        'type' => $filters['type'] ?? null,
        'status' => $filters['status'] ?? null,
        'dari' => $from,
        'sampai' => $until,
    ]);
@endphp

<div class="group/peta fixed top-16 right-0 bottom-0 left-0 isolate z-10 overflow-hidden bg-surface-container-high lg:left-72" data-gis>
    {{-- Peta --}}
    <div class="absolute inset-0 z-0">
        <div class="h-full w-full" data-gis-map data-points="{{ json_encode($points) }}" data-lat="{{ config('jalankita.map.lat') }}" data-lng="{{ config('jalankita.map.lng') }}" data-zoom="{{ config('jalankita.map.zoom') }}"></div>
    </div>

    {{-- Judul, lapisan peta, dan filter --}}
    <div class="pointer-events-none absolute inset-x-0 top-0 z-20 flex flex-col gap-space-sm px-space-sm pt-space-sm lg:px-space-lg lg:pt-space-md">
        <div class="flex flex-wrap items-center justify-between gap-space-sm">
            <div class="pointer-events-auto flex items-center gap-space-md rounded-xl px-4 py-2.5 {{ $panel }}">
                <div class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-container text-primary-fixed sm:flex">
                    <x-icon name="map" class="text-[20px]" />
                </div>
                <div>
                    <h1 class="text-headline-sm leading-tight text-on-surface lg:text-headline-md">Peta Spasial Kerusakan Infrastruktur Pidie</h1>
                    <div class="flex flex-wrap items-center gap-space-xs text-label-sm text-on-surface-variant">
                        <span class="h-2 w-2 rounded-full bg-secondary"></span>
                        <span>Data laporan warga: {{ $angka(count($points)) }}{{ $matchTotal > count($points) ? ' dari '.$angka($matchTotal) : '' }} titik</span>
                        <span>&bull;</span>
                        <span class="font-mono font-medium text-primary">EPSG:4326 (WGS84)</span>
                    </div>
                </div>
            </div>
            <div class="pointer-events-auto flex items-center gap-space-xs rounded-xl p-1.5 {{ $panel }}">
                <button type="button" data-gis-satellite aria-pressed="false" title="Citra satelit" class="{{ $lapis }} bg-surface-container text-on-surface hover:bg-surface-variant aria-pressed:bg-secondary aria-pressed:text-on-secondary">
                    <x-icon name="satellite_alt" class="text-[16px]" /> <span class="hidden sm:inline">Satelit</span>
                </button>
                <button type="button" data-gis-heat aria-pressed="true" title="Kepadatan kerusakan yang belum selesai" class="{{ $lapis }} bg-surface-container text-on-surface hover:bg-surface-variant aria-pressed:bg-secondary-container aria-pressed:text-on-secondary-fixed">
                    <x-icon name="local_fire_department" class="text-[16px]" /> <span class="hidden sm:inline">Heatmap</span>
                </button>
                <span class="mx-1 h-5 w-px bg-surface-container-high"></span>
                @foreach ([['geojson', 'download', 'GeoJSON'], ['kml', 'folder_zip', 'KML']] as [$format, $ikon, $nama])
                    <a href="{{ route('admin.reports.index', ['ekspor' => $format] + $unduh) }}" title="Ekspor {{ $nama }}" class="{{ $lapis }} text-on-surface-variant hover:bg-surface-container hover:text-on-surface">
                        <x-icon :name="$ikon" class="text-[16px]" /> {{ $nama }}
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ route('admin.map') }}" class="pointer-events-auto flex flex-wrap items-center gap-space-sm rounded-xl p-space-sm max-md:max-h-28 max-md:overflow-y-auto {{ $panel }}">
            <label class="relative w-full min-w-[200px] sm:w-auto sm:flex-1">
                <x-icon name="location_city" class="pointer-events-none absolute top-3 left-3 text-[16px] text-on-surface-variant" />
                <select name="district" aria-label="Kecamatan" class="{{ $pilih }}" data-autosubmit>
                    <option value="">Semua {{ count(config('jalankita.districts')) }} Kecamatan di Pidie</option>
                    @foreach (config('jalankita.districts') as $district)
                        <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                    @endforeach
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-3 right-2.5 text-[16px] text-on-surface-variant" />
            </label>
            <label class="relative w-full sm:w-48">
                <x-icon name="alt_route" class="pointer-events-none absolute top-3 left-3 text-[16px] text-on-surface-variant" />
                <select name="type" aria-label="Infrastruktur" class="{{ $pilih }}" data-autosubmit>
                    <option value="">Semua Infrastruktur</option>
                    <option value="jalan" @selected(($filters['type'] ?? '') === 'jalan')>Jalan</option>
                    <option value="jembatan" @selected(($filters['type'] ?? '') === 'jembatan')>Jembatan</option>
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-3 right-2.5 text-[16px] text-on-surface-variant" />
            </label>
            <label class="relative w-full sm:w-48">
                <x-icon name="sync" class="pointer-events-none absolute top-3 left-3 text-[16px] text-on-surface-variant" />
                <select name="status" aria-label="Status" class="{{ $pilih }}" data-autosubmit>
                    <option value="">Semua Status Tiket</option>
                    @foreach (ReportStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }} ({{ $angka($jumlah($status)) }})</option>
                    @endforeach
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-3 right-2.5 text-[16px] text-on-surface-variant" />
            </label>
            <label class="relative w-full sm:w-40">
                <x-icon name="calendar_today" class="pointer-events-none absolute top-3 left-3 text-[16px] text-on-surface-variant" />
                <select name="rentang" aria-label="Rentang waktu" class="{{ $pilih }}" data-autosubmit>
                    <option value="">Semua Waktu</option>
                    @foreach (['hari' => 'Hari Ini', '7hari' => '7 Hari Terakhir', 'bulan' => now()->locale('id')->translatedFormat('F Y'), 'tahun' => 'Tahun '.now()->format('Y'), 'kustom' => 'Rentang Kustom...'] as $nilai => $nama)
                        <option value="{{ $nilai }}" @selected($rentang === $nilai)>{{ $nama }}</option>
                    @endforeach
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-3 right-2.5 text-[16px] text-on-surface-variant" />
            </label>
            <a href="{{ route('admin.map') }}" class="flex h-10 items-center gap-1 rounded-lg bg-surface-container px-3.5 text-label-md text-on-surface-variant transition-colors hover:bg-surface-variant hover:text-on-surface">
                <x-icon name="restart_alt" class="text-[16px]" /> Reset
            </a>
            @if ($rentang === 'kustom')
                <div class="flex w-full flex-wrap items-center gap-space-sm text-label-sm text-on-surface-variant">
                    <label class="flex items-center gap-2">Dari <input type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="{{ $tanggal }}"></label>
                    <label class="flex items-center gap-2">Sampai <input type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="{{ $tanggal }}"></label>
                    <button type="submit" class="h-10 rounded-lg bg-primary px-space-md text-label-md text-on-primary hover:bg-primary-container">Terapkan</button>
                </div>
            @endif
        </form>

        @if ($points === [])
            <p class="self-center rounded-full px-space-md py-2 text-body-sm text-on-surface {{ $panel }}">Tidak ada titik laporan untuk filter ini.</p>
        @endif
    </div>

    {{-- Tombol navigasi peta --}}
    <div class="absolute right-space-sm bottom-20 z-20 flex flex-col gap-1.5 rounded-xl bg-surface-container-lowest/90 p-1.5 shadow-lg backdrop-blur-md lg:right-space-lg lg:bottom-auto {{ $atas }} lg:group-data-[drawer]/peta:right-[26.5rem]">
        <button type="button" data-gis-zoom="1" title="Perbesar" class="{{ $kendali }}"><x-icon name="add" class="text-[18px]" /></button>
        <button type="button" data-gis-zoom="-1" title="Perkecil" class="{{ $kendali }}"><x-icon name="remove" class="text-[18px]" /></button>
        <span class="h-px w-full bg-surface-container"></span>
        <button type="button" data-gis-home title="Pusatkan Pidie" class="{{ $kendali }}"><x-icon name="my_location" class="text-[18px]" /></button>
        <button type="button" data-gis-fit title="Tampilkan semua titik" class="{{ $kendali }}"><x-icon name="explore" class="text-[18px] text-error" /></button>
        <button type="button" data-gis-fullscreen title="Mode Layar Penuh" class="{{ $kendali }}"><x-icon name="fullscreen" class="text-[18px]" /></button>
    </div>

    {{-- Ringkasan kiri bawah --}}
    <details open class="group/ringkas absolute bottom-6 left-space-lg z-10 hidden w-full max-w-sm rounded-2xl p-space-md shadow-xl md:block {{ $panel }}">
        <summary title="Klik untuk menyembunyikan atau menampilkan ringkasan" class="flex cursor-pointer list-none items-center justify-between [&::-webkit-details-marker]:hidden">
            <span class="flex items-center gap-space-xs">
                <x-icon name="monitoring" class="text-[18px] text-secondary" />
                <span class="text-label-lg text-on-surface">Spasial Telemetri</span>
            </span>
            <span class="flex items-center gap-1">
                <span class="rounded-full bg-secondary-container px-2 py-0.5 text-label-sm text-on-secondary-fixed">Pidie Terkini</span>
                <x-icon name="expand_less" class="text-[18px] text-on-surface-variant group-open/ringkas:rotate-180" />
            </span>
        </summary>
        <div class="mt-space-sm">
        <div class="mb-space-sm grid grid-cols-3 gap-space-xs text-center">
            <div class="rounded-xl bg-surface-container-low p-2">
                <span class="block font-display text-headline-md font-bold text-primary">{{ $angka($aktif) }}</span>
                <span class="mt-0.5 block text-label-sm text-on-surface-variant">Aktif Dimonitor</span>
            </div>
            <div class="rounded-xl bg-error-container p-2">
                <span class="block font-display text-headline-md font-bold text-error">{{ $angka($menunggu) }}</span>
                <span class="mt-0.5 block text-label-sm text-on-error-container">Menunggu</span>
            </div>
            <div class="rounded-xl bg-surface-container-high p-2">
                <span class="block font-display text-headline-md font-bold text-secondary">{{ $angka($doneThisMonth) }}</span>
                <span class="mt-0.5 block text-label-sm text-on-secondary-container">Selesai {{ now()->locale('id')->translatedFormat('M Y') }}</span>
            </div>
        </div>
        <div class="space-y-1.5">
            <div class="flex justify-between text-label-sm text-on-surface-variant">
                <span>Laju Penanganan Kerusakan</span>
                <span class="font-mono font-semibold text-primary">{{ number_format($laju, 1, ',', '.') }}% Berjalan</span>
            </div>
            <div class="flex h-2 w-full overflow-hidden rounded-full bg-surface-container">
                @foreach ($segmen as [$nama, $status, $warna])
                    <div class="h-full {{ $warna }}" style="width: {{ $semua ? round($jumlah($status) / $semua * 100, 2) : 0 }}%" title="{{ $nama }}: {{ $jumlah($status) }}"></div>
                @endforeach
            </div>
        </div>
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-1 pt-2.5 text-label-sm text-on-surface-variant">
            @foreach ($segmen as [$nama, $status, $warna])
                <div class="flex items-center gap-1"><span class="h-2 w-2 rounded-full {{ $warna }}"></span>{{ $nama }}</div>
            @endforeach
        </div>
        </div>
    </details>

    {{-- Panel inspeksi titik terpilih (diisi oleh JavaScript) --}}
    <aside data-gis-drawer data-badges="{{ json_encode($lencana) }}" hidden aria-label="Detail titik terpilih" class="absolute inset-x-2 bottom-2 z-30 flex h-[65%] flex-col overflow-hidden rounded-2xl bg-surface-container-lowest shadow-2xl lg:right-space-lg lg:bottom-6 lg:left-auto lg:h-auto lg:w-96 {{ $atas }}">
        <div class="flex items-center justify-between gap-space-sm bg-surface-container-low px-space-md py-space-sm [@media(min-height:760px)]:py-space-md">
            <div class="flex items-center gap-space-xs">
                <x-icon name="travel_explore" class="text-[20px] text-secondary" />
                <div class="flex flex-col">
                    <span class="text-label-sm tracking-wider text-on-surface-variant uppercase">Tiket Laporan</span>
                    <span class="font-mono text-headline-sm text-primary" data-f="code"></span>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <span data-f="statusLabel" data-base="rounded-full px-2.5 py-0.5 text-label-sm font-semibold"></span>
                <button type="button" data-gis-close title="Tutup Panel" class="flex rounded-lg p-1 text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface"><x-icon name="close" class="text-[18px]" /></button>
            </div>
        </div>

        <div class="flex-1 space-y-space-md overflow-y-auto p-space-md" data-gis-body>
            <div class="relative h-28 w-full shrink-0 overflow-hidden rounded-xl bg-surface-container [@media(min-height:760px)]:h-44">
                <img data-f-image alt="Foto kerusakan" class="h-full w-full object-cover">
                <div data-f-nophoto hidden class="flex h-full w-full flex-col items-center justify-center gap-1 text-body-sm text-on-surface-variant">
                    <x-icon name="no_photography" class="text-[28px]" /> Belum ada foto
                </div>
                <div class="absolute inset-x-0 bottom-0 flex items-center gap-1 bg-gradient-to-t from-primary-container/90 to-transparent p-space-sm pt-space-lg text-label-sm text-on-primary" data-f-caption>
                    <x-icon name="photo_camera" class="text-[16px]" /> <span data-f="photoCaption"></span>
                </div>
                <div class="absolute top-2.5 right-2.5 rounded-md bg-primary px-2 py-0.5 text-label-sm font-semibold text-on-primary" data-f="type"></div>
            </div>

            <div>
                <h2 class="text-headline-sm leading-snug font-semibold text-on-surface" data-f="title"></h2>
                <div class="mt-2 flex items-start gap-1.5 text-body-sm text-on-surface-variant">
                    <x-icon name="location_on" class="mt-0.5 shrink-0 text-[16px] text-secondary" /> <span data-f="location"></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-space-xs rounded-xl bg-surface-container-low p-3 text-body-sm">
                <div>
                    <span class="block text-label-sm text-on-surface-variant uppercase">Koordinat Spasial</span>
                    <span class="mt-0.5 block font-mono text-xs font-semibold text-primary" data-f="coords"></span>
                </div>
                <div>
                    <span class="block text-label-sm text-on-surface-variant uppercase">Jenis Kerusakan</span>
                    <span class="mt-0.5 block text-xs font-medium text-on-surface" data-f="category"></span>
                </div>
                <div class="col-span-2 mt-2 flex items-end justify-between gap-space-sm pt-2">
                    <div>
                        <span class="block text-label-sm text-on-surface-variant uppercase">Pelapor Awal</span>
                        <span class="text-xs font-medium text-on-surface" data-f="reporter"></span>
                    </div>
                    <span class="font-mono text-label-sm text-on-surface-variant" data-f="phone"></span>
                </div>
            </div>

            <div class="rounded-xl bg-secondary-container/40 p-3">
                <div class="mb-1 flex items-center gap-1.5 text-label-md text-secondary">
                    <x-icon name="local_shipping" class="text-[16px]" /> Status Penanganan Terkini
                </div>
                <p class="text-body-sm whitespace-pre-line text-on-surface" data-f="note"></p>
                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-1 text-label-sm text-on-surface-variant">
                    <span>Dicatat oleh: <strong data-f="noteBy"></strong></span>
                    <span class="font-mono" data-f="noteDate"></span>
                </div>
            </div>

            <div class="space-y-2">
                <span class="block text-label-sm tracking-wider text-on-surface-variant uppercase">Alur Penanganan</span>
                <div class="relative space-y-3 pl-6 text-body-sm before:absolute before:top-2 before:bottom-2 before:left-2 before:w-0.5 before:bg-surface-container-high" data-f-timeline></div>
            </div>
        </div>

        <div class="flex flex-col gap-space-xs bg-surface-container-low px-space-md py-space-sm [@media(min-height:760px)]:py-space-md">
            <div class="flex items-center gap-space-xs">
                <a data-f-detail href="#" class="flex h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary text-label-md text-on-primary shadow-sm transition-colors hover:bg-primary-container">
                    <x-icon name="assignment" class="text-[16px]" /> Buka Detail Lengkap
                </a>
                <a data-f-osm href="#" target="_blank" rel="noopener noreferrer" title="Buka titik di OpenStreetMap" class="flex h-10 items-center justify-center gap-1 rounded-lg bg-surface-container px-3 text-label-md text-on-secondary-container transition-colors hover:bg-surface-variant">
                    <x-icon name="open_in_new" class="text-[16px]" /> OSM
                </a>
            </div>
            <a data-f-update href="#" class="flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-secondary-container text-label-md text-on-secondary-fixed transition-colors hover:bg-secondary-fixed">
                <x-icon name="edit_note" class="text-[16px]" /> Perbarui Status &amp; Unggah Progres
            </a>
        </div>
    </aside>

    <button type="button" data-gis-reopen hidden class="absolute right-space-sm bottom-8 z-20 flex h-10 items-center gap-2 rounded-xl bg-surface-container-lowest px-3.5 text-label-md text-on-surface shadow-lg transition-all hover:bg-surface-container lg:right-space-lg">
        <x-icon name="dock_to_left" class="text-[16px] text-secondary" /> Inspeksi Titik Terpilih
    </button>

    {{-- Bentuk penanda peta, dipakai oleh JavaScript --}}
    @foreach ($penanda as $status => [$warna, $ikon])
        <template data-gis-status="{{ $status }}" data-color="{{ $warna }}" data-icon="{{ $ikon }}"></template>
    @endforeach
    <template data-gis-template="pin">
        <div class="relative h-0 w-0">
            <div class="absolute flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full shadow-md ring-2 ring-white transition-transform hover:scale-110" data-pin-body>
                <span class="material-symbols-outlined text-[16px]" data-pin-icon></span>
            </div>
        </div>
    </template>
    <template data-gis-template="selected">
        <div class="relative h-0 w-0">
            <span class="absolute -top-5 -left-5 h-10 w-10 animate-ping rounded-full bg-secondary-container/60"></span>
            <div class="absolute flex h-9 w-9 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full shadow-lg ring-4 ring-secondary-container" data-pin-body>
                <span class="material-symbols-outlined text-[18px]" data-pin-icon></span>
            </div>
            <div class="absolute top-6 left-0 -translate-x-1/2 rounded bg-primary-container px-2 py-0.5 text-label-sm whitespace-nowrap text-on-primary shadow" data-pin-label></div>
        </div>
    </template>
    <template data-gis-template="cluster">
        <div class="relative h-0 w-0">
            <div class="absolute flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-primary font-display text-headline-sm text-on-primary shadow-xl ring-4 ring-surface-variant">
                <span data-cluster-count></span>
                <span class="absolute -top-1 -right-1 h-3.5 w-3.5 rounded-full bg-error ring-2 ring-white" data-cluster-alert></span>
            </div>
            <div class="absolute top-7 left-0 -translate-x-1/2 rounded bg-surface-container-lowest px-2 py-0.5 text-label-sm whitespace-nowrap text-on-surface shadow-md" data-cluster-label></div>
        </div>
    </template>
    <template data-gis-template="step">
        <div class="relative">
            <span class="absolute top-1 -left-[21px] h-2.5 w-2.5 rounded-full bg-secondary ring-4 ring-surface-container-lowest" data-step-dot="ring-secondary-container! animate-pulse"></span>
            <p class="font-medium text-on-surface" data-step-title="text-secondary! font-semibold!"></p>
            <span class="text-label-sm text-on-surface-variant" data-step-date></span>
        </div>
    </template>
</div>
@endsection