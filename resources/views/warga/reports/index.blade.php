@extends('layouts.dashboard')
@section('title', 'Laporan Saya')

@section('content')
@php
    $s = \App\Enums\ReportStatus::class;
    $nama = auth()->user()->name;

    // Nilai filter dari URL (hanya teks yang diterima).
    $isi = fn ($kunci) => is_string(request($kunci)) ? request($kunci) : '';
    $statusAktif = $isi('status');
    $sedangDisaring = collect(['status', 'q', 'type', 'district'])->contains(fn ($kunci) => $isi($kunci) !== '');

    $jumlah = fn ($status) => $counts[$status->value] ?? 0;
    $total = $counts->sum();

    $kartu = [
        ['Total Laporan', $total, 'assignment', 'text-on-surface-variant', 'text-primary', 'bg-surface-container text-primary'],
        ['Menunggu Verifikasi', $jumlah($s::Menunggu), 'pending_actions', 'text-on-tertiary-fixed-variant', 'text-tertiary-fixed-dim', 'bg-tertiary-fixed/30 text-on-tertiary-container'],
        ['Dalam Proses', $jumlah($s::Proses), 'engineering', 'text-secondary', 'text-secondary', 'bg-secondary-fixed/40 text-secondary'],
        ['Selesai', $jumlah($s::Selesai), 'check_circle', 'text-primary', 'text-primary', 'bg-surface-container-high text-primary'],
    ];

    $angkaTab = [
        $s::Menunggu->value => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        $s::Diverifikasi->value => 'bg-secondary-fixed text-on-secondary-fixed-variant',
        $s::Proses->value => 'bg-secondary-fixed text-secondary',
        $s::Selesai->value => 'bg-surface-container-high text-primary',
        $s::Ditolak->value => 'bg-surface-dim text-on-surface-variant',
    ];

    // Warna label, ikon (kosong = titik berkedip), dan panjang bar tahapan tiap status.
    $gaya = [
        $s::Menunggu->value => ['bg-tertiary-fixed text-on-tertiary-fixed-variant', null, 'w-1/4 bg-tertiary-fixed-dim'],
        $s::Diverifikasi->value => ['bg-surface-container-high text-primary', null, 'w-2/4 bg-secondary-fixed-dim'],
        $s::Proses->value => ['bg-secondary-container text-on-secondary-fixed-variant', null, 'w-3/4 bg-secondary'],
        $s::Selesai->value => ['bg-surface-container-high text-primary', 'check_circle', 'w-full bg-primary'],
        $s::Ditolak->value => ['bg-error-container text-on-error-container', 'block', 'w-full bg-error'],
    ];

    $pilihan = 'h-11 w-full rounded-lg bg-surface px-space-sm text-body-md text-on-surface transition-all focus:ring-2 focus:ring-secondary focus:outline-none';
    $tombolHalaman = 'flex h-8 min-w-8 items-center justify-center rounded-lg px-space-xs text-label-md';
    $th = 'px-space-md py-3';
    $td = 'px-space-md py-space-md align-top max-md:block max-md:py-space-xs';
@endphp

