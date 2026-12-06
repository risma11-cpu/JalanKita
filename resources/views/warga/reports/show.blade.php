@extends('layouts.dashboard')
@section('title', $report->code)

@section('content')
@php
    $s = \App\Enums\ReportStatus::class;
    $status = $report->status;
    $alur = [$s::Menunggu, $s::Diverifikasi, $s::Proses, $s::Selesai];
    $ditolak = $status === $s::Ditolak;
    $final = $ditolak || $status === $s::Selesai;
    $posisi = $ditolak ? 4 : array_search($status, $alur, true) + 1;
    $mendatang = $ditolak ? [] : array_slice($alur, $posisi);
    $jembatan = $report->category->object_type === 'jembatan';

    $judulTahap = [
        $s::Menunggu->value => 'Laporan Diterima',
        $s::Diverifikasi->value => 'Laporan Diverifikasi',
        $s::Proses->value => 'Dalam Proses Penanganan',
        $s::Selesai->value => 'Penanganan Selesai',
        $s::Ditolak->value => 'Laporan Ditolak',
    ];

    $tahapBerikut = [
        $s::Diverifikasi->value => ['Verifikasi Admin', 'Admin memeriksa foto, lokasi, dan keterangan laporan.'],
        $s::Proses->value => ['Dalam Proses Penanganan', 'Admin menandai laporan Dalam Proses beserta catatan tindak lanjut.'],
        $s::Selesai->value => ['Penyelesaian', 'Admin menandai laporan Selesai sebagai status administratif di JalanKita.'],
    ];

    // Catatan terbaru dari admin (entri pertama berasal dari sistem saat laporan dikirim).
    $catatan = $report->histories->filter(fn ($h) => $h->old_status !== null && filled($h->notes))->last();

    $jumlahFoto = $report->photos->count() + $report->followUpPhotos->count();
    $arahLintang = $report->latitude >= 0 ? 'N' : 'S';
    $arahBujur = $report->longitude >= 0 ? 'E' : 'W';

    $kartu = 'rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm';
    $titik = 'absolute top-0 -left-[30px] flex h-6 w-6 items-center justify-center rounded-full ring-4 ring-surface-container-lowest';
    $tombol = 'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-label-lg shadow-sm transition-colors';
    $nomor = 0;
@endphp

