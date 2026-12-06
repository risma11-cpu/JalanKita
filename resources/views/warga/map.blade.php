@extends('layouts.dashboard')

@section('title', 'Peta Laporan Saya')

@section('content')
@php
    use App\Enums\ReportStatus;

    $jumlah = $reports->countBy(fn ($report) => $report->status->value);
    $pin = [
        'menunggu_verifikasi' => ['bg-tertiary-fixed-dim text-on-tertiary-fixed', 'hourglass_top'],
        'diverifikasi' => ['bg-secondary-container text-on-secondary-fixed', 'fact_check'],
        'dalam_proses' => ['bg-primary text-on-primary', 'engineering'],
        'selesai' => ['bg-secondary text-on-secondary', 'check_circle'],
        'ditolak' => ['bg-error text-white', 'block'],
    ];
    $chip = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-surface-container-low px-2.5 py-1.5 text-label-sm text-on-surface-variant transition-colors hover:bg-surface-container aria-pressed:bg-primary-container aria-pressed:text-on-primary';
    $kontrol = 'flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg bg-surface-container-lowest text-primary shadow-md hover:bg-surface-container';
    $tinggi = 'lg:h-[max(26rem,calc(100vh-11.5rem))]';
    $singkat = ['menunggu_verifikasi' => 'Menunggu', 'diverifikasi' => 'Diverifikasi', 'dalam_proses' => 'Proses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
@endphp

<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-space-md sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-primary">Peta Laporan Saya</h1>
            <p class="flex items-center gap-1.5 text-body-md text-on-surface-variant">
                <x-icon name="lock" class="text-[16px] text-secondary" /> Hanya laporan milik Anda yang ditampilkan.
            </p>
        </div>
        <a href="{{ route('warga.reports.create') }}" class="inline-flex shrink-0 items-center justify-center gap-space-sm rounded-xl bg-primary-container px-space-lg py-2.5 text-label-lg text-on-primary shadow-sm transition-all hover:bg-primary">
            <x-icon name="add_circle" class="text-[20px]" /> Buat Laporan Baru
        </a>
    </div>

    <div class="grid grid-cols-1 gap-space-md lg:grid-cols-12" data-my-map>
        {{-- Peta --}}
        <section class="relative isolate h-[26rem] min-w-0 overflow-hidden rounded-xl bg-surface-container shadow-sm lg:col-span-7 xl:col-span-8 {{ $tinggi }}">
            <div class="absolute inset-0 z-0" data-my-map-canvas
                 data-lat="{{ config('jalankita.map.lat') }}"
                 data-lng="{{ config('jalankita.map.lng') }}"
                 data-zoom="{{ config('jalankita.map.zoom') }}"></div>

            <div class="absolute top-3 right-3 z-10 flex flex-col gap-1.5">
                <button type="button" class="{{ $kontrol }}" data-my-zoom="1" title="Perbesar" aria-label="Perbesar"><x-icon name="add" class="text-[20px]" /></button>
                <button type="button" class="{{ $kontrol }}" data-my-zoom="-1" title="Perkecil" aria-label="Perkecil"><x-icon name="remove" class="text-[20px]" /></button>
                <button type="button" class="{{ $kontrol }}" data-my-fit title="Tampilkan semua titik" aria-label="Tampilkan semua titik"><x-icon name="center_focus_strong" class="text-[20px]" /></button>
            </div>
        </section>

        {{-- Daftar laporan --}}
        <aside class="flex min-h-0 min-w-0 flex-col gap-space-sm rounded-xl bg-surface-container-lowest p-space-md shadow-sm lg:col-span-5 xl:col-span-4 {{ $tinggi }}">
            <div class="flex items-center justify-between gap-space-sm">
                <h2 class="text-headline-sm text-on-surface">Titik Laporan</h2>
                <span class="rounded-full bg-surface-container px-2.5 py-0.5 text-label-sm text-on-surface-variant"><span data-my-count>{{ $reports->count() }}</span> dari {{ $reports->count() }}</span>
            </div>

            @if ($reports->isNotEmpty())
                <label class="relative block">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[18px] text-outline" />
                    <input type="search" data-my-search aria-label="Cari laporan saya" placeholder="Cari judul, lokasi, atau nomor..." class="h-10 w-full rounded-lg bg-surface-container-low pr-3 pl-10 text-body-sm text-on-surface placeholder:text-outline focus:ring-2 focus:ring-secondary focus:outline-none">
                </label>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" class="{{ $chip }}" data-my-status="" aria-pressed="true">Semua</button>
                    @foreach (ReportStatus::cases() as $status)
                        <button type="button" class="{{ $chip }}" data-my-status="{{ $status->value }}" aria-pressed="false">
                            <span class="h-2 w-2 rounded-full ring-1 ring-white/60 {{ $pin[$status->value][0] }}"></span>
                            {{ $singkat[$status->value] }} <span class="font-mono font-bold">{{ $jumlah[$status->value] ?? 0 }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <ul class="relative flex max-h-[28rem] min-h-0 flex-1 flex-col gap-2 overflow-y-auto p-0.5 lg:max-h-none" data-my-list>
                @forelse ($reports as $report)
                    @php
                        $desa = preg_replace('/^(gampong|desa)\s+/i', '', $report->village);
                        $foto = $report->photos->first();
                    @endphp
                    <li class="shrink-0 rounded-lg bg-surface-container-low ring-secondary transition-shadow aria-[current=true]:ring-2" data-my-item
                        data-lat="{{ $report->latitude }}" data-lng="{{ $report->longitude }}" data-status="{{ $report->status->value }}" data-title="{{ $report->title }}"
                        data-search="{{ mb_strtolower(implode(' ', [$report->code, $report->title, $report->location_name, $desa, $report->district, $report->category->name])) }}">
                        <button type="button" class="block w-full cursor-pointer rounded-t-lg p-3 pb-1.5 text-left hover:bg-surface-container" data-my-focus>
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-mono text-label-sm font-bold text-secondary">{{ $report->code }}</span>
                                <x-status-badge :status="$report->status" />
                            </span>
                            <span class="mt-1 line-clamp-2 text-label-lg break-words text-on-surface">{{ $report->title }}</span>
                            <span class="mt-0.5 flex items-start gap-1 text-body-sm text-on-surface-variant">
                                <x-icon name="location_on" class="mt-0.5 text-[14px]" />
                                <span class="min-w-0 break-words">{{ $report->location_name }}, Gampong {{ $desa }}, Kec. {{ $report->district }}</span>
                            </span>
                        </button>
                        <div class="flex items-center justify-between gap-2 px-3 pb-2.5 text-label-sm text-outline">
                            <span>{{ $report->created_at->translatedFormat('d M Y') }}</span>
                            <a href="{{ route('warga.reports.show', $report) }}" class="inline-flex items-center gap-0.5 font-semibold text-secondary hover:underline">Detail <x-icon name="chevron_right" class="text-[16px]" /></a>
                        </div>

                        {{-- Isi balon peta; disalin oleh JavaScript saat titik dibuka. --}}
                        <template data-my-popup>
                            <div class="flex w-56 flex-col gap-1.5">
                                @if ($foto)
                                    <img src="{{ route('photos.report', $foto) }}" alt="Foto laporan {{ $report->code }}" class="h-24 w-full rounded-lg bg-surface-container object-cover">
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-label-sm font-bold text-secondary">{{ $report->code }}</span>
                                    <x-status-badge :status="$report->status" />
                                </div>
                                <div class="line-clamp-2 text-label-lg break-words text-on-surface">{{ $report->title }}</div>
                                <div class="text-body-sm text-on-surface-variant">{{ $report->category->name }} &bull; Kec. {{ $report->district }}</div>
                                <a href="{{ route('warga.reports.show', $report) }}" class="mt-1 block rounded-lg bg-primary py-2 text-center text-label-md text-on-primary! hover:bg-primary-container">Lihat Detail</a>
                            </div>
                        </template>
                    </li>
                @empty
                    <li class="flex flex-1 flex-col items-center justify-center gap-space-sm py-space-xl text-center">
                        <x-icon name="add_location_alt" class="text-[40px] text-outline" />
                        <span class="text-label-lg text-on-surface">Belum ada titik laporan</span>
                        <span class="text-body-sm text-on-surface-variant">Titik akan muncul setelah Anda mengirim laporan.</span>
                        <a href="{{ route('warga.reports.create') }}" class="text-label-md text-secondary hover:underline">Buat laporan pertama</a>
                    </li>
                @endforelse
                <li class="py-space-lg text-center text-body-sm text-on-surface-variant" data-my-empty hidden>Tidak ada laporan yang cocok.</li>
            </ul>
        </aside>

        @foreach ($pin as $status => [$warna, $ikon])
            <template data-my-pin="{{ $status }}">
                <div class="absolute flex -translate-x-1/2 -translate-y-full flex-col items-center">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white shadow-lg {{ $warna }}">
                        <x-icon :name="$ikon" class="text-[18px]" />
                    </div>
                    <div class="-mt-1.5 h-2.5 w-2.5 rotate-45 {{ $warna }}"></div>
                </div>
            </template>
        @endforeach
    </div>
</div>
@endsection