<div class="flex w-full flex-col gap-space-lg">
    {{-- Judul --}}
    <section class="flex flex-col justify-between gap-space-md lg:flex-row lg:items-center">
        <div class="space-y-1">
            <div class="flex items-center gap-space-xs text-label-md text-on-surface-variant">
                <a href="{{ route('warga.dashboard') }}" class="hover:text-primary">Portal Warga</a>
                <x-icon name="chevron_right" class="text-[14px]" />
                <span class="font-bold text-primary">Laporan Saya</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg tracking-tight text-primary">Laporan Kerusakan Saya</h1>
            <p class="max-w-3xl text-body-md text-on-surface-variant">Pantau daftar laporan kerusakan jalan dan jembatan yang Anda sampaikan melalui JalanKita. Daftar ini bersifat privat untuk akun Anda (<span class="font-semibold text-primary">{{ $nama }}</span>).</p>
        </div>
        <div class="no-print flex shrink-0 flex-wrap items-center gap-space-sm">
            <button type="button" data-print class="inline-flex items-center gap-space-xs rounded-lg bg-surface-container px-space-md py-2.5 text-label-lg text-primary shadow-sm transition-colors hover:bg-surface-container-high">
                <x-icon name="picture_as_pdf" class="text-[18px]" /> Ekspor PDF Riwayat
            </button>
            <a href="{{ route('warga.reports.create') }}" class="inline-flex items-center gap-space-xs rounded-lg bg-primary px-space-md py-2.5 text-label-lg text-on-primary shadow-sm transition-colors hover:bg-primary-container">
                <x-icon name="add_circle" class="text-[18px]" /> Buat Laporan Baru
            </a>
        </div>
    </section>

    {{-- Kartu angka --}}
    <section class="grid grid-cols-2 gap-space-sm md:grid-cols-4">
        @foreach ($kartu as [$label, $angka, $ikon, $warnaLabel, $warnaAngka, $warnaIkon])
            <div class="flex items-center justify-between gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div>
                    <p class="text-label-sm tracking-wider uppercase {{ $warnaLabel }}">{{ $label }}</p>
                    <p class="mt-1 font-headline-lg text-headline-lg font-bold tabular-nums {{ $warnaAngka }}">{{ $angka }}</p>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $warnaIkon }}">
                    <x-icon :name="$ikon" class="text-[22px]" />
                </div>
            </div>
        @endforeach
    </section>

    {{-- Filter --}}
    <section class="no-print space-y-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <nav class="flex items-center gap-space-xs overflow-x-auto pb-1" aria-label="Saring berdasarkan status">
            <a href="{{ route('warga.reports.index', request()->except('status', 'page')) }}" class="flex items-center gap-space-xs rounded-lg px-space-md py-2 text-label-md whitespace-nowrap transition-colors {{ $statusAktif === '' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                Semua Laporan
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $statusAktif === '' ? 'bg-on-primary/20' : 'bg-surface-dim' }}">{{ $total }}</span>
            </a>
            @foreach ($s::cases() as $status)
                <a href="{{ route('warga.reports.index', ['status' => $status->value] + request()->except('page')) }}" class="flex items-center gap-space-xs rounded-lg px-space-md py-2 text-label-md whitespace-nowrap transition-colors {{ $statusAktif === $status->value ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                    {{ $status->label() }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $statusAktif === $status->value ? 'bg-on-primary/20' : $angkaTab[$status->value] }}">{{ $jumlah($status) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('warga.reports.index') }}" class="grid grid-cols-1 gap-space-sm pt-space-xs md:grid-cols-12">
            @if ($statusAktif !== '')
                <input type="hidden" name="status" value="{{ $statusAktif }}">
            @endif
            <div class="relative md:col-span-12 xl:col-span-6">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[20px] text-on-surface-variant" />
                <input type="search" name="q" value="{{ $isi('q') }}" aria-label="Cari laporan" placeholder="Cari berdasarkan kode, judul, nama jalan, atau gampong..." class="h-11 w-full rounded-lg bg-surface pr-space-md pl-10 text-body-md text-on-surface transition-all placeholder:text-outline focus:ring-2 focus:ring-secondary focus:outline-none">
            </div>
            <div class="md:col-span-4 xl:col-span-2">
                <select name="type" aria-label="Kategori" data-autosubmit class="{{ $pilihan }}">
                    <option value="">Semua Kategori</option>
                    @foreach (\App\Models\Category::TYPES as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($isi('type') === $nilai)>Kerusakan {{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4 xl:col-span-2">
                <select name="district" aria-label="Kecamatan" data-autosubmit class="{{ $pilihan }}">
                    <option value="">Wilayah Pidie</option>
                    @foreach (config('jalankita.districts') as $district)
                        <option value="{{ $district }}" @selected($isi('district') === $district)>{{ $district }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4 xl:col-span-2">
                <select name="sort" aria-label="Urutan" data-autosubmit class="{{ $pilihan }}">
                    <option value="terbaru">Terbaru</option>
                    <option value="terlama" @selected($isi('sort') === 'terlama')>Terlama</option>
                </select>
            </div>
            <button type="submit" class="sr-only">Cari</button>
        </form>
    </section>

    {{-- Tabel laporan --}}
    <section class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left max-md:block">
                <thead class="max-md:hidden">
                    <tr class="bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase">
                        <th class="{{ $th }}">Kode Laporan</th>
                        <th class="{{ $th }}">Foto &amp; Judul Kerusakan</th>
                        <th class="{{ $th }} hidden whitespace-nowrap 2xl:table-cell">Tanggal Lapor</th>
                        <th class="{{ $th }}">Status &amp; Progres</th>
                        <th class="{{ $th }} no-print text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container text-body-md max-md:block">
                    @forelse ($reports as $report)
                        @php
                            [$warnaStatus, $ikonStatus, $bar] = $gaya[$report->status->value];
                            $jembatan = $report->category->object_type === 'jembatan';
                            $foto = $report->photos->first();
                            $catatan = $report->histories->whereNotNull('notes')->last()?->notes;
                        @endphp
                        <tr class="transition-colors hover:bg-surface/60 max-md:block max-md:py-space-sm">
                            <td class="{{ $td }}">
                                <span class="block font-mono text-[13px] font-bold whitespace-nowrap text-primary">{{ $report->code }}</span>
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-label-sm {{ $jembatan ? 'bg-tertiary-fixed text-on-tertiary-fixed-variant' : 'bg-secondary-fixed/50 text-on-secondary-fixed-variant' }}">
                                    <x-icon :name="$jembatan ? 'video_file' : 'alt_route'" class="text-[13px]" /> {{ $report->category->typeLabel() }}
                                </span>
                                <span class="mt-space-xs block text-body-sm whitespace-nowrap text-on-surface-variant 2xl:hidden">{{ $report->created_at->translatedFormat('d M Y') }}<br class="max-md:hidden"> {{ $report->created_at->format('H:i') }} WIB</span>
                            </td>
                            <td class="{{ $td }} md:w-full md:max-w-0">
                                <div class="flex items-start gap-space-sm">
                                    <div class="flex h-14 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface-container text-outline">
                                        @if ($foto)
                                            <img src="{{ route('photos.report', $foto) }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                        @else
                                            <x-icon name="image" />
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="line-clamp-2 font-headline-sm text-headline-sm leading-snug text-primary">{{ $report->title }}</h2>
                                        <p class="mt-1 flex items-center gap-1 text-body-sm text-on-surface-variant">
                                            <x-icon name="location_on" class="shrink-0 text-[15px] text-secondary" />
                                            <span class="truncate">{{ $report->location_name }}, {{ $report->village }}, Kec. {{ $report->district }}</span>
                                        </p>
                                        <p class="mt-1 truncate font-mono text-[11px] text-outline">GPS: {{ number_format($report->latitude, 4) }}, {{ number_format($report->longitude, 4) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden px-space-md py-space-md align-top whitespace-nowrap 2xl:table-cell">
                                <span class="block text-label-md text-on-surface">{{ $report->created_at->translatedFormat('d M Y') }}</span>
                                <span class="text-body-sm text-on-surface-variant">{{ $report->created_at->format('H:i') }} WIB</span>
                            </td>
                            <td class="{{ $td }}">
                                <div class="space-y-1.5 md:w-56">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-sm font-semibold {{ $warnaStatus }}">
                                        @if ($ikonStatus)
                                            <x-icon :name="$ikonStatus" class="text-[14px]" />
                                        @else
                                            <span class="h-2 w-2 animate-pulse rounded-full bg-current"></span>
                                        @endif
                                        {{ $report->status->label() }}
                                    </span>
                                    @if ($catatan)
                                        <p class="line-clamp-3 text-body-sm text-on-surface-variant">{{ $catatan }}</p>
                                    @endif
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container">
                                        <div class="h-full rounded-full {{ $bar }}"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="{{ $td }} no-print text-right whitespace-nowrap max-md:text-left">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('warga.reports.show', ['report' => $report, 'cetak' => 1]) }}" title="Cetak tanda terima" aria-label="Cetak tanda terima {{ $report->code }}" class="flex rounded-lg p-2 text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary">
                                        <x-icon name="receipt_long" class="text-[20px]" />
                                    </a>
                                    <a href="{{ route('warga.reports.show', $report) }}" class="inline-flex items-center gap-1 rounded-lg bg-surface-container px-3 py-1.5 text-label-md text-primary transition-colors hover:bg-surface-container-high">
                                        Detail <x-icon name="arrow_forward" class="text-[16px]" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="max-md:block">
                            <td colspan="5" class="px-space-md py-12 text-center max-md:block">
                                <x-icon name="inbox" class="text-[40px] text-outline" />
                                <p class="mt-space-sm font-headline-sm text-headline-sm text-primary">{{ $sedangDisaring ? 'Tidak ada laporan yang cocok' : 'Belum ada laporan' }}</p>
                                <a href="{{ $sedangDisaring ? route('warga.reports.index') : route('warga.reports.create') }}" class="mt-space-sm inline-block text-label-lg text-secondary underline">{{ $sedangDisaring ? 'Hapus semua filter' : 'Buat laporan pertama Anda' }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col justify-between gap-space-md border-t border-surface-container-high bg-surface p-space-md sm:flex-row sm:items-center">
            <div class="text-body-sm text-on-surface-variant">
                Menampilkan <span class="font-semibold text-primary">{{ $reports->firstItem() ?? 0 }} - {{ $reports->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-primary">{{ $reports->total() }}</span> laporan
            </div>
            <nav class="no-print flex items-center gap-space-xs self-center" aria-label="Halaman">
                @if ($reports->onFirstPage())
                    <span class="{{ $tombolHalaman }} bg-surface-container-lowest text-outline-variant"><x-icon name="chevron_left" class="text-[18px]" /></span>
                @else
                    <a href="{{ $reports->previousPageUrl() }}" aria-label="Halaman sebelumnya" class="{{ $tombolHalaman }} bg-surface-container-lowest text-primary hover:bg-surface-container"><x-icon name="chevron_left" class="text-[18px]" /></a>
                @endif

                @foreach ($reports->getUrlRange(max(1, $reports->currentPage() - 2), min($reports->lastPage(), $reports->currentPage() + 2)) as $halaman => $url)
                    <a href="{{ $url }}" class="{{ $tombolHalaman }} {{ $halaman === $reports->currentPage() ? 'bg-primary font-bold text-on-primary shadow-sm' : 'bg-surface-container-lowest text-primary hover:bg-surface-container' }}">{{ $halaman }}</a>
                @endforeach

                @if ($reports->hasMorePages())
                    <a href="{{ $reports->nextPageUrl() }}" aria-label="Halaman berikutnya" class="{{ $tombolHalaman }} bg-surface-container-lowest text-primary hover:bg-surface-container"><x-icon name="chevron_right" class="text-[18px]" /></a>
                @else
                    <span class="{{ $tombolHalaman }} bg-surface-container-lowest text-outline-variant"><x-icon name="chevron_right" class="text-[18px]" /></span>
                @endif
            </nav>
        </div>
    </section>

    {{-- Privasi --}}
    <section class="flex items-start gap-space-md rounded-xl bg-surface-container p-space-md shadow-sm">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-highest text-secondary">
            <x-icon name="verified_user" class="text-[22px]" />
        </div>
        <div class="space-y-1">
            <h2 class="font-headline-sm text-headline-sm text-primary">Informasi Privasi Data Pelapor</h2>
            <p class="text-body-sm text-on-surface-variant">Daftar laporan di atas hanya dapat dilihat melalui akun Anda (<span class="font-semibold text-primary">{{ $nama }}</span>) dan oleh admin JalanKita. Foto laporan disimpan secara privat dan tidak ditampilkan kepada umum.</p>
        </div>
    </section>
</div>
@endsection