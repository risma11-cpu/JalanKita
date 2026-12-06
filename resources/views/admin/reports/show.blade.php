@extends('layouts.dashboard')

@section('title', $report ? 'Verifikasi '.$report->code : 'Verifikasi Laporan')

@section('content')
@php
    use App\Enums\ReportStatus;

    $params = array_filter(['mode' => 'verifikasi'] + $filters + ['jumlah' => $limit > 5 ? $limit : null]);
    $urut = ($filters['urut'] ?? '') === 'terbaru' ? 'terbaru' : 'terlama';
    $select = 'h-10 w-full appearance-none rounded-lg bg-surface-container-low pr-8 pl-9 text-body-sm text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-secondary focus:outline-none';
    $judul = 'mb-2 block text-label-sm font-semibold tracking-wider text-outline uppercase';
@endphp

<div class="space-y-space-lg">
    {{-- Judul dan filter cepat --}}
    <div class="no-print flex flex-col justify-between gap-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm xl:flex-row xl:items-center">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-space-sm">
                <span class="rounded-full bg-secondary-container px-2 py-0.5 text-label-sm font-semibold tracking-wider text-on-secondary-container uppercase">Meja Verifikasi</span>
                <div class="flex items-center gap-1.5 rounded-full bg-tertiary-fixed px-3 py-1 text-label-sm">
                    @if ($pendingTotal)
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-error opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-error"></span>
                        </span>
                    @endif
                    <span class="font-semibold text-on-surface">{{ $pendingTotal }} Laporan Menunggu Keputusan</span>
                </div>
            </div>
            <h1 class="text-headline-lg text-primary">Verifikasi Laporan Masyarakat</h1>
            <p class="max-w-2xl text-body-md text-on-surface-variant">Pemeriksaan validitas kondisi lapangan, foto bukti kerusakan, dan kelayakan koordinat sebelum diproses.</p>
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-center gap-space-sm">
            <input type="hidden" name="mode" value="verifikasi">
            <input type="hidden" name="urut" value="{{ $urut }}">

            <div class="relative min-w-[200px]">
                <x-icon name="location_city" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-[18px] text-outline" />
                <select name="district" aria-label="Kecamatan" class="{{ $select }}" data-autosubmit>
                    <option value="">Semua Kecamatan ({{ count(config('jalankita.districts')) }})</option>
                    @foreach (config('jalankita.districts') as $district)
                        <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}{{ isset($byDistrict[$district]) ? ' ('.$byDistrict[$district].')' : '' }}</option>
                    @endforeach
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-[16px] text-outline" />
            </div>

            <div class="relative min-w-[190px]">
                <x-icon name="construction" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-[18px] text-outline" />
                <select name="type" aria-label="Infrastruktur" class="{{ $select }}" data-autosubmit>
                    <option value="">Semua Infrastruktur</option>
                    <option value="jalan" @selected(($filters['type'] ?? '') === 'jalan')>Jalan</option>
                    <option value="jembatan" @selected(($filters['type'] ?? '') === 'jembatan')>Jembatan</option>
                </select>
                <x-icon name="expand_more" class="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-[16px] text-outline" />
            </div>

            <a href="{{ route('admin.reports.index', ['mode' => 'verifikasi']) }}" class="flex h-10 items-center gap-1 rounded-lg bg-surface-container-high px-3 text-label-md text-on-surface transition-colors hover:bg-surface-container">
                <x-icon name="tune" class="text-[18px]" /> Reset
            </a>
        </form>
    </div>

    <div class="grid grid-cols-1 items-start gap-space-lg lg:grid-cols-12">
        {{-- Kolom kiri: antrean --}}
        <div class="no-print space-y-space-md lg:col-span-5">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2">
                    <span class="font-display text-headline-sm text-primary">Antrean Tiket</span>
                    <span class="rounded-full bg-primary-fixed px-2 py-0.5 text-label-sm font-semibold text-on-primary-fixed">{{ $queueTotal }}</span>
                </div>
                <div class="flex items-center gap-2 text-label-sm">
                    <span class="text-on-surface-variant">Urutkan:</span>
                    <a href="{{ route('admin.reports.index', ['urut' => $urut === 'terlama' ? 'terbaru' : 'terlama'] + $params) }}" class="flex items-center gap-1 font-semibold text-primary hover:underline">
                        {{ $urut === 'terlama' ? 'Terlama' : 'Terbaru' }}
                        <x-icon :name="$urut === 'terlama' ? 'arrow_upward' : 'arrow_downward'" class="text-[16px]" />
                    </a>
                </div>
            </div>

            <div class="space-y-space-sm">
                @forelse ($queue as $item)
                    @php $aktif = $report?->id === $item->id; @endphp
                    <a href="{{ route('admin.reports.show', ['report' => $item] + $params) }}" @if ($aktif) aria-current="true" @endif
                       class="relative block rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-all hover:shadow {{ $aktif ? 'bg-gradient-to-r from-primary-fixed/20 via-surface-container-lowest to-surface-container-lowest' : '' }}">
                        @if ($aktif)
                            <span class="absolute top-0 bottom-0 left-0 w-1.5 rounded-l-xl bg-primary-container"></span>
                        @endif
                        <span class="flex items-start gap-space-sm {{ $aktif ? 'pl-1.5' : '' }}">
                            <span class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface-container">
                                @if ($item->photos->isNotEmpty())
                                    <img src="{{ route('photos.report', $item->photos->first()) }}" alt="" class="h-full w-full object-cover">
                                @else
                                    <x-icon name="image" class="text-outline" />
                                @endif
                                <span class="absolute right-1 bottom-1 rounded bg-primary-container/85 px-1 text-[10px] text-on-primary">{{ $item->photos->count() }} Foto</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="mb-1 flex items-center justify-between gap-1">
                                    <span class="shrink-0 whitespace-nowrap text-label-md {{ $aktif ? 'font-bold text-primary' : 'text-on-surface' }}">{{ $item->code }}</span>
                                    <span class="min-w-0 truncate text-label-sm text-outline">{{ $item->created_at->locale('id')->diffForHumans() }} ({{ $item->created_at->locale('id')->translatedFormat('d M Y') }})</span>
                                </span>
                                <span class="block truncate font-display text-headline-sm text-on-surface">{{ $item->location_name }}</span>
                                <span class="mt-0.5 block truncate text-body-sm text-on-surface-variant">{{ $item->title }}</span>
                                <span class="mt-2 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="rounded-full bg-surface-container-high px-2 py-0.5 text-on-surface-variant">{{ $item->district }}</span>
                                    <span class="rounded-full px-2 py-0.5 {{ $item->category->object_type === 'jembatan' ? 'bg-tertiary-fixed text-on-tertiary-fixed' : 'bg-secondary-fixed text-on-secondary-fixed' }}">{{ ucfirst($item->category->object_type) }}</span>
                                </span>
                            </span>
                        </span>
                    </a>
                @empty
                    <div class="rounded-xl bg-surface-container-lowest p-space-lg text-center text-body-md text-on-surface-variant shadow-sm">
                        Tidak ada laporan yang menunggu verifikasi{{ ($filters['district'] ?? '') || ($filters['type'] ?? '') ? ' untuk filter ini' : '' }}.
                    </div>
                @endforelse
            </div>

            @if ($queueTotal)
                <div class="flex items-center justify-between px-1 text-label-sm text-on-surface-variant">
                    <span>Menampilkan {{ $queue->count() }} dari {{ $queueTotal }} laporan antrean</span>
                    @if ($queueTotal > $queue->count() && $limit < 100)
                        <a href="{{ $report ? route('admin.reports.show', ['report' => $report, 'jumlah' => $limit + 5] + $params) : route('admin.reports.index', ['jumlah' => $limit + 5] + $params) }}" class="flex items-center gap-1 font-semibold text-secondary hover:text-primary">
                            Muat Berikutnya <x-icon name="expand_more" class="text-[16px]" />
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Kolom kanan: panel pemeriksaan --}}
        <div class="space-y-space-lg lg:col-span-7">
            @if (! $report)
                <div class="rounded-xl bg-surface-container-lowest p-space-xl text-center shadow-sm">
                    <x-icon name="task_alt" class="text-[40px] text-secondary" />
                    <p class="mt-space-sm font-display text-headline-sm text-primary">Tidak ada laporan untuk diperiksa</p>
                    <p class="text-body-md text-on-surface-variant">Laporan baru dari warga akan muncul di antrean ini.</p>
                </div>
            @else
                <div class="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
                    <div class="flex flex-col justify-between gap-space-sm bg-surface-container-low p-space-lg sm:flex-row sm:items-center">
                        <div class="flex items-center gap-space-sm">
                            <span class="flex rounded-xl bg-primary-container p-2.5 text-on-primary"><x-icon name="verified_user" class="text-[24px]" /></span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display text-headline-sm font-bold text-primary">{{ $report->code }}</span>
                                    <x-status-badge :status="$report->status" class="font-semibold" />
                                </div>
                                <p class="text-body-sm text-on-surface-variant">Masuk pada {{ $report->created_at->locale('id')->translatedFormat('l, d M Y - H:i') }} WIB via Aplikasi Warga Pidie</p>
                            </div>
                        </div>
                        <div class="no-print flex items-center gap-2 self-start sm:self-auto">
                            <button type="button" data-print title="Cetak Ringkasan Tiket" class="flex rounded-lg bg-surface-container-lowest p-2 text-on-surface-variant transition-colors hover:text-primary"><x-icon name="print" class="text-[18px]" /></button>
                            <button type="button" data-copy-url title="Salin URL Laporan" class="flex rounded-lg bg-surface-container-lowest p-2 text-on-surface-variant transition-colors hover:text-primary"><x-icon name="share" class="text-[18px]" /></button>
                        </div>
                    </div>

                    <div class="space-y-space-lg p-space-lg">
                        {{-- Profil pelapor --}}
                        <div>
                            <span class="{{ $judul }}">Profil Pelapor</span>
                            <div class="grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-md md:grid-cols-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-secondary-container font-display font-bold text-on-secondary-container uppercase">
                                        {{ collect(preg_split('/\s+/', trim($report->user->name)))->take(2)->map(fn ($kata) => mb_substr($kata, 0, 1))->implode('') }}
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block truncate text-label-md font-semibold text-on-surface">{{ $report->user->name }}</span>
                                        <span class="block truncate text-body-sm text-on-surface-variant" title="{{ $report->user->email }}">{{ $report->user->email }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-icon name="call" class="text-[20px] text-secondary" />
                                    <div>
                                        <span class="block text-label-sm font-semibold text-on-surface">Nomor HP</span>
                                        <span class="font-mono text-body-sm text-on-surface-variant">{{ $report->user->phone ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-icon name="history_edu" class="text-[20px] text-secondary" />
                                    <div>
                                        <span class="block text-label-sm font-semibold text-on-surface">Riwayat Pelapor</span>
                                        <span class="text-body-sm text-on-surface-variant">{{ $reporterTotal }} Laporan ({{ $reporterDone }} Selesai)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Uraian warga --}}
                        <div class="space-y-1">
                            <span class="{{ $judul }}">Uraian Kondisi dari Warga</span>
                            <div class="rounded-xl bg-surface p-space-md">
                                <p class="mb-1 font-display text-headline-sm text-on-surface">{{ $report->title }}</p>
                                <p class="text-body-md leading-relaxed whitespace-pre-line text-on-surface italic">“{{ $report->description }}”</p>
                                <div class="mt-3 flex flex-wrap items-center gap-4 text-label-sm text-outline">
                                    <span class="flex items-center gap-1"><x-icon name="category" class="text-[16px]" /> Kategori: {{ $report->category->name }}</span>
                                    <span class="flex items-center gap-1"><x-icon name="construction" class="text-[16px]" /> Infrastruktur: {{ ucfirst($report->category->object_type) }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Foto bukti dan tindak lanjut --}}
                        @foreach ([['Dokumentasi Bukti Lapangan', $report->photos, 'photos.report'], ['Dokumentasi Tindak Lanjut', $report->followUpPhotos, 'photos.followup']] as [$nama, $daftar, $rute])
                            @continue($daftar->isEmpty())
                            <div class="space-y-space-sm">
                                <span class="{{ $judul }}">{{ $nama }} ({{ $daftar->count() }} File)</span>
                                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                                    @foreach ($daftar as $photo)
                                        <div class="relative aspect-video overflow-hidden rounded-xl bg-surface-container shadow-sm">
                                            <img src="{{ route($rute, $photo) }}" alt="{{ $nama }} {{ $loop->iteration }}" class="h-full w-full object-cover">
                                            <div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-transparent to-transparent"></div>
                                            <a href="{{ route($rute, $photo) }}" target="_blank" rel="noopener" title="Perbesar Gambar" class="no-print absolute top-2 right-2 flex rounded-lg bg-surface-container-lowest/80 p-1.5 text-on-surface backdrop-blur hover:bg-surface-container-lowest">
                                                <x-icon name="zoom_in" class="text-[18px]" />
                                            </a>
                                            <div class="absolute right-2 bottom-2 left-2 text-body-sm text-white">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="truncate font-semibold">Foto {{ $loop->iteration }}{{ $photo->caption ? ': '.$photo->caption : '' }}</span>
                                                    <span class="shrink-0 font-mono text-[11px] text-primary-fixed">{{ $photo->created_at?->format('d/m/y H:i') }}</span>
                                                </div>
                                                <div class="flex items-center gap-1 text-[11px] text-surface-container-high">
                                                    <x-icon name="image" class="text-[13px]" />
                                                    <span class="truncate font-mono">{{ $photo->original_name }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        {{-- Lokasi --}}
                        <div class="space-y-space-sm">
                            <span class="{{ $judul }}">Validasi Lokasi</span>
                            <div class="space-y-space-sm rounded-xl bg-surface-container-low p-space-md">
                                <div class="relative isolate h-56 w-full overflow-hidden rounded-lg shadow-inner">
                                    <div class="absolute inset-0 z-0">
                                        <div class="h-full w-full" data-map-pin data-lat="{{ $report->latitude }}" data-lng="{{ $report->longitude }}" data-zoom="15"></div>
                                        <template>
                                            <div class="absolute bottom-0 left-0 flex w-max -translate-x-1/2 flex-col items-center">
                                                <div class="flex items-center gap-1 rounded-md bg-primary-container px-2.5 py-1 text-xs text-on-primary shadow-lg">
                                                    <span class="h-2 w-2 rounded-full bg-error"></span> Titik Kerusakan #{{ $report->id }}
                                                </div>
                                                <span class="material-symbols-outlined text-[32px] text-error drop-shadow-md">location_on</span>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="absolute bottom-2 left-2 z-10 rounded bg-surface-container-lowest/90 px-2.5 py-1 font-mono text-[11px] text-on-surface shadow-sm">
                                        GPS: {{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}
                                    </div>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $report->latitude }}&mlon={{ $report->longitude }}#map=17/{{ $report->latitude }}/{{ $report->longitude }}" target="_blank" rel="noopener noreferrer"
                                       class="no-print absolute top-2 right-2 z-10 flex items-center gap-1 rounded bg-surface-container-lowest/90 px-2 py-1 text-[11px] text-on-surface shadow-sm hover:text-primary">
                                        <x-icon name="layers" class="text-[14px]" /> Buka di OpenStreetMap
                                    </a>
                                </div>
                                <div class="grid grid-cols-1 gap-space-sm pt-1 sm:grid-cols-2">
                                    <div class="rounded-lg bg-surface-container-lowest p-3">
                                        <span class="block text-label-sm text-outline">Administrasi Wilayah</span>
                                        <span class="block font-display text-headline-sm text-on-surface">Gampong {{ preg_replace('/^(gampong|desa)\s+/i', '', $report->village) }}</span>
                                        <span class="block text-body-sm text-on-surface-variant">Kecamatan {{ $report->district }}, Kabupaten Pidie</span>
                                    </div>
                                    <div class="rounded-lg bg-surface-container-lowest p-3">
                                        <span class="block text-label-sm text-outline">Nama Jalan / Jembatan</span>
                                        <div class="mt-0.5 flex items-start gap-1.5">
                                            <x-icon name="alt_route" class="mt-1 text-[16px] text-secondary" />
                                            <span class="font-display text-headline-sm text-primary">{{ $report->location_name }}</span>
                                        </div>
                                        <span class="mt-0.5 block text-body-sm font-medium text-secondary">{{ $report->category->name }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Riwayat status --}}
                        <div>
                            <span class="{{ $judul }}">Riwayat Status</span>
                            <ol class="space-y-space-sm border-l-2 border-surface-container-high pl-space-md">
                                @foreach ($report->histories as $history)
                                    <li>
                                        <div class="text-label-md text-on-surface">{{ $history->heading() }}</div>
                                        <div class="text-body-sm text-outline">{{ $history->created_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB oleh {{ $history->changer?->name ?? 'Sistem' }}</div>
                                        @if ($history->notes)
                                            <p class="text-body-sm whitespace-pre-line text-on-surface-variant">{{ $history->notes }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Keputusan --}}
                        @php
                            $status = $report->status;
                            [$labelCatatan, $presets] = match ($status) {
                                ReportStatus::Menunggu => ['Catatan Verifikator (wajib diisi bila ditolak)', [
                                    'Data Lengkap' => 'Foto dan lokasi sudah sesuai. Laporan dinyatakan valid.',
                                    'Perlu Peninjauan' => 'Laporan valid dan akan ditinjau langsung di lapangan.',
                                    'Prioritaskan' => 'Laporan valid dan diprioritaskan karena membahayakan pengguna jalan.',
                                ]],
                                ReportStatus::Diverifikasi => ['Catatan Tindak Lanjut (opsional)', [
                                    'Survei Lapangan' => 'Survei lapangan mulai dilakukan.',
                                    'Mulai Ditangani' => 'Penanganan di lokasi mulai dikerjakan.',
                                ]],
                                default => ['Catatan Tindak Lanjut (wajib bila hanya menambah catatan)', [
                                    'Sedang Dikerjakan' => 'Pekerjaan di lokasi masih berlangsung.',
                                    'Pekerjaan Selesai' => 'Pekerjaan di lokasi telah selesai dan didokumentasikan.',
                                ]],
                            };
                            $tombolUtama = 'flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary-container px-space-xl text-label-lg text-on-primary shadow-md transition-all hover:bg-primary sm:w-auto';
                        @endphp

                        @if ($status->allowedNext() === [])
                            <div class="flex items-start gap-space-sm rounded-xl bg-surface-container-low p-space-md">
                                <x-icon :name="$status->icon()" class="text-secondary" />
                                <p class="text-body-md text-on-surface">Laporan sudah berstatus <strong>{{ $status->label() }}</strong>. Tidak ada tindakan lanjutan.</p>
                            </div>
                        @else
                            <form method="POST" action="{{ route('admin.reports.status', $report) }}" enctype="multipart/form-data" class="no-print space-y-space-md pt-space-sm">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="current_status" value="{{ $status->value }}">

                                <div>
                                    <label for="notes" class="{{ $judul }}">{{ $labelCatatan }}</label>
                                    <div class="relative">
                                        <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="Tulis catatan pemeriksaan untuk laporan ini..."
                                                  class="w-full rounded-lg bg-surface-container-low p-3 pb-7 text-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:shadow-md focus:ring-2 focus:ring-secondary focus:outline-none">{{ old('notes') }}</textarea>
                                        <span class="pointer-events-none absolute right-3 bottom-3 text-[11px] text-outline">Maks. 500 Karakter</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-label-sm text-outline">Rekomendasi Cepat:</span>
                                    @foreach ($presets as $nama => $isi)
                                        <button type="button" data-note-preset="{{ $isi }}" class="rounded-full bg-surface-container px-2.5 py-1 text-[12px] text-on-surface transition-colors hover:bg-surface-variant">+ {{ $nama }}</button>
                                    @endforeach
                                </div>

                                @if ($status !== ReportStatus::Menunggu)
                                    <div class="grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-md sm:grid-cols-2">
                                        <div>
                                            <label for="photos" class="mb-1 block text-label-md text-on-surface">Foto Tindak Lanjut (opsional)</label>
                                            <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png" data-photo-input="#pratinjau"
                                                   data-max-count="{{ config('jalankita.photo.max_count') }}" data-max-kb="{{ config('jalankita.photo.max_kb') }}"
                                                   class="w-full text-body-sm text-on-surface-variant file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-surface-container-high file:px-3 file:py-2 file:text-label-md file:text-primary">
                                        </div>
                                        <div>
                                            <label for="caption" class="mb-1 block text-label-md text-on-surface">Keterangan Foto</label>
                                            <input id="caption" type="text" name="caption" maxlength="255" value="{{ old('caption') }}" class="h-10 w-full rounded-lg bg-surface-container-lowest px-3 text-body-md focus:ring-2 focus:ring-secondary focus:outline-none">
                                        </div>
                                        <div id="pratinjau" class="grid grid-cols-3 gap-space-sm sm:col-span-2"></div>
                                    </div>
                                @endif

                                <div class="flex flex-col items-center justify-between gap-space-md pt-space-sm sm:flex-row">
                                    @if ($status === ReportStatus::Menunggu)
                                        <div class="relative w-full sm:w-auto" data-reject>
                                            <button type="button" data-reject-toggle aria-expanded="false" class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-error-container px-space-lg text-label-lg text-error transition-colors hover:bg-error hover:text-white sm:w-auto">
                                                <x-icon name="cancel" class="text-[18px]" /> Tolak Laporan
                                            </button>
                                            <div data-reject-panel hidden class="absolute bottom-14 left-0 z-30 w-80 max-w-[calc(100vw-4rem)] space-y-3 rounded-xl bg-surface-container-lowest p-space-md shadow-xl">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-display text-headline-sm text-error">Alasan Penolakan</span>
                                                    <button type="button" data-reject-close aria-label="Tutup" class="flex text-outline hover:text-on-surface"><x-icon name="close" class="text-[16px]" /></button>
                                                </div>
                                                <p class="text-body-sm text-on-surface-variant">Pilih alasan yang akan dilihat warga pelapor:</p>
                                                <div class="space-y-1.5 text-label-sm">
                                                    @foreach (['Duplikasi laporan sejenis', 'Foto tidak valid atau buram', 'Di luar cakupan JalanKita', 'Koordinat lokasi tidak sesuai'] as $alasan)
                                                        <label class="flex cursor-pointer items-center gap-2 rounded p-1.5 hover:bg-surface-container">
                                                            <input type="radio" name="reject_reason" value="{{ $alasan }}" class="accent-primary">
                                                            <span>{{ $alasan }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                                <p data-error="reject" class="text-body-sm text-error" hidden></p>
                                                <button type="submit" name="status" value="{{ ReportStatus::Ditolak->value }}" data-reject-confirm class="h-9 w-full rounded-lg bg-error text-label-md font-semibold text-white">Konfirmasi Penolakan</button>
                                            </div>
                                        </div>
                                        <button type="button" data-open-dialog="#dialog-keputusan" class="{{ $tombolUtama }} sm:ml-auto">
                                            <x-icon name="check_circle" class="text-[18px]" /> Verifikasi Laporan
                                        </button>
                                    @elseif ($status === ReportStatus::Diverifikasi)
                                        <button type="submit" name="status" value="{{ ReportStatus::Proses->value }}" class="{{ $tombolUtama }} sm:ml-auto">
                                            <x-icon name="engineering" class="text-[18px]" /> Mulai Penanganan
                                        </button>
                                    @else
                                        <button type="submit" name="status" value="{{ ReportStatus::Proses->value }}" class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-surface-container px-space-md text-label-lg text-secondary transition-colors hover:bg-surface-variant sm:w-auto">
                                            <x-icon name="note_add" class="text-[18px]" /> Simpan Catatan
                                        </button>
                                        <button type="button" data-open-dialog="#dialog-keputusan" class="{{ $tombolUtama }}">
                                            <x-icon name="task_alt" class="text-[18px]" /> Tandai Selesai
                                        </button>
                                    @endif
                                </div>

                                @if (in_array($status, [ReportStatus::Menunggu, ReportStatus::Proses], true))
                                    @php $tujuan = $status === ReportStatus::Menunggu ? ReportStatus::Diverifikasi : ReportStatus::Selesai; @endphp
                                    <dialog id="dialog-keputusan" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-surface-container-lowest p-space-lg shadow-2xl backdrop:bg-primary-container/60 backdrop:backdrop-blur-sm">
                                        <div class="space-y-space-md">
                                            <div class="flex items-center gap-2">
                                                <span class="flex rounded-lg bg-surface-container p-2 text-primary"><x-icon name="assignment_turned_in" class="text-[20px]" /></span>
                                                <span class="font-display text-headline-sm text-primary">Konfirmasi Status</span>
                                            </div>
                                            <p class="text-body-md text-on-surface-variant">
                                                Status laporan <strong class="text-on-surface">{{ $report->code }}</strong> akan diubah menjadi <strong class="text-on-surface">{{ $tujuan->label() }}</strong>.
                                                {{ $tujuan === ReportStatus::Selesai ? 'Status Selesai bersifat administratif dan tidak dapat diubah lagi.' : 'Perubahan ini tidak dapat dibatalkan.' }}
                                            </p>
                                            <div class="flex justify-end gap-space-sm">
                                                <button type="button" data-close-dialog class="h-10 rounded-lg bg-surface-container px-space-md text-label-lg text-secondary hover:bg-surface-variant">Kembali</button>
                                                <button type="submit" name="status" value="{{ $tujuan->value }}" class="h-10 rounded-lg bg-primary-container px-space-lg text-label-lg text-on-primary hover:bg-primary">Ya, Sahkan</button>
                                            </div>
                                        </div>
                                    </dialog>
                                @endif
                            </form>
                        @endif
                    </div>
                </div>

                @php $terakhir = $report->histories->last(); @endphp
                <div class="flex flex-col items-center justify-between gap-2 rounded-xl bg-surface-container-lowest p-space-md text-label-sm text-outline sm:flex-row">
                    <div class="flex items-center gap-2 whitespace-nowrap"><x-icon name="fingerprint" class="text-[16px]" /> ID Laporan: {{ $report->code }}</div>
                    <div class="flex flex-wrap items-center gap-4">
                        <span>Pembaruan Terakhir: {{ $terakhir?->changer?->name ?? 'Sistem' }} ({{ $report->updated_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB)</span>
                        <span class="font-semibold text-secondary">Riwayat Tercatat</span>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection