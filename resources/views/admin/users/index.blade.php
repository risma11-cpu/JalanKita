@extends('layouts.dashboard')

@section('title', 'Data Pengguna')

@section('content')
@php
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $nonaktif = $total - $active;

    $tombol = 'inline-flex items-center gap-2 rounded-xl bg-surface-container px-3.5 py-2 text-label-lg text-on-surface shadow-sm transition-all hover:bg-surface-container-high';
    $input = 'h-10 w-full rounded-lg bg-surface-container-low px-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';
    $aksi = 'flex rounded-lg p-1.5 hover:bg-surface-container';

    $kartu = [
        ['Warga Terdaftar', $total, 'assignment', $angka($reporters).' sudah pernah melapor', 'group', 'text-on-surface-variant', 'text-on-surface', 'text-secondary', 'bg-surface-container text-primary'],
        ['Akun Aktif', $active, 'check_circle', number_format($total ? $active / $total * 100 : 0, 1, ',', '.').'% dari seluruh akun', 'how_to_reg', 'text-secondary', 'text-secondary', 'text-on-surface-variant', 'bg-secondary-fixed text-secondary'],
        ['Akun Nonaktif', $nonaktif, 'info', 'Tidak dapat masuk ke sistem', 'person_off', 'text-on-surface-variant', 'text-on-surface', 'text-on-surface-variant', 'bg-surface-container-high text-secondary'],
        ['Warga Baru Bulan Ini', $newThisMonth, 'calendar_today', now()->locale('id')->translatedFormat('F Y'), 'person_add', 'text-on-tertiary-container', 'text-tertiary', 'text-on-surface-variant', 'bg-tertiary-fixed text-tertiary'],
    ];

    $tab = [
        ['Semua Warga', '', $total],
        ['Aktif', 'aktif', $active],
        ['Nonaktif', 'nonaktif', $nonaktif],
    ];
@endphp

<div class="flex flex-col gap-space-md">
    {{-- Judul dan tombol aksi --}}
    <div class="flex flex-col gap-space-md lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="mb-1 flex items-center gap-space-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container px-2.5 py-0.5 text-label-sm font-semibold text-on-secondary-container">
                    <span class="h-1.5 w-1.5 rounded-full bg-secondary"></span> Sistem Informasi Bina Marga &amp; Jembatan
                </span>
            </div>
            <h1 class="text-headline-lg text-primary">Data Pengguna</h1>
            <p class="mt-0.5 text-body-md text-on-surface-variant">Daftar akun masyarakat pelapor beserta aktivitas pelaporannya.</p>
        </div>
        <div class="flex flex-wrap items-center gap-space-sm lg:shrink-0 lg:flex-nowrap">
            <a href="{{ request()->fullUrl() }}" class="{{ $tombol }}"><x-icon name="refresh" class="text-[18px]" /> Refresh Data</a>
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

    {{-- Tab, pencarian, dan urutan --}}
    <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <div class="flex flex-col gap-space-sm border-b border-[#E5EAF0] pb-space-sm md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($tab as [$nama, $nilai, $banyak])
                    @php $dipilih = ($filters['status'] ?? '') === $nilai; @endphp
                    <a href="{{ route('admin.users.index', array_filter(['status' => $nilai] + $filters)) }}" @if ($dipilih) aria-current="true" @endif
                       class="rounded-lg px-3.5 py-1.5 text-label-md transition-all {{ $dipilih ? 'bg-primary font-semibold text-on-primary' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        {{ $nama }} <span class="ml-1 rounded-md px-1.5 py-0.5 font-mono text-label-sm font-semibold {{ $dipilih ? 'bg-white/20 text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $angka($banyak) }}</span>
                    </a>
                @endforeach
            </div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 px-2 py-1 text-label-sm text-outline hover:text-error">
                <x-icon name="clear_all" class="text-[16px]" /> Reset
            </a>
        </div>

        <form id="filter-pengguna" method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 items-center gap-space-sm md:grid-cols-12">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
            <div class="relative md:col-span-7">
                <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 text-[18px] text-outline" />
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Cari pengguna" placeholder="Cari nama, email, atau nomor WhatsApp..." class="{{ $input }} pl-9 placeholder:text-outline">
            </div>
            <div class="md:col-span-3">
                <select name="urut" aria-label="Urutan" class="{{ $input }} cursor-pointer" data-autosubmit>
                    <option value="">Pendaftar terbaru</option>
                    <option value="terlama" @selected(($filters['urut'] ?? '') === 'terlama')>Pendaftar terlama</option>
                    <option value="nama" @selected(($filters['urut'] ?? '') === 'nama')>Nama A-Z</option>
                    <option value="laporan" @selected(($filters['urut'] ?? '') === 'laporan')>Laporan terbanyak</option>
                </select>
            </div>
            <button type="submit" class="h-10 rounded-lg bg-surface-container px-space-md text-label-md text-on-surface hover:bg-surface-container-high md:col-span-2">Cari</button>
        </form>
    </div>

    {{-- Tabel pengguna --}}
    <div class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left">
                <thead>
                    <tr class="bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase">
                        <th class="py-3.5 pr-space-sm pl-space-lg">Nama Warga</th>
                        <th class="px-space-sm py-3.5">Kontak (Privasi)</th>
                        <th class="px-space-sm py-3.5">Aktivitas Laporan</th>
                        <th class="px-space-sm py-3.5">Terdaftar</th>
                        <th class="px-space-sm py-3.5">Status Akun</th>
                        <th class="hidden py-3.5 pr-space-lg pl-space-sm text-right md:table-cell">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 text-body-sm">
                    @forelse ($users as $user)
                        @php
                            $inisial = collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($kata) => mb_substr($kata, 0, 1))->implode('');
                            $hp = $user->phone;
                            $hpSamar = $hp ? (mb_strlen($hp) > 6 ? mb_substr($hp, 0, 4).'****'.mb_substr($hp, -2) : '****') : '-';
                            $terdaftar = $user->created_at->locale('id')->translatedFormat('d M Y');
                            $data = [
                                'name' => $user->name,
                                'email' => $user->email,
                                'phone' => $hp ?: '-',
                                'registered' => $terdaftar,
                                'status' => $user->is_active ? 'Aktif' : 'Nonaktif',
                                'total' => (int) $user->reports_count,
                                'pending' => (int) $user->pending_count,
                                'done' => (int) $user->done_count,
                                'url' => route('admin.reports.index', ['q' => $user->name]),
                            ];
                        @endphp
                        <tr class="transition-colors hover:bg-surface-container-low/80">
                            <td class="py-3 pr-space-sm pl-space-lg">
                                <div class="flex items-center gap-space-sm">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-secondary-fixed text-label-md font-bold text-on-secondary-fixed uppercase">{{ $inisial }}</span>
                                    <span class="text-label-lg text-on-surface">{{ $user->name }}</span>
                                </div>
                                <div class="mt-2 flex items-center gap-1 md:hidden">
                                    <button type="button" data-user-open="{{ json_encode($data) }}" title="Lihat detail akun" class="{{ $aksi }} text-secondary"><x-icon name="visibility" class="text-[18px]" /></button>
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Nonaktifkan akun '.$user->name.'? Pengguna tidak dapat masuk sampai diaktifkan kembali.' : 'Aktifkan kembali akun '.$user->name.'?' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="{{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}" class="{{ $aksi }} {{ $user->is_active ? 'text-error' : 'text-secondary' }}"><x-icon :name="$user->is_active ? 'person_off' : 'how_to_reg'" class="text-[18px]" /></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.reset', $user) }}" data-confirm="Buat kata sandi sementara untuk {{ $user->name }}? Kata sandi lama tidak berlaku lagi.">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Reset kata sandi" class="{{ $aksi }} text-secondary"><x-icon name="lock_reset" class="text-[18px]" /></button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <div class="flex flex-col">
                                    <span class="break-all text-on-surface">{{ $user->email }}</span>
                                    <span class="font-mono text-label-sm text-outline">{{ $hpSamar }}</span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <div class="flex flex-col">
                                    <span class="text-on-surface"><span class="font-mono font-semibold">{{ $angka($user->reports_count) }}</span> laporan</span>
                                    <span class="text-label-sm text-on-surface-variant">{{ $angka($user->pending_count) }} menunggu &bull; {{ $angka($user->done_count) }} selesai</span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3 whitespace-nowrap text-on-surface">{{ $terdaftar }}</td>
                            <td class="px-space-sm py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-sm font-semibold whitespace-nowrap {{ $user->is_active ? 'bg-secondary-fixed text-on-secondary-fixed-variant' : 'bg-error-container text-on-error-container' }}">
                                    <x-icon :name="$user->is_active ? 'check_circle' : 'block'" class="text-[14px]" /> {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="hidden py-3 pr-space-lg pl-space-sm md:table-cell">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-user-open="{{ json_encode($data) }}" title="Lihat detail akun" class="{{ $aksi }} text-secondary"><x-icon name="visibility" class="text-[18px]" /></button>
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-confirm="{{ $user->is_active ? 'Nonaktifkan akun '.$user->name.'? Pengguna tidak dapat masuk sampai diaktifkan kembali.' : 'Aktifkan kembali akun '.$user->name.'?' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="{{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}" class="{{ $aksi }} {{ $user->is_active ? 'text-error' : 'text-secondary' }}"><x-icon :name="$user->is_active ? 'person_off' : 'how_to_reg'" class="text-[18px]" /></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.reset', $user) }}" data-confirm="Buat kata sandi sementara untuk {{ $user->name }}? Kata sandi lama tidak berlaku lagi.">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="Reset kata sandi" class="{{ $aksi }} text-secondary"><x-icon name="lock_reset" class="text-[18px]" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-space-lg py-space-xl text-center text-body-md text-on-surface-variant">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Halaman --}}
        @php
            $sekarang = $users->currentPage();
            $akhir = $users->lastPage();
            $halaman = collect([1, $sekarang - 1, $sekarang, $sekarang + 1, $akhir])->filter(fn ($n) => $n >= 1 && $n <= $akhir)->unique()->sort()->values();
            $navigasi = 'rounded-lg bg-surface-container px-3 py-1.5 text-label-sm text-on-surface hover:bg-surface-container-high';
        @endphp
        <div class="flex flex-col gap-space-sm bg-surface-container-low/60 px-space-lg py-3.5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-space-md">
                <span class="text-body-sm text-on-surface-variant">
                    Menampilkan <span class="font-mono font-semibold text-on-surface">{{ $users->firstItem() ?? 0 }}</span> - <span class="font-mono font-semibold text-on-surface">{{ $users->lastItem() ?? 0 }}</span> dari <span class="font-mono font-semibold text-on-surface">{{ $angka($users->total()) }}</span> akun
                </span>
                <label class="flex items-center gap-2 text-label-sm text-on-surface-variant">Baris per halaman:
                    <select name="per" form="filter-pengguna" data-autosubmit class="h-8 cursor-pointer rounded bg-surface-container-lowest px-2 text-body-sm text-on-surface shadow-sm focus:ring-1 focus:ring-secondary focus:outline-none">
                        @foreach ([10, 25, 50] as $pilihan)
                            <option value="{{ $pilihan }}" @selected($perPage === $pilihan)>{{ $pilihan }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <nav class="flex flex-wrap items-center gap-1" aria-label="Halaman">
                @if ($users->onFirstPage())
                    <span class="{{ $navigasi }} opacity-40">Sebelumnya</span>
                @else
                    <a href="{{ $users->previousPageUrl() }}" class="{{ $navigasi }}">Sebelumnya</a>
                @endif
                @php $sebelum = 0; @endphp
                @foreach ($halaman as $nomor)
                    @if ($nomor - $sebelum > 1)
                        <span class="px-1 font-mono text-label-sm text-outline">...</span>
                    @endif
                    <a href="{{ $users->url($nomor) }}" @if ($nomor === $sekarang) aria-current="page" @endif class="flex h-8 min-w-8 items-center justify-center rounded-lg px-1 text-label-md {{ $nomor === $sekarang ? 'bg-primary font-semibold text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' }}">{{ $nomor }}</a>
                    @php $sebelum = $nomor; @endphp
                @endforeach
                @if ($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" class="{{ $navigasi }}">Selanjutnya</a>
                @else
                    <span class="{{ $navigasi }} opacity-40">Selanjutnya</span>
                @endif
            </nav>
        </div>
    </div>

    {{-- Pedoman --}}
    <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <div class="flex items-center gap-2 border-b border-[#E5EAF0] pb-space-sm">
            <x-icon name="verified_user" class="text-[20px] text-tertiary" />
            <h2 class="text-headline-sm text-on-surface">Pedoman Pengelolaan Akun</h2>
        </div>
        <ul class="mt-space-sm grid gap-2.5 text-body-sm text-on-surface-variant lg:grid-cols-3">
            @foreach (['Data pribadi warga hanya dipakai untuk keperluan pemeriksaan laporan dan tidak ditampilkan ke publik.', 'Nonaktifkan akun hanya bila ada alasan jelas, misalnya laporan palsu berulang atau akun disalahgunakan.', 'Akun nonaktif langsung tidak dapat dipakai, sedangkan riwayat laporannya tetap tersimpan.'] as $pedoman)
                <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 text-[16px] text-secondary" /> <span>{{ $pedoman }}</span></li>
            @endforeach
        </ul>
    </div>
</div>

{{-- Jendela detail akun --}}
<dialog data-user-dialog class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-surface-container-lowest p-space-lg text-on-surface shadow-2xl backdrop:bg-primary-container/60 backdrop:backdrop-blur-sm">
    <div class="flex flex-col gap-space-md">
        <div class="flex items-center justify-between gap-space-sm">
            <h2 class="text-headline-md text-primary">Detail Akun Warga</h2>
            <button type="button" data-close-dialog title="Tutup" class="{{ $aksi }} text-on-surface-variant"><x-icon name="close" class="text-[20px]" /></button>
        </div>
        <dl class="grid grid-cols-2 gap-space-sm rounded-xl bg-surface-container-low p-space-md">
            @foreach (['name' => 'Nama', 'status' => 'Status Akun', 'email' => 'Email', 'phone' => 'Nomor WhatsApp', 'registered' => 'Terdaftar'] as $kunci => $label)
                <div class="{{ $kunci === 'registered' ? 'col-span-2' : '' }}">
                    <dt class="text-label-sm text-on-surface-variant uppercase">{{ $label }}</dt>
                    <dd class="mt-0.5 text-body-md font-medium break-all text-on-surface" data-u="{{ $kunci }}"></dd>
                </div>
            @endforeach
        </dl>
        <dl class="grid grid-cols-3 gap-space-xs text-center">
            @foreach (['total' => 'Total Laporan', 'pending' => 'Menunggu', 'done' => 'Selesai'] as $kunci => $label)
                <div class="flex flex-col-reverse rounded-xl bg-surface-container p-2">
                    <dt class="text-label-sm text-on-surface-variant">{{ $label }}</dt>
                    <dd class="font-display text-headline-md font-bold text-primary" data-u="{{ $kunci }}"></dd>
                </div>
            @endforeach
        </dl>
        <div class="flex justify-end gap-space-sm">
            <button type="button" data-close-dialog class="h-10 rounded-lg bg-surface-container px-space-md text-label-lg text-secondary hover:bg-surface-variant">Tutup</button>
            <a data-user-reports href="#" class="flex h-10 items-center gap-1.5 rounded-lg bg-primary px-space-lg text-label-lg text-on-primary hover:bg-primary-container">
                <x-icon name="search" class="text-[18px]" /> Cari di Data Laporan
            </a>
        </div>
    </div>
</dialog>
@endsection