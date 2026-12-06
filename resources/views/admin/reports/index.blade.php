@extends('layouts.dashboard')

@section('title', 'Data Laporan')

@section('content')
@php
    use App\Enums\ReportStatus;

    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $jumlah = fn (ReportStatus $status) => (int) ($counts[$status->value] ?? 0);
    $selesai = $jumlah(ReportStatus::Selesai);

    $tombol = 'inline-flex items-center gap-2 rounded-xl bg-surface-container px-3.5 py-2 text-label-lg text-on-surface shadow-sm transition-all hover:bg-surface-container-high';
    $input = 'h-10 w-full rounded-lg bg-surface-container-low px-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';

    $kartu = [
        ['Total Laporan Masuk', $total, 'trending_up', '+'.$angka($newThisWeek).' laporan minggu ini', 'folder_shared', 'text-on-surface-variant', 'text-on-surface', 'text-secondary', 'bg-surface-container text-primary'],
        ['Perlu Tindakan Tim', $jumlah(ReportStatus::Menunggu), 'priority_high', $angka($overdue).' menunggu lebih dari 3 hari', 'pending_actions', 'text-on-tertiary-container', 'text-tertiary', 'text-error', 'bg-tertiary-fixed text-tertiary'],
        ['Dalam Pengerjaan', $jumlah(ReportStatus::Proses), 'engineering', $angka($jumlah(ReportStatus::Diverifikasi)).' diverifikasi, siap diproses', 'construction', 'text-secondary', 'text-secondary', 'text-secondary', 'bg-secondary-fixed text-secondary'],
        ['Penanganan Tuntas', $selesai, 'verified', number_format($total ? $selesai / $total * 100 : 0, 1, ',', '.').'% rasio penyelesaian', 'task_alt', 'text-on-surface-variant', 'text-on-surface', 'text-on-surface-variant', 'bg-surface-container-high text-secondary'],
    ];

    $tab = [
        ['Semua Laporan', '', $total, 'bg-surface-container-high text-on-surface-variant'],
        ['Perlu Tindakan', ReportStatus::Menunggu->value, $jumlah(ReportStatus::Menunggu), 'bg-tertiary-fixed text-tertiary'],
        ['Dalam Pengerjaan', ReportStatus::Proses->value, $jumlah(ReportStatus::Proses), 'bg-secondary-fixed text-secondary'],
        ['Selesai', ReportStatus::Selesai->value, $selesai, 'bg-surface-container-high text-on-secondary-container'],
    ];

    $warnaStatus = [
        'menunggu_verifikasi' => 'bg-tertiary-fixed text-on-tertiary-fixed',
        'diverifikasi' => 'bg-surface-container-high text-primary',
        'dalam_proses' => 'bg-secondary-fixed text-on-secondary-fixed-variant',
        'selesai' => 'bg-primary-fixed text-[#334863]',
        'ditolak' => 'bg-error-container text-on-error-container',
    ];

    $dari = $filters['dari'] ?? '';
    $sampai = $filters['sampai'] ?? '';
    $tanggal = fn (string $nilai) => rescue(fn () => \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('d M Y'), $nilai, false);
    $rentang = match (true) {
        $dari && $sampai => $tanggal($dari).' - '.$tanggal($sampai),
        (bool) $dari => 'Sejak '.$tanggal($dari),
        (bool) $sampai => 'Sampai '.$tanggal($sampai),
        default => 'Semua Tanggal',
    };
    $lanjutan = $dari || $sampai || ($filters['sort'] ?? '') === 'terlama';
@endphp

<div class="flex flex-col gap-space-md">
    {{-- Judul dan tombol aksi --}}
    <div class="flex flex-col gap-space-md xl:flex-row xl:items-center xl:justify-between">
        <div>
            <div class="mb-1 flex items-center gap-space-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-2.5 py-0.5 text-label-sm font-semibold text-on-secondary-container">
                    <span class="h-1.5 w-1.5 rounded-full bg-secondary"></span> Sistem Informasi Bina Marga &amp; Jembatan
                </span>
            </div>
            <h1 class="text-headline-lg text-primary">Kelola Data Laporan</h1>
            <p class="mt-0.5 text-body-md text-on-surface-variant">Arsip terpusat seluruh pelaporan kerusakan infrastruktur jalan dan jembatan Kabupaten Pidie.</p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-space-sm xl:shrink-0 xl:flex-nowrap">
            <a href="{{ request()->fullUrl() }}" class="{{ $tombol }}"><x-icon name="refresh" class="text-[18px]" /> Refresh Data</a>

            <details class="relative" data-dropdown>
                <summary class="{{ $tombol }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    <x-icon name="download" class="text-[18px] text-secondary" /> Ekspor Data <x-icon name="expand_more" class="text-[16px]" />
                </summary>
                <div class="absolute left-0 z-30 mt-1.5 w-52 max-w-[calc(100vw-2rem)] rounded-xl bg-surface-container-lowest py-1.5 shadow-xl xl:right-0 xl:left-auto">
                    @foreach ([['excel', 'table_view', 'Format Excel (.csv)', 'text-secondary'], ['csv', 'description', 'Format CSV (.csv)', 'text-on-surface-variant'], ['geojson', 'data_object', 'GeoJSON (GIS Layer)', 'text-tertiary']] as [$format, $ikon, $nama, $warna])
                        <a href="{{ route('admin.reports.index', ['ekspor' => $format] + $filters) }}" class="flex items-center gap-2.5 px-4 py-2 text-label-md text-on-surface hover:bg-surface-container">
                            <x-icon :name="$ikon" class="text-[16px] {{ $warna }}" /> {{ $nama }}
                        </a>
                    @endforeach
                </div>
            </details>

            <button type="button" data-print class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-label-lg text-on-primary shadow-md transition-all hover:bg-primary-container">
                <x-icon name="print" class="text-[18px]" /> Cetak Laporan (PDF)
            </button>
        </div>
    </div>

    {{-- Empat kartu ringkasan --}}
    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($kartu as [$judul, $nilai, $ikonKet, $keterangan, $ikon, $warnaJudul, $warnaAngka, $warnaKet, $kotak])
            <div class="flex items-center justify-between gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div>
                    <p class="text-label-sm tracking-wider uppercase {{ $warnaJudul }}">{{ $judul }}</p>
                    <p class="mt-1 font-display text-headline-lg font-bold {{ $warnaAngka }}">{{ $angka($nilai) }}</p>
                    <div class="mt-1 flex items-center gap-1 text-label-sm {{ $warnaKet }}">
                        <x-icon :name="$ikonKet" class="text-[16px]" /> <span>{{ $keterangan }}</span>
                    </div>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $kotak }}">
                    <x-icon :name="$ikon" class="text-[24px]" />
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tab, pencarian, dan filter --}}
    <div class="no-print flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <div class="flex flex-col gap-space-sm border-b border-[#E5EAF0] pb-space-sm md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($tab as [$nama, $nilai, $banyak, $warna])
                    @php $aktif = ($filters['status'] ?? '') === $nilai; @endphp
                    <a href="{{ route('admin.reports.index', array_filter(['status' => $nilai] + $filters)) }}" @if ($aktif) aria-current="true" @endif
                       class="rounded-lg px-3.5 py-1.5 text-label-md transition-all {{ $aktif ? 'bg-primary font-semibold text-on-primary' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        {{ $nama }} <span class="ml-1 rounded-md px-1.5 py-0.5 font-mono text-label-sm font-semibold {{ $aktif ? 'bg-white/20 text-on-primary' : $warna }}">{{ $angka($banyak) }}</span>
                    </a>
                @endforeach
            </div>
            <div class="flex items-center gap-2">
                <button type="button" data-toggle="#saring-lanjutan" class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container px-3 py-1.5 text-label-sm text-on-surface hover:bg-surface-container-high">
                    <x-icon name="tune" class="text-[16px]" /> Saring Lanjutan
                </button>
                <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-1 px-2 py-1 text-label-sm text-outline hover:text-error">
                    <x-icon name="clear_all" class="text-[16px]" /> Reset
                </a>
            </div>
        </div>

        <form id="filter-laporan" method="GET" action="{{ route('admin.reports.index') }}" class="space-y-space-sm">
            <div class="grid grid-cols-1 items-center gap-space-sm md:grid-cols-2 lg:grid-cols-12">
                <div class="relative md:col-span-2 lg:col-span-4">
                    <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 text-[18px] text-outline" />
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Cari laporan" placeholder="Cari tiket laporan, nama jalan, pelapor, atau gampong..." class="{{ $input }} pr-8 pl-9 placeholder:text-outline">
                    @if (($filters['q'] ?? '') !== '')
                        <a href="{{ route('admin.reports.index', array_filter(['q' => ''] + $filters)) }}" title="Bersihkan" class="absolute top-2.5 right-2.5 flex text-outline hover:text-on-surface"><x-icon name="close" class="text-[16px]" /></a>
                    @endif
                </div>
                <div class="lg:col-span-2">
                    <select name="type" aria-label="Kategori" class="{{ $input }} cursor-pointer" data-autosubmit>
                        <option value="">Semua Kategori</option>
                        <option value="jalan" @selected(($filters['type'] ?? '') === 'jalan')>Kerusakan Jalan ({{ $angka($types['jalan'] ?? 0) }})</option>
                        <option value="jembatan" @selected(($filters['type'] ?? '') === 'jembatan')>Kerusakan Jembatan ({{ $angka($types['jembatan'] ?? 0) }})</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="status" aria-label="Status" class="{{ $input }} cursor-pointer" data-autosubmit>
                        <option value="">Semua Status</option>
                        @foreach (ReportStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="district" aria-label="Kecamatan" class="{{ $input }} cursor-pointer" data-autosubmit>
                        <option value="">Semua Kecamatan ({{ count(config('jalankita.districts')) }})</option>
                        @foreach (config('jalankita.districts') as $district)
                            <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" data-toggle="#saring-lanjutan" class="flex h-10 items-center rounded-lg bg-surface-container-low px-3 text-left hover:bg-surface-container lg:col-span-2">
                    <x-icon name="calendar_today" class="mr-2 text-[16px] text-outline" />
                    <span class="truncate text-body-sm text-on-surface">{{ $rentang }}</span>
                </button>
            </div>

            <div id="saring-lanjutan" @if (! $lanjutan) hidden @endif class="grid grid-cols-1 items-end gap-space-sm rounded-lg bg-surface-container p-space-sm sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-label-sm text-on-surface-variant">Dari Tanggal
                    <input type="date" name="dari" value="{{ $dari }}" class="{{ $input }} mt-1 bg-surface-container-lowest">
                </label>
                <label class="text-label-sm text-on-surface-variant">Sampai Tanggal
                    <input type="date" name="sampai" value="{{ $sampai }}" class="{{ $input }} mt-1 bg-surface-container-lowest">
                </label>
                <label class="text-label-sm text-on-surface-variant">Urutan
                    <select name="sort" class="{{ $input }} mt-1 bg-surface-container-lowest">
                        <option value="">Terbaru dahulu</option>
                        <option value="terlama" @selected(($filters['sort'] ?? '') === 'terlama')>Terlama dahulu</option>
                    </select>
                </label>
                <button type="submit" class="h-10 rounded-lg bg-primary px-space-md text-label-md text-on-primary hover:bg-primary-container">Terapkan Filter</button>
            </div>
        </form>
    </div>

    {{-- Tabel laporan --}}
    <div class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] border-collapse text-left">
                <thead>
                    <tr class="bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase">
                        <th class="py-3.5 pr-space-sm pl-space-lg">Kode Tiket</th>
                        <th class="px-space-sm py-3.5">Waktu Pelaporan</th>
                        <th class="px-space-sm py-3.5">Pelapor (Privasi)</th>
                        <th class="px-space-sm py-3.5">Jenis Kerusakan</th>
                        <th class="px-space-sm py-3.5">Lokasi &amp; Gampong</th>
                        <th class="px-space-sm py-3.5">Status Terkini</th>
                        <th class="no-print py-3.5 pr-space-lg pl-space-sm text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 text-body-sm">
                    @forelse ($reports as $report)
                        @php
                            $nama = $report->user->name;
                            $inisial = collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($kata) => mb_substr($kata, 0, 1))->implode('');
                            $hp = $report->user->phone;
                            $hpSamar = $hp ? (mb_strlen($hp) > 6 ? mb_substr($hp, 0, 4).'****'.mb_substr($hp, -2) : '****') : '-';
                            $waktu = $report->created_at->locale('id');
                        @endphp
                        <tr class="transition-colors hover:bg-surface-container-low/80">
                            <td class="py-3 pr-space-sm pl-space-lg">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="font-mono font-semibold whitespace-nowrap text-primary">{{ $report->code }}</span>
                                    <span class="rounded bg-surface-container px-2 py-0.5 text-[10px] font-bold text-on-surface-variant uppercase">{{ $report->category->typeLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3 whitespace-nowrap">
                                <div class="flex flex-col">
                                    <span class="font-medium text-on-surface">{{ $waktu->isToday() ? 'Hari ini' : ($waktu->isYesterday() ? 'Kemarin' : $waktu->translatedFormat('d M')) }}, {{ $waktu->format('H:i') }} WIB</span>
                                    <span class="text-label-sm text-outline">{{ $waktu->translatedFormat('d M Y') }}</span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-secondary-fixed text-label-sm font-bold text-on-secondary-fixed uppercase">{{ $inisial }}</span>
                                    <div class="flex flex-col">
                                        <span class="font-medium text-on-surface">{{ $nama }}</span>
                                        <span class="font-mono text-label-sm text-outline">{{ $hpSamar }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-56 px-space-sm py-3">
                                <div class="flex items-start gap-1.5">
                                    <x-icon :name="$report->category->object_type === 'jembatan' ? 'warning' : 'alt_route'" class="text-[16px] {{ $report->category->object_type === 'jembatan' ? 'text-error' : 'text-tertiary' }}" />
                                    <span class="font-medium text-on-surface">{{ $report->category->name }}</span>
                                </div>
                                <span class="line-clamp-1 text-label-sm text-on-surface-variant">{{ $report->title }}</span>
                            </td>
                            <td class="max-w-56 px-space-sm py-3">
                                <div class="flex flex-col">
                                    <span class="font-medium text-on-surface">{{ $report->location_name }}</span>
                                    <span class="text-label-sm text-on-surface-variant">Gpg. {{ preg_replace('/^(gampong|desa)\s+/i', '', $report->village) }}, Kec. {{ $report->district }}</span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-sm font-semibold whitespace-nowrap {{ $warnaStatus[$report->status->value] }}">
                                    <x-icon :name="$report->status->icon()" class="text-[14px]" /> {{ $report->status->label() }}
                                </span>
                            </td>
                            <td class="no-print py-3 pr-space-lg pl-space-sm">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.reports.show', $report) }}" title="Lihat Berkas &amp; Foto Lapangan" class="flex rounded-lg p-1.5 text-secondary hover:bg-surface-container"><x-icon name="visibility" class="text-[18px]" /></a>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $report->latitude }}&mlon={{ $report->longitude }}#map=17/{{ $report->latitude }}/{{ $report->longitude }}" target="_blank" rel="noopener noreferrer" title="Buka Koordinat GIS" class="flex rounded-lg p-1.5 text-on-surface-variant hover:bg-surface-container"><x-icon name="map" class="text-[18px]" /></a>
                                    @if ($report->status->allowedNext() !== [])
                                        <a href="{{ route('admin.reports.show', $report) }}#notes" title="Update Status Cepat" class="flex rounded-lg p-1.5 text-on-surface hover:bg-surface-container"><x-icon name="edit_note" class="text-[18px]" /></a>
                                    @else
                                        <span title="Status sudah final" class="flex rounded-lg p-1.5 text-outline-variant"><x-icon name="edit_note" class="text-[18px]" /></span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-space-lg py-space-xl text-center text-body-md text-on-surface-variant">Tidak ada laporan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Halaman --}}
        @php
            $sekarang = $reports->currentPage();
            $akhir = $reports->lastPage();
            $halaman = collect([1, $sekarang - 1, $sekarang, $sekarang + 1, $akhir])->filter(fn ($n) => $n >= 1 && $n <= $akhir)->unique()->sort()->values();
            $navigasi = 'rounded-lg bg-surface-container px-3 py-1.5 text-label-sm text-on-surface hover:bg-surface-container-high';
        @endphp
        <div class="no-print flex flex-col gap-space-sm bg-surface-container-low/60 px-space-lg py-3.5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-space-md">
                <span class="text-body-sm text-on-surface-variant">
                    Menampilkan <span class="font-mono font-semibold text-on-surface">{{ $reports->firstItem() ?? 0 }}</span> - <span class="font-mono font-semibold text-on-surface">{{ $reports->lastItem() ?? 0 }}</span> dari <span class="font-mono font-semibold text-on-surface">{{ $angka($reports->total()) }}</span> total data
                </span>
                <label class="flex items-center gap-2 text-label-sm text-on-surface-variant">Baris per halaman:
                    <select name="per" form="filter-laporan" data-autosubmit class="h-8 cursor-pointer rounded bg-surface-container-lowest px-2 text-body-sm text-on-surface shadow-sm focus:ring-1 focus:ring-secondary focus:outline-none">
                        @foreach ([10, 25, 50, 100] as $pilihan)
                            <option value="{{ $pilihan }}" @selected($perPage === $pilihan)>{{ $pilihan }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <nav class="flex flex-wrap items-center gap-1" aria-label="Halaman">
                @if ($reports->onFirstPage())
                    <span class="{{ $navigasi }} opacity-40">Sebelumnya</span>
                @else
                    <a href="{{ $reports->previousPageUrl() }}" class="{{ $navigasi }}">Sebelumnya</a>
                @endif
                @php $sebelum = 0; @endphp
                @foreach ($halaman as $nomor)
                    @if ($nomor - $sebelum > 1)
                        <span class="px-1 font-mono text-label-sm text-outline">...</span>
                    @endif
                    <a href="{{ $reports->url($nomor) }}" @if ($nomor === $sekarang) aria-current="page" @endif class="flex h-8 min-w-8 items-center justify-center rounded-lg px-1 text-label-md {{ $nomor === $sekarang ? 'bg-primary font-semibold text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' }}">{{ $nomor }}</a>
                    @php $sebelum = $nomor; @endphp
                @endforeach
                @if ($reports->hasMorePages())
                    <a href="{{ $reports->nextPageUrl() }}" class="{{ $navigasi }}">Selanjutnya</a>
                @else
                    <span class="{{ $navigasi }} opacity-40">Selanjutnya</span>
                @endif
            </nav>
        </div>
    </div>

    {{-- Peta ringkas dan pedoman --}}
    <div class="no-print grid grid-cols-1 gap-space-md xl:grid-cols-3">
        <div class="flex flex-col rounded-xl bg-surface-container-lowest p-space-md shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-space-sm border-b border-[#E5EAF0] pb-space-sm">
                <div class="flex items-center gap-2">
                    <x-icon name="map" class="text-[20px] text-secondary" />
                    <div>
                        <h2 class="text-headline-sm text-on-surface">Distribusi Sebaran Titik Jalan &amp; Jembatan</h2>
                        <p class="text-body-sm text-on-surface-variant">Titik laporan warga sesuai filter yang sedang dipakai</p>
                    </div>
                </div>
                <span class="rounded-full bg-secondary-container px-2.5 py-1 text-label-sm font-semibold text-on-secondary-container">Live GIS Map</span>
            </div>
            <div class="relative isolate mt-space-md h-64 w-full overflow-hidden rounded-xl shadow-inner">
                <div class="absolute inset-0 z-0">
                    <div class="h-full w-full" data-map-overview="{{ json_encode($markers) }}" data-lat="{{ config('jalankita.map.lat') }}" data-lng="{{ config('jalankita.map.lng') }}" data-zoom="{{ config('jalankita.map.zoom') }}"></div>
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 flex flex-wrap items-end justify-between gap-2 bg-gradient-to-t from-primary/85 to-transparent p-4 pt-10 text-body-sm text-on-primary">
                    <span class="flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-error"></span>
                        {{ $topDistrict ? 'Konsentrasi tertinggi saat ini: Kecamatan '.$topDistrict->district.' ('.$topDistrict->total.' laporan)' : 'Belum ada titik laporan' }}
                    </span>
                    <a href="{{ route('admin.map') }}" class="pointer-events-auto inline-flex items-center gap-1 text-label-sm text-secondary-fixed hover:underline">
                        Buka Peta Interaktif Penuh <x-icon name="arrow_forward" class="text-[14px]" />
                    </a>
                </div>
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
            <div>
                <div class="flex items-center gap-2 border-b border-[#E5EAF0] pb-space-sm">
                    <x-icon name="verified_user" class="text-[20px] text-tertiary" />
                    <h2 class="text-headline-sm text-on-surface">Pedoman Verifikasi Admin</h2>
                </div>
                <ul class="mt-space-sm flex flex-col gap-2.5 text-body-sm text-on-surface-variant">
                    @foreach (['Pastikan foto kerusakan memuat objek acuan skala (jalan/marka/kendaraan) yang jelas.', 'Cocokkan titik peta dengan nama jalan atau jembatan, gampong, dan kecamatan.', 'Data pelapor hanya dipakai untuk pemeriksaan laporan dan tidak ditampilkan ke publik.'] as $pedoman)
                        <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 text-[16px] text-secondary" /> <span>{{ $pedoman }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="mt-space-sm border-t border-[#E5EAF0] pt-space-sm">
                <div class="flex items-center justify-between gap-space-sm rounded-lg bg-surface-container p-2.5">
                    <div class="flex flex-col">
                        <span class="text-label-sm font-semibold text-on-surface">Ada laporan menunggu?</span>
                        <span class="text-body-sm text-on-surface-variant">Periksa antrean verifikasi</span>
                    </div>
                    <a href="{{ route('admin.reports.index', ['mode' => 'verifikasi']) }}" class="rounded-lg bg-primary px-2.5 py-1.5 text-label-sm text-on-primary hover:bg-primary-container">Buka</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection