@extends('layouts.dashboard')

@section('title', 'Statistik dan Laporan')

@section('content')
@php
    use App\Enums\ReportStatus;

    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $desimal = fn ($nilai) => number_format((float) $nilai, 1, ',', '.');
    $persen = fn ($nilai, $dari) => $dari ? round($nilai / $dari * 100, 1) : 0;
    $jumlah = fn (ReportStatus $status) => (int) ($byStatus[$status->value] ?? 0);

    $selesai = $jumlah(ReportStatus::Selesai);
    $menunggu = $jumlah(ReportStatus::Menunggu);
    $belum = $menunggu + $jumlah(ReportStatus::Diverifikasi) + $jumlah(ReportStatus::Proses);
    $diterima = $total - $jumlah(ReportStatus::Ditolak);

    $tombol = 'inline-flex items-center gap-2 rounded-xl bg-surface-container px-3.5 py-2 text-label-lg text-on-surface shadow-sm transition-all hover:bg-surface-container-high';
    $input = 'h-10 w-full rounded-lg bg-surface-container-low px-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';
    $panel = 'break-inside-avoid rounded-xl bg-surface-container-lowest p-space-md shadow-sm';
    $judulPanel = 'flex items-center justify-between gap-space-sm border-b border-[#E5EAF0] pb-space-sm';
    $kepala = 'bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase';

    $kartu = [
        ['Total Laporan', $angka($total), 'assignment', $angka($byType['jalan'] ?? 0).' jalan • '.$angka($byType['jembatan'] ?? 0).' jembatan', 'folder_shared', 'text-on-surface-variant', 'text-on-surface', 'text-secondary', 'bg-surface-container text-primary'],
        ['Selesai Ditangani', $angka($selesai), 'verified', $desimal($persen($selesai, $diterima)).'% dari laporan diterima', 'task_alt', 'text-secondary', 'text-secondary', 'text-on-surface-variant', 'bg-secondary-fixed text-secondary'],
        ['Belum Selesai', $angka($belum), 'priority_high', $angka($menunggu).' menunggu verifikasi', 'pending_actions', 'text-on-tertiary-container', 'text-tertiary', 'text-error', 'bg-tertiary-fixed text-tertiary'],
        ['Rata-rata Penyelesaian', $measured ? $desimal($averageDays).' hari' : '-', 'info', $measured ? 'Dari '.$angka($measured).' laporan selesai' : 'Belum ada laporan selesai', 'schedule', 'text-on-surface-variant', 'text-on-surface', 'text-on-surface-variant', 'bg-surface-container-high text-secondary'],
    ];

    $warna = [
        'menunggu_verifikasi' => 'bg-tertiary-fixed-dim',
        'diverifikasi' => 'bg-secondary-container',
        'dalam_proses' => 'bg-primary',
        'selesai' => 'bg-secondary',
        'ditolak' => 'bg-error',
    ];

    $hariIni = now()->toDateString();
    $preset = [
        ['Semua Waktu', null, null],
        ['Bulan Ini', now()->startOfMonth()->toDateString(), $hariIni],
        ['3 Bulan Terakhir', now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), $hariIni],
        ['Tahun Ini', now()->startOfYear()->toDateString(), $hariIni],
    ];

    $wilayah = array_filter(['district' => $district, 'type' => $type]);
    $saringan = array_filter(['dari' => $from, 'sampai' => $until]) + $wilayah;
    $puncak = max(1, (int) $trend->max('total'));
@endphp

<div class="flex flex-col gap-space-md [&_*]:[print-color-adjust:exact] print:-mt-16">
    {{-- Judul dan tombol aksi --}}
    <div class="flex flex-col gap-space-md xl:flex-row xl:items-center xl:justify-between">
        <div>
            <div class="no-print mb-1 flex items-center gap-space-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-2.5 py-0.5 text-label-sm font-semibold text-on-secondary-container">
                    <span class="h-1.5 w-1.5 rounded-full bg-secondary"></span> Sistem Informasi Bina Marga &amp; Jembatan
                </span>
            </div>
            <h1 class="text-headline-lg text-primary">Statistik dan Laporan</h1>
            <p class="mt-0.5 text-body-md text-on-surface-variant">Rekapitulasi kerusakan jalan dan jembatan Kabupaten Pidie &bull; <span class="font-semibold text-on-surface">{{ $periodLabel }}</span> &bull; {{ $district ? 'Kecamatan '.$district : 'Semua Kecamatan' }}{{ $type ? ' • '.ucfirst($type) : '' }}</p>
            <p class="hidden text-label-sm text-on-surface-variant print:block">Dicetak dari JalanKita pada {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-space-sm xl:shrink-0 xl:flex-nowrap">
            <a href="{{ route('admin.statistics', ['ekspor' => 'rekap'] + $saringan) }}" class="{{ $tombol }}"><x-icon name="table_view" class="text-[18px] text-secondary" /> Unduh Rekap</a>
            <a href="{{ route('admin.reports.index', ['ekspor' => 'excel'] + $saringan) }}" class="{{ $tombol }}"><x-icon name="download" class="text-[18px] text-secondary" /> Data Rinci</a>
            <button type="button" data-print class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-label-lg text-on-primary shadow-md transition-all hover:bg-primary-container">
                <x-icon name="print" class="text-[18px]" /> Cetak Laporan (PDF)
            </button>
        </div>
    </div>

    {{-- Periode dan filter --}}
    <div class="no-print flex flex-col gap-space-md {{ $panel }}">
        <div class="{{ $judulPanel }} flex-wrap">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($preset as [$nama, $awal, $akhirnya])
                    @php $dipilih = $from === $awal && $until === $akhirnya; @endphp
                    <a href="{{ route('admin.statistics', array_filter(['dari' => $awal, 'sampai' => $akhirnya]) + $wilayah) }}" @if ($dipilih) aria-current="true" @endif
                       class="rounded-lg px-3.5 py-1.5 text-label-md transition-all {{ $dipilih ? 'bg-primary font-semibold text-on-primary' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">{{ $nama }}</a>
                @endforeach
            </div>
            <a href="{{ route('admin.statistics') }}" class="inline-flex items-center gap-1 px-2 py-1 text-label-sm text-outline hover:text-error">
                <x-icon name="clear_all" class="text-[16px]" /> Reset
            </a>
        </div>
        <form method="GET" action="{{ route('admin.statistics') }}" class="grid grid-cols-1 items-end gap-space-sm sm:grid-cols-2 lg:grid-cols-5">
            <label class="text-label-sm text-on-surface-variant">Dari Tanggal
                <input type="date" name="dari" value="{{ $from }}" class="{{ $input }} mt-1">
            </label>
            <label class="text-label-sm text-on-surface-variant">Sampai Tanggal
                <input type="date" name="sampai" value="{{ $until }}" class="{{ $input }} mt-1">
            </label>
            <label class="text-label-sm text-on-surface-variant">Kecamatan
                <select name="district" class="{{ $input }} mt-1 cursor-pointer">
                    <option value="">Semua Kecamatan</option>
                    @foreach (config('jalankita.districts') as $nama)
                        <option value="{{ $nama }}" @selected($district === $nama)>{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-label-sm text-on-surface-variant">Infrastruktur
                <select name="type" class="{{ $input }} mt-1 cursor-pointer">
                    <option value="">Jalan &amp; Jembatan</option>
                    <option value="jalan" @selected($type === 'jalan')>Jalan</option>
                    <option value="jembatan" @selected($type === 'jembatan')>Jembatan</option>
                </select>
            </label>
            <button type="submit" class="h-10 rounded-lg bg-primary px-space-md text-label-md text-on-primary hover:bg-primary-container">Terapkan Filter</button>
        </form>
    </div>

    {{-- Empat kartu ringkasan --}}
    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
        @foreach ($kartu as [$judul, $nilai, $ikonKet, $keterangan, $ikon, $warnaJudul, $warnaAngka, $warnaKet, $kotak])
            <div class="flex items-center justify-between gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
                <div>
                    <p class="text-label-sm tracking-wider uppercase {{ $warnaJudul }}">{{ $judul }}</p>
                    <p class="mt-1 font-display text-headline-lg font-bold {{ $warnaAngka }}">{{ $nilai }}</p>
                    <div class="mt-1 flex items-center gap-1 text-label-sm {{ $warnaKet }}">
                        <x-icon :name="$ikonKet" class="text-[16px]" /> <span>{{ $keterangan }}</span>
                    </div>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl print:hidden {{ $kotak }}">
                    <x-icon :name="$ikon" class="text-[24px]" />
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tren bulanan dan komposisi status --}}
    <div class="grid grid-cols-1 gap-space-md xl:grid-cols-3">
        <section class="flex flex-col xl:col-span-2 {{ $panel }}">
            <div class="{{ $judulPanel }} flex-wrap">
                <div>
                    <h2 class="text-headline-sm text-on-surface">Tren Laporan Bulanan</h2>
                    <p class="text-body-sm text-on-surface-variant">{{ $trend->count() }} bulan terakhir pada periode terpilih</p>
                </div>
                <div class="flex items-center gap-space-sm text-label-sm text-on-surface-variant">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-primary"></span> Laporan masuk</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-secondary-container"></span> Sudah selesai</span>
                </div>
            </div>
            <div class="mt-space-md flex min-h-56 flex-1 items-stretch gap-1 sm:gap-2">
                @foreach ($trend as $bulan)
                    <div class="flex min-w-0 flex-1 flex-col items-center gap-1" title="{{ $bulan['month'] }} {{ $bulan['year'] }}: {{ $bulan['total'] }} masuk, {{ $bulan['done'] }} selesai">
                        <span class="font-mono text-label-sm font-semibold text-on-surface">{{ $bulan['total'] }}</span>
                        <div class="relative w-full flex-1 border-b border-[#E5EAF0]">
                            <div class="absolute inset-0 flex items-end justify-center gap-0.5">
                                <span class="w-1/2 max-w-5 rounded-t bg-primary" style="height: {{ $persen($bulan['total'], $puncak) }}%"></span>
                                <span class="w-1/2 max-w-5 rounded-t bg-secondary-container" style="height: {{ $persen($bulan['done'], $puncak) }}%"></span>
                            </div>
                        </div>
                        <span class="text-center text-label-sm text-outline">{{ $bulan['month'] }}<br>{{ substr($bulan['year'], 2) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="{{ $panel }}">
            <div class="{{ $judulPanel }}">
                <div>
                    <h2 class="text-headline-sm text-on-surface">Komposisi Status</h2>
                    <p class="text-body-sm text-on-surface-variant">Posisi penanganan saat ini</p>
                </div>
                <x-icon name="pie_chart" class="text-secondary" />
            </div>
            <div class="mt-space-md flex h-3 w-full overflow-hidden rounded-full bg-surface-container">
                @foreach (ReportStatus::cases() as $status)
                    <div class="h-full {{ $warna[$status->value] }}" style="width: {{ $persen($jumlah($status), $total) }}%" title="{{ $status->label() }}"></div>
                @endforeach
            </div>
            <ul class="mt-space-sm flex flex-col gap-2">
                @foreach (ReportStatus::cases() as $status)
                    <li class="flex items-center justify-between gap-2 rounded-lg bg-surface-container-low p-2.5">
                        <span class="flex items-center gap-2 text-label-md text-on-surface"><span class="h-2.5 w-2.5 rounded-full {{ $warna[$status->value] }}"></span> {{ $status->label() }}</span>
                        <span class="text-label-md text-on-surface"><span class="font-mono font-bold">{{ $angka($jumlah($status)) }}</span> <span class="text-label-sm text-secondary">{{ $desimal($persen($jumlah($status), $total)) }}%</span></span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Rekap kategori --}}
    <section class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="px-space-md pt-space-md pb-space-sm">
            <h2 class="text-headline-sm text-on-surface">Rekapitulasi per Kategori Kerusakan</h2>
            <p class="text-body-sm text-on-surface-variant">Diurutkan dari kategori yang paling sering dilaporkan</p>
        </div>
        <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full min-w-[640px] border-collapse text-left print:min-w-0">
                <thead>
                    <tr class="{{ $kepala }}">
                        <th class="py-3 pr-space-sm pl-space-lg">Kategori</th>
                        <th class="px-space-sm py-3">Infrastruktur</th>
                        <th class="px-space-sm py-3 text-right">Jumlah</th>
                        <th class="px-space-sm py-3 text-right">Selesai</th>
                        <th class="py-3 pr-space-lg pl-space-sm">Porsi dari Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 text-body-sm">
                    @forelse ($byCategory as $baris)
                        <tr>
                            <td class="py-3 pr-space-sm pl-space-lg font-medium text-on-surface">{{ $baris['name'] }}</td>
                            <td class="px-space-sm py-3"><span class="rounded bg-surface-container px-2 py-0.5 text-[10px] font-bold text-on-surface-variant uppercase">{{ $baris['type'] }}</span></td>
                            <td class="px-space-sm py-3 text-right font-mono font-semibold text-on-surface">{{ $angka($baris['total']) }}</td>
                            <td class="px-space-sm py-3 text-right font-mono text-secondary">{{ $angka($baris['done']) }}</td>
                            <td class="py-3 pr-space-lg pl-space-sm">
                                <div class="flex items-center gap-2">
                                    <span class="h-1.5 w-32 overflow-hidden rounded-full bg-surface-container"><span class="block h-full rounded-full bg-secondary" style="width: {{ $persen($baris['total'], $total) }}%"></span></span>
                                    <span class="text-label-sm text-on-surface-variant">{{ $desimal($persen($baris['total'], $total)) }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-space-lg py-space-lg text-center text-on-surface-variant">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Rekap kecamatan --}}
    <section class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="px-space-md pt-space-md pb-space-sm">
            <h2 class="text-headline-sm text-on-surface">Rekapitulasi per Kecamatan</h2>
            <p class="text-body-sm text-on-surface-variant">Hanya kecamatan yang memiliki laporan pada periode terpilih</p>
        </div>
        <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full min-w-[820px] border-collapse text-left print:min-w-0">
                <thead>
                    <tr class="{{ $kepala }}">
                        <th class="py-3 pr-space-sm pl-space-lg">Kecamatan</th>
                        <th class="px-space-sm py-3 text-right">Total</th>
                        @foreach (ReportStatus::cases() as $status)
                            <th class="px-space-sm py-3 text-right">{{ $status->label() }}</th>
                        @endforeach
                        <th class="py-3 pr-space-lg pl-space-sm text-right">% Selesai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 text-body-sm">
                    @forelse ($byDistrict as $baris)
                        <tr class="break-inside-avoid">
                            <td class="py-3 pr-space-sm pl-space-lg font-medium text-on-surface">{{ $baris['district'] }}</td>
                            <td class="px-space-sm py-3 text-right font-mono font-semibold text-on-surface">{{ $angka($baris['total']) }}</td>
                            @foreach (ReportStatus::cases() as $status)
                                <td class="px-space-sm py-3 text-right font-mono text-on-surface-variant">{{ $angka($baris['status'][$status->value] ?? 0) }}</td>
                            @endforeach
                            <td class="py-3 pr-space-lg pl-space-sm text-right font-semibold text-secondary">{{ $desimal($persen($baris['status'][ReportStatus::Selesai->value] ?? 0, $baris['total'] - ($baris['status'][ReportStatus::Ditolak->value] ?? 0))) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-space-lg py-space-lg text-center text-on-surface-variant">Belum ada laporan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="bg-surface-container-low/60 px-space-lg py-3 text-label-sm text-on-surface-variant">Persentase selesai dihitung dari laporan yang tidak ditolak.</p>
    </section>
</div>
@endsection