<div class="mx-auto flex w-full max-w-[1440px] flex-col gap-space-lg pb-space-xl">
    {{-- Kepala halaman --}}
    <div class="flex flex-col gap-space-sm">
        <nav aria-label="Breadcrumb" class="no-print flex flex-wrap items-center gap-space-xs text-label-md text-on-surface-variant">
            <a href="{{ route('warga.dashboard') }}" class="flex items-center gap-1 transition-colors hover:text-primary">
                <x-icon name="home" class="text-[16px]" /> Portal Warga
            </a>
            <span class="text-outline-variant">/</span>
            <a href="{{ route('warga.reports.index') }}" class="transition-colors hover:text-primary">Laporan Saya</a>
            <span class="text-outline-variant">/</span>
            <span class="font-semibold text-primary">Detail Laporan #{{ $report->code }}</span>
        </nav>

        <div class="flex flex-col justify-between gap-space-md pt-space-xs xl:flex-row xl:items-center">
            <div class="flex min-w-0 flex-col gap-space-xs">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <h1 class="font-headline-xl-mobile text-headline-xl-mobile break-words text-primary md:font-headline-xl md:text-headline-xl">{{ $report->title }}</h1>
                    <span class="rounded-full bg-surface-container-high px-3 py-1 text-label-sm font-semibold tracking-wider text-[#334863] uppercase">#{{ $report->code }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-space-sm pt-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-low px-3 py-1 text-label-md text-secondary">
                        <x-icon :name="$jembatan ? 'video_file' : 'edit_road'" class="text-[16px]" /> Kerusakan {{ $report->category->typeLabel() }}
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-label-sm {{ $status->badgeClass() }}">
                        <span class="relative flex h-2 w-2">
                            @unless ($final)
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-current opacity-75"></span>
                            @endunless
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-current"></span>
                        </span>
                        {{ $status->label() }}
                    </span>
                    <span class="flex items-center gap-1 text-body-sm text-on-surface-variant">
                        <x-icon name="schedule" class="text-[15px]" /> Diperbarui {{ $report->updated_at->diffForHumans() }}
                    </span>
                </div>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-space-sm">
                <a href="{{ route('warga.reports.index') }}" class="{{ $tombol }} bg-surface-container-lowest text-secondary hover:bg-surface-container">
                    <x-icon name="arrow_back" class="text-[18px]" /> Kembali ke Laporan Saya
                </a>
                <button type="button" data-print class="{{ $tombol }} bg-primary-container text-on-primary hover:bg-primary">
                    <x-icon name="print" class="text-[18px]" /> Cetak Bukti (PDF)
                </button>
                @can('update', $report)
                    <form method="POST" action="{{ route('warga.reports.destroy', $report) }}" data-confirm="Hapus laporan ini beserta fotonya? Tindakan ini tidak dapat dibatalkan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="{{ $tombol }} bg-error-container text-on-error-container hover:bg-error hover:text-white">
                            <x-icon name="delete" class="text-[18px]" /> Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
        <div class="flex min-w-0 flex-col gap-space-lg lg:col-span-8">
            {{-- Riwayat status --}}
            <section class="{{ $kartu }}">
                <div class="flex flex-col justify-between gap-2 pb-space-md sm:flex-row sm:items-center">
                    <div>
                        <h2 class="font-headline-md text-headline-md text-primary">Riwayat Status &amp; Progres Penanganan</h2>
                        <p class="text-body-sm text-on-surface-variant">Pantauan kronologis penanganan laporan Anda</p>
                    </div>
                    <div class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full px-3 py-1 text-label-sm font-semibold {{ $ditolak ? 'bg-error-container text-on-error-container' : 'bg-[#E8F5EF] text-[#1A6746]' }}">
                        <x-icon :name="$status->icon()" class="text-[16px]" />
                        {{ $final ? ($ditolak ? 'Laporan ditolak' : 'Penanganan selesai') : "Tahap {$posisi} dari 4" }}
                    </div>
                </div>

                <ol class="relative mt-space-sm space-y-7 pl-6 before:absolute before:top-2 before:bottom-2 before:left-[11px] before:w-[2px] before:bg-surface-container">
                    @foreach ($report->histories as $history)
                        @php
                            $catatanSaja = $history->old_status === $history->new_status;
                            if (! $catatanSaja) {
                                $nomor++;
                            }
                            $sekarang = $loop->last && ! $final;
                            $tolak = $history->new_status === $s::Ditolak;
                        @endphp
                        <li class="relative">
                            @if ($sekarang)
                                <div class="{{ $titik }} bg-secondary text-white shadow-md">
                                    <x-icon :name="$status === $s::Proses ? 'sync' : $status->icon()" class="text-[15px] {{ $status === $s::Proses ? 'animate-spin' : '' }}" />
                                </div>
                            @else
                                <div class="{{ $titik }} text-white {{ $tolak ? 'bg-error' : 'bg-[#1A6746]' }}">
                                    <x-icon :name="$tolak ? 'close' : 'check'" class="text-[14px]" />
                                </div>
                            @endif

                            <div class="rounded-xl p-space-md {{ $sekarang ? 'bg-surface-container-low shadow-sm' : 'bg-surface-container-low/60' }}">
                                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-headline-sm text-headline-sm text-primary">{{ $catatanSaja ? 'Catatan Tindak Lanjut' : "Tahap {$nomor}: {$judulTahap[$history->new_status->value]}" }}</h3>
                                        @if ($sekarang)
                                            <span class="rounded bg-secondary-container px-2 py-0.5 text-label-sm font-semibold text-on-secondary-container uppercase">{{ $status === $s::Proses ? 'Sedang Berlangsung' : 'Status Saat Ini' }}</span>
                                        @endif
                                    </div>
                                    <time class="text-label-sm text-on-surface-variant">{{ $history->created_at->translatedFormat('d M Y, H:i') }} WIB</time>
                                </div>
                                <p class="text-body-md whitespace-pre-line {{ $sekarang ? 'text-on-surface' : 'text-on-surface-variant' }}">{{ $history->notes ?: 'Tidak ada catatan tambahan.' }}</p>

                                @if ($sekarang)
                                    <div class="mt-3">
                                        <div class="mb-1 flex items-center justify-between text-label-sm">
                                            <span class="text-on-surface-variant">Tahapan Penanganan</span>
                                            <span class="font-bold text-primary">{{ $posisi }} dari 4 tahap</span>
                                        </div>
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface-container-highest">
                                            <div class="h-2 rounded-full bg-secondary" style="width: {{ $posisi * 25 }}%"></div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach

                    @foreach ($mendatang as $berikut)
                        <li class="relative opacity-65">
                            <div class="{{ $titik }} bg-surface-container-highest text-on-surface-variant">
                                <x-icon name="more_horiz" class="text-[14px]" />
                            </div>
                            <div class="rounded-xl bg-surface-container-low/40 p-space-md">
                                <div class="mb-1 flex flex-wrap items-center justify-between gap-1">
                                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Tahap {{ $nomor + $loop->iteration }}: {{ $tahapBerikut[$berikut->value][0] }}</h3>
                                    <span class="text-label-sm text-on-surface-variant">Belum dilakukan</span>
                                </div>
                                <p class="text-body-md text-on-surface-variant">{{ $tahapBerikut[$berikut->value][1] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Catatan admin --}}
            <section class="{{ $kartu }}">
                <div class="mb-space-md flex items-center gap-space-sm">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface-container-high text-primary">
                        <x-icon name="campaign" class="text-[20px]" />
                    </div>
                    <div>
                        <h2 class="font-headline-md text-headline-md text-primary">{{ $ditolak ? 'Alasan Penolakan' : 'Catatan dari Admin JalanKita' }}</h2>
                        <p class="text-body-sm text-on-surface-variant">Keterangan terbaru terkait laporan Anda</p>
                    </div>
                </div>

                @if ($catatan)
                    <div class="relative rounded-xl bg-surface-container-low p-space-md text-body-md leading-relaxed text-on-surface">
                        <x-icon name="format_quote" class="pointer-events-none absolute right-3 bottom-3 text-5xl text-surface-container-highest opacity-60" />
                        <p class="relative z-10 whitespace-pre-line">{{ $catatan->notes }}</p>
                    </div>
                    <div class="mt-space-md flex flex-col justify-between gap-space-md rounded-xl bg-surface p-space-sm sm:flex-row sm:items-center">
                        <div class="flex items-center gap-space-sm">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container font-bold text-on-primary">AJ</div>
                            <div>
                                <div class="font-headline-sm text-headline-sm text-primary">Admin JalanKita</div>
                                <div class="text-body-sm text-on-surface-variant">Pengelola laporan</div>
                            </div>
                        </div>
                        <div class="text-label-sm text-on-surface-variant sm:text-right">
                            <div>{{ $catatan->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
                            <div class="flex items-center gap-1 font-medium text-[#1A6746] sm:justify-end">
                                <x-icon name="verified" class="text-[14px]" /> Tercatat di riwayat laporan
                            </div>
                        </div>
                    </div>
                @else
                    <p class="rounded-xl bg-surface-container-low p-space-md text-body-md text-on-surface-variant">Belum ada catatan dari admin. Catatan akan muncul di sini setelah laporan diperiksa.</p>
                @endif
            </section>

            {{-- Foto --}}
            <section class="{{ $kartu }}">
                <div class="mb-space-md flex items-center justify-between gap-space-sm">
                    <div>
                        <h2 class="font-headline-md text-headline-md text-primary">Dokumentasi Bukti Lapangan</h2>
                        <p class="text-body-sm text-on-surface-variant">Foto saat dilaporkan dan foto tindak lanjut dari admin</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-surface-container px-2.5 py-1 text-label-sm text-on-surface-variant">{{ $jumlahFoto }} Foto Tersedia</span>
                </div>
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    @foreach ($report->photos as $photo)
                        <figure class="flex flex-col gap-2">
                            <a href="{{ route('photos.report', $photo) }}" target="_blank" rel="noopener" class="group relative block aspect-video w-full overflow-hidden rounded-xl bg-surface-container shadow-sm">
                                <img src="{{ route('photos.report', $photo) }}" alt="Foto laporan {{ $loop->iteration }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <span class="absolute inset-x-0 bottom-0 block bg-gradient-to-t from-primary/80 via-primary/30 to-transparent p-3 text-on-primary">
                                    <span class="block text-label-md">Foto Saat Dilaporkan</span>
                                    <span class="block text-body-sm text-on-primary/90">{{ $photo->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                                </span>
                                <span class="absolute top-2.5 left-2.5 rounded-full bg-error px-2.5 py-0.5 text-label-sm font-semibold text-white">Kondisi Awal</span>
                            </a>
                            <figcaption class="truncate px-1 text-body-sm text-on-surface-variant">{{ $photo->original_name }}</figcaption>
                        </figure>
                    @endforeach

                    @foreach ($report->followUpPhotos as $photo)
                        <figure class="flex flex-col gap-2">
                            <a href="{{ route('photos.followup', $photo) }}" target="_blank" rel="noopener" class="group relative block aspect-video w-full overflow-hidden rounded-xl bg-surface-container shadow-sm">
                                <img src="{{ route('photos.followup', $photo) }}" alt="Foto tindak lanjut {{ $loop->iteration }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <span class="absolute inset-x-0 bottom-0 block bg-gradient-to-t from-primary/80 via-primary/30 to-transparent p-3 text-on-primary">
                                    <span class="block text-label-md">Dokumentasi Tindak Lanjut</span>
                                    <span class="block text-body-sm text-on-primary/90">{{ $photo->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                                </span>
                                <span class="absolute top-2.5 left-2.5 rounded-full bg-[#1B4F73] px-2.5 py-0.5 text-label-sm font-semibold text-white">Tindak Lanjut</span>
                            </a>
                            @if ($photo->caption)
                                <figcaption class="px-1 text-body-sm text-on-surface-variant">{{ $photo->caption }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="flex min-w-0 flex-col gap-space-lg lg:col-span-4">
            {{-- Lokasi --}}
            <section class="{{ $kartu }}">
                <div class="mb-space-sm flex flex-wrap items-center justify-between gap-space-xs">
                    <h2 class="flex items-center gap-2 font-headline-sm text-headline-sm text-primary">
                        <x-icon name="pin_drop" class="text-[20px] text-secondary" /> Lokasi Kerusakan
                    </h2>
                    <span class="text-label-sm font-semibold text-secondary">Kabupaten Pidie</span>
                </div>
                <div class="relative isolate mb-space-md h-48 w-full overflow-hidden rounded-xl bg-surface-container shadow-inner">
                    <div class="absolute inset-0 z-0" data-map-point data-lat="{{ $report->latitude }}" data-lng="{{ $report->longitude }}" data-zoom="15" data-color="{{ $status->color() }}"></div>
                    <div class="absolute right-2 bottom-6 left-2 z-10 flex items-center justify-between gap-space-xs rounded-lg bg-primary/75 px-2 py-1.5 text-on-primary">
                        <span class="flex min-w-0 items-center gap-1 text-label-sm">
                            <x-icon name="location_on" class="text-[16px] text-error-container" />
                            <span class="truncate">{{ number_format(abs($report->latitude), 4) }}° {{ $arahLintang }}, {{ number_format(abs($report->longitude), 4) }}° {{ $arahBujur }}</span>
                        </span>
                        <a href="https://www.openstreetmap.org/?mlat={{ $report->latitude }}&mlon={{ $report->longitude }}#map=17/{{ $report->latitude }}/{{ $report->longitude }}" target="_blank" rel="noopener noreferrer" class="no-print shrink-0 rounded bg-surface-container-lowest px-2.5 py-1 text-label-sm text-primary transition-colors hover:bg-surface-container-high">Buka Peta</a>
                    </div>
                </div>
                <dl class="space-y-space-sm text-body-md">
                    <div>
                        <dt class="text-label-sm text-on-surface-variant">Nama Jalan / Jembatan</dt>
                        <dd class="font-semibold break-words text-primary">{{ $report->location_name }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-space-sm pt-1">
                        <div>
                            <dt class="text-label-sm text-on-surface-variant">Gampong</dt>
                            <dd class="font-medium break-words text-on-surface">{{ $report->village }}</dd>
                        </div>
                        <div>
                            <dt class="text-label-sm text-on-surface-variant">Kecamatan</dt>
                            <dd class="font-medium text-on-surface">Kec. {{ $report->district }}</dd>
                        </div>
                    </div>
                    <div class="pt-1">
                        <dt class="text-label-sm text-on-surface-variant">Jenis Infrastruktur</dt>
                        <dd class="mt-0.5 inline-flex items-center gap-1 rounded-md bg-[#E8F1F8] px-2.5 py-1 text-label-sm text-[#1B4F73]">
                            <x-icon :name="$jembatan ? 'video_file' : 'alt_route'" class="text-[15px]" /> {{ $report->category->typeLabel() }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Rincian --}}
            <section class="{{ $kartu }}">
                <h2 class="mb-space-sm flex items-center gap-2 font-headline-sm text-headline-sm text-primary">
                    <x-icon name="fact_check" class="text-[20px] text-secondary" /> Rincian Laporan
                </h2>
                <dl class="space-y-space-sm text-label-sm">
                    <div class="flex items-center justify-between gap-space-sm py-1">
                        <dt class="text-on-surface-variant">Waktu Pengiriman</dt>
                        <dd class="text-right text-on-surface">{{ $report->created_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-space-sm py-1">
                        <dt class="text-on-surface-variant">Pembaruan Terakhir</dt>
                        <dd class="text-right text-on-surface">{{ $report->updated_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-space-sm py-1">
                        <dt class="text-on-surface-variant">Jenis Kerusakan</dt>
                        <dd class="rounded-full bg-[#FEF6E9] px-2.5 py-0.5 text-right font-semibold text-[#A46716]">{{ $report->category->name }}</dd>
                    </div>
                    <div class="pt-2">
                        <dt class="mb-1 text-on-surface-variant">Uraian Kerusakan</dt>
                        <dd class="rounded-lg bg-surface-container-low p-space-sm text-body-sm leading-relaxed break-words whitespace-pre-line text-on-surface">{{ $report->description }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Privasi dan bantuan --}}
            <section class="{{ $kartu }}">
                <div class="mb-space-sm flex items-center gap-space-sm">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-surface-container-high text-primary">
                        <x-icon name="verified_user" class="text-[18px]" />
                    </div>
                    <h2 class="font-headline-sm text-headline-sm text-primary">Privasi &amp; Bantuan</h2>
                </div>
                <div class="flex flex-col gap-space-md">
                    <div class="rounded-xl bg-surface-container-low p-space-sm">
                        <div class="mb-0.5 text-label-sm text-on-surface-variant">Identitas Pelapor</div>
                        <div class="font-headline-sm text-headline-sm text-primary">{{ $report->user->name }}</div>
                        <div class="mt-1 flex items-center gap-1 text-label-sm text-on-surface-variant">
                            <x-icon name="lock" class="text-[14px] text-secondary" /> Hanya terlihat oleh Anda dan admin
                        </div>
                    </div>
                    <div class="no-print space-y-space-xs">
                        @can('update', $report)
                            <div class="text-label-md font-semibold text-primary">Ada data yang keliru?</div>
                            <p class="text-body-sm text-on-surface-variant">Laporan masih dapat diubah atau dihapus selama berstatus Menunggu Verifikasi.</p>
                            <a href="{{ route('warga.reports.edit', $report) }}" class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-surface-container px-4 py-2.5 text-label-lg text-primary transition-colors hover:bg-surface-container-high">
                                <x-icon name="edit" class="text-[18px] text-[#1A6746]" /> Ubah Laporan
                            </a>
                        @else
                            <div class="text-label-md font-semibold text-primary">Menemukan kerusakan lain?</div>
                            <p class="text-body-sm text-on-surface-variant">Laporan ini sudah diproses sehingga tidak dapat diubah. Kerusakan lain dapat dilaporkan sebagai laporan baru.</p>
                            <a href="{{ route('warga.reports.create') }}" class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-surface-container px-4 py-2.5 text-label-lg text-primary transition-colors hover:bg-surface-container-high">
                                <x-icon name="add_circle" class="text-[18px] text-[#1A6746]" /> Buat Laporan Baru
                            </a>
                        @endcan
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection