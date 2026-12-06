@extends('layouts.dashboard')

@section('title', 'Kategori Kerusakan')

@section('content')
@php
    use App\Models\Category;

    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $jalan = $all->where('object_type', 'jalan');
    $jembatan = $all->where('object_type', 'jembatan');
    $nonaktif = $all->where('is_active', false);
    $totalLaporan = (int) $all->sum('reports_count');
    $terbanyak = (int) $all->max('reports_count');

    $tombol = 'inline-flex items-center gap-2 rounded-xl bg-surface-container px-3.5 py-2 text-label-lg text-on-surface shadow-sm transition-all hover:bg-surface-container-high';
    $input = 'h-10 w-full rounded-lg bg-surface-container-low px-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none';
    $aksi = 'flex rounded-lg p-1.5 hover:bg-surface-container';

    $kartu = [
        ['Total Kategori', $all->count(), 'check_circle', $angka($all->count() - $nonaktif->count()).' aktif dipakai warga', 'category', 'text-on-surface-variant', 'text-on-surface', 'text-secondary', 'bg-surface-container text-primary'],
        ['Kerusakan Jalan', $jalan->count(), 'assignment', $angka($jalan->sum('reports_count')).' laporan tercatat', 'alt_route', 'text-on-tertiary-container', 'text-tertiary', 'text-on-surface-variant', 'bg-tertiary-fixed text-tertiary'],
        ['Kerusakan Jembatan', $jembatan->count(), 'assignment', $angka($jembatan->sum('reports_count')).' laporan tercatat', 'foundation', 'text-secondary', 'text-secondary', 'text-on-surface-variant', 'bg-secondary-fixed text-secondary'],
        ['Kategori Nonaktif', $nonaktif->count(), 'info', 'Tidak muncul di form laporan', 'visibility_off', 'text-on-surface-variant', 'text-on-surface', 'text-on-surface-variant', 'bg-surface-container-high text-secondary'],
    ];

    $tab = [
        ['Semua Kategori', '', $all->count()],
        ['Jalan', 'jalan', $jalan->count()],
        ['Jembatan', 'jembatan', $jembatan->count()],
    ];

    // Jika penyimpanan gagal, jendela isian dibuka kembali dengan data yang tadi diketik.
    $kunci = old('_form');
    $bukaDialog = $errors->any() && $kunci !== null;
    $diubah = $bukaDialog ? $all->firstWhere('id', (int) $kunci) : null;
    $terkunci = $diubah && $diubah->reports_count > 0;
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
            <h1 class="text-headline-lg text-primary">Kategori Kerusakan</h1>
            <p class="mt-0.5 text-body-md text-on-surface-variant">Kelola jenis kerusakan jalan dan jembatan yang dapat dipilih warga saat membuat laporan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-space-sm lg:shrink-0 lg:flex-nowrap">
            <a href="{{ request()->fullUrl() }}" class="{{ $tombol }}"><x-icon name="refresh" class="text-[18px]" /> Refresh Data</a>
            <button type="button" data-category-open="" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-label-lg text-on-primary shadow-md transition-all hover:bg-primary-container">
                <x-icon name="add" class="text-[18px]" /> Tambah Kategori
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
    <div class="flex flex-col gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <div class="flex flex-col gap-space-sm border-b border-[#E5EAF0] pb-space-sm md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($tab as [$nama, $nilai, $banyak])
                    @php $dipilih = ($filters['type'] ?? '') === $nilai; @endphp
                    <a href="{{ route('admin.categories.index', array_filter(['type' => $nilai] + $filters)) }}" @if ($dipilih) aria-current="true" @endif
                       class="rounded-lg px-3.5 py-1.5 text-label-md transition-all {{ $dipilih ? 'bg-primary font-semibold text-on-primary' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                        {{ $nama }} <span class="ml-1 rounded-md px-1.5 py-0.5 font-mono text-label-sm font-semibold {{ $dipilih ? 'bg-white/20 text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }}">{{ $angka($banyak) }}</span>
                    </a>
                @endforeach
            </div>
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 px-2 py-1 text-label-sm text-outline hover:text-error">
                <x-icon name="clear_all" class="text-[16px]" /> Reset
            </a>
        </div>

        <form method="GET" action="{{ route('admin.categories.index') }}" class="grid grid-cols-1 items-center gap-space-sm md:grid-cols-12">
            <input type="hidden" name="type" value="{{ $filters['type'] ?? '' }}">
            <div class="relative md:col-span-7">
                <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 text-[18px] text-outline" />
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Cari kategori" placeholder="Cari nama atau keterangan kategori..." class="{{ $input }} pl-9 placeholder:text-outline">
            </div>
            <div class="md:col-span-3">
                <select name="status" aria-label="Status" class="{{ $input }} cursor-pointer" data-autosubmit>
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="h-10 rounded-lg bg-surface-container px-space-md text-label-md text-on-surface hover:bg-surface-container-high md:col-span-2">Cari</button>
        </form>
    </div>

    {{-- Tabel kategori --}}
    <div class="flex flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-left">
                <thead>
                    <tr class="bg-surface-container-low text-label-sm tracking-wider text-on-surface-variant uppercase">
                        <th class="py-3.5 pr-space-sm pl-space-lg">Nama Kategori</th>
                        <th class="px-space-sm py-3.5">Jenis Objek</th>
                        <th class="px-space-sm py-3.5">Jumlah Laporan</th>
                        <th class="px-space-sm py-3.5">Status</th>
                        <th class="py-3.5 pr-space-lg pl-space-sm text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 text-body-sm">
                    @forelse ($categories as $category)
                        @php
                            $objekJembatan = $category->object_type === 'jembatan';
                            $data = [
                                'id' => $category->id,
                                'name' => $category->name,
                                'object_type' => $category->object_type,
                                'description' => $category->description,
                                'is_active' => $category->is_active,
                                'used' => $category->reports_count,
                                'action' => route('admin.categories.update', $category),
                            ];
                        @endphp
                        <tr class="transition-colors hover:bg-surface-container-low/80">
                            <td class="py-3 pr-space-sm pl-space-lg">
                                <div class="flex items-center gap-space-sm">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $objekJembatan ? 'bg-secondary-fixed text-secondary' : 'bg-tertiary-fixed text-tertiary' }}">
                                        <x-icon :name="$objekJembatan ? 'foundation' : 'alt_route'" class="text-[18px]" />
                                    </span>
                                    <div class="flex flex-col">
                                        <span class="text-label-lg text-on-surface">{{ $category->name }}</span>
                                        <span class="max-w-md text-label-sm text-on-surface-variant">{{ $category->description ?: 'Belum ada keterangan' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <span class="rounded bg-surface-container px-2 py-0.5 text-[10px] font-bold text-on-surface-variant uppercase">{{ $category->typeLabel() }}</span>
                            </td>
                            <td class="px-space-sm py-3">
                                <div class="flex w-40 flex-col gap-1">
                                    <span class="text-on-surface"><span class="font-mono font-semibold">{{ $angka($category->reports_count) }}</span> laporan</span>
                                    <span class="h-1.5 w-full overflow-hidden rounded-full bg-surface-container">
                                        <span class="block h-full rounded-full bg-secondary" style="width: {{ $terbanyak ? round($category->reports_count / $terbanyak * 100, 1) : 0 }}%"></span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-space-sm py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-sm font-semibold whitespace-nowrap {{ $category->is_active ? 'bg-secondary-fixed text-on-secondary-fixed-variant' : 'bg-error-container text-on-error-container' }}">
                                    <x-icon :name="$category->is_active ? 'check_circle' : 'block'" class="text-[14px]" /> {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 pr-space-lg pl-space-sm">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-category-open="{{ json_encode($data) }}" title="Ubah kategori" class="{{ $aksi }} text-secondary"><x-icon name="edit" class="text-[18px]" /></button>

                                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" data-confirm="{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }} kategori {{ $category->name }}?">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $category->name }}">
                                        <input type="hidden" name="object_type" value="{{ $category->object_type }}">
                                        <input type="hidden" name="description" value="{{ $category->description }}">
                                        <input type="hidden" name="is_active" value="{{ $category->is_active ? 0 : 1 }}">
                                        <button type="submit" title="{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" class="{{ $aksi }} text-on-surface-variant"><x-icon :name="$category->is_active ? 'visibility_off' : 'visibility'" class="text-[18px]" /></button>
                                    </form>

                                    @if ((int) $category->reports_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}? Tindakan ini tidak dapat dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus kategori" class="{{ $aksi }} text-error"><x-icon name="delete" class="text-[18px]" /></button>
                                        </form>
                                    @else
                                        <span title="Sudah dipakai laporan, hanya bisa dinonaktifkan" class="flex rounded-lg p-1.5 text-outline-variant"><x-icon name="delete" class="text-[18px]" /></span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-space-lg py-space-xl text-center text-body-md text-on-surface-variant">Tidak ada kategori yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="bg-surface-container-low/60 px-space-lg py-3.5 text-body-sm text-on-surface-variant">
            Menampilkan <span class="font-mono font-semibold text-on-surface">{{ $categories->count() }}</span> dari <span class="font-mono font-semibold text-on-surface">{{ $all->count() }}</span> kategori &bull; total <span class="font-mono font-semibold text-on-surface">{{ $angka($totalLaporan) }}</span> laporan
        </div>
    </div>

    {{-- Pedoman --}}
    <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm">
        <div class="flex items-center gap-2 border-b border-[#E5EAF0] pb-space-sm">
            <x-icon name="verified_user" class="text-[20px] text-tertiary" />
            <h2 class="text-headline-sm text-on-surface">Pedoman Pengelolaan Kategori</h2>
        </div>
        <ul class="mt-space-sm grid gap-2.5 text-body-sm text-on-surface-variant lg:grid-cols-3">
            @foreach (['Gunakan nama yang mudah dipahami warga dan tidak ganda pada jenis objek yang sama.', 'Kategori yang sudah dipakai laporan tidak dapat dihapus atau dipindah jenisnya, hanya dinonaktifkan.', 'Kategori nonaktif tidak bisa dipilih pada laporan baru, sedangkan laporan lama tetap menyimpannya.'] as $pedoman)
                <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 text-[16px] text-secondary" /> <span>{{ $pedoman }}</span></li>
            @endforeach
        </ul>
    </div>
</div>

{{-- Jendela tambah dan ubah kategori --}}
<dialog data-category-dialog @if ($bukaDialog) data-open-on-load @endif class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-surface-container-lowest p-space-lg text-on-surface shadow-2xl backdrop:bg-primary-container/60 backdrop:backdrop-blur-sm">
    <form method="POST" action="{{ $diubah ? route('admin.categories.update', $diubah) : route('admin.categories.store') }}" data-store="{{ route('admin.categories.store') }}" class="flex flex-col gap-space-md">
        @csrf
        <input type="hidden" name="_method" value="PUT" @disabled(! $diubah)>
        <input type="hidden" name="_form" value="{{ $kunci ?? 'baru' }}">

        <div class="flex items-center justify-between gap-space-sm">
            <h2 class="text-headline-md text-primary" data-category-title>{{ $diubah ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2>
            <button type="button" data-close-dialog title="Tutup" class="{{ $aksi }} text-on-surface-variant"><x-icon name="close" class="text-[20px]" /></button>
        </div>

        @if ($bukaDialog)
            <ul class="rounded-lg bg-error-container px-space-md py-space-sm text-body-sm text-on-error-container" role="alert" data-category-errors>
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        @endif

        <label class="text-label-md text-on-surface-variant">Nama Kategori
            <input type="text" name="name" value="{{ $bukaDialog ? old('name') : '' }}" required maxlength="100" placeholder="Contoh: Jalan Berlubang" class="{{ $input }} mt-1">
        </label>
        <label class="text-label-md text-on-surface-variant">Jenis Objek
            <select name="object_type" required class="{{ $input }} mt-1 cursor-pointer">
                @foreach (Category::TYPES as $nilai => $label)
                    @php $jenisDipilih = ($bukaDialog ? old('object_type') : 'jalan') === $nilai; @endphp
                    <option value="{{ $nilai }}" @selected($jenisDipilih) @disabled($terkunci && ! $jenisDipilih)>{{ $label }}</option>
                @endforeach
            </select>
            <span data-category-lock @if (! $terkunci) hidden @endif class="mt-1 block text-label-sm text-outline">Jenis tidak dapat diubah karena kategori sudah dipakai laporan.</span>
        </label>
        <label class="text-label-md text-on-surface-variant">Keterangan (opsional)
            <textarea name="description" rows="3" maxlength="255" placeholder="Penjelasan singkat kategori" class="mt-1 w-full rounded-lg bg-surface-container-low p-3 text-body-sm text-on-surface focus:ring-2 focus:ring-secondary focus:outline-none">{{ $bukaDialog ? old('description') : '' }}</textarea>
        </label>
        <label data-category-active @if (! $diubah) hidden @endif class="flex cursor-pointer items-center gap-2 text-body-md text-on-surface">
            <input type="checkbox" name="is_active" value="1" @checked($diubah ? old('is_active') : true) class="h-4 w-4 accent-[#2d638a]">
            Aktif dan dapat dipilih warga
        </label>

        <div class="flex justify-end gap-space-sm">
            <button type="button" data-close-dialog class="h-10 rounded-lg bg-surface-container px-space-md text-label-lg text-secondary hover:bg-surface-variant">Batal</button>
            <button type="submit" class="h-10 rounded-lg bg-primary px-space-lg text-label-lg text-on-primary hover:bg-primary-container">Simpan Kategori</button>
        </div>
    </form>
</dialog>
@endsection