@php
    $kategoriDipilih = old('category_id', $report->category_id);
    $jenisDipilih = old('object_type', optional($categories->firstWhere('id', (int) $kategoriDipilih))->object_type ?? 'jalan');
    $maxFoto = config('jalankita.photo.max_count');
    $maxKb = config('jalankita.photo.max_kb');

    $langkah = ['Informasi Kerusakan', 'Lokasi & Peta', 'Dokumentasi Foto', 'Konfirmasi'];

    $jenisObjek = [
        'jalan' => ['Kerusakan Jalan', 'Jalan berlubang, aspal retak/terkelupas, amblas, atau tergenang air.', 'add_road', 'bg-primary-container text-on-primary'],
        'jembatan' => ['Kerusakan Jembatan', 'Lantai jembatan rusak, pagar pengaman patah, atau pondasi tergerus.', 'video_file', 'bg-secondary text-on-secondary'],
    ];

    // Gaya yang dipakai berulang pada desain.
    $kartu = 'scroll-mt-20 rounded-xl bg-surface-container-lowest p-space-lg shadow-sm md:p-space-xl';
    $ikonBagian = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-secondary-fixed text-on-secondary-fixed';
    $nomorBagian = 'font-label-sm text-label-sm tracking-wider text-secondary uppercase';
    $judulBagian = 'font-headline-md text-headline-md text-on-surface';
    $label = 'mb-space-sm block text-label-lg text-on-surface';
    $input = 'h-11 w-full rounded-xl bg-surface-container-low px-space-md text-body-md text-on-surface transition-colors placeholder:text-outline focus:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40';
@endphp

<div class="flex flex-col gap-space-xl">
    {{-- Penunjuk langkah --}}
    <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($langkah as $nama)
                <button type="button" data-step="{{ $loop->iteration }}" @if ($loop->iteration === 1) aria-current="step" @endif
                        class="group flex items-center gap-space-md rounded-xl bg-surface-container-low p-space-md text-left text-on-surface-variant transition-all hover:bg-surface-container-high hover:text-on-surface aria-[current=step]:bg-primary-container aria-[current=step]:text-on-primary">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface-container-highest font-headline-sm text-headline-sm text-on-surface-variant group-aria-[current=step]:bg-on-primary group-aria-[current=step]:text-primary">{{ $loop->iteration }}</span>
                    <span class="min-w-0">
                        <span class="block text-label-sm uppercase group-aria-[current=step]:text-on-primary-container">Langkah {{ $loop->iteration }}</span>
                        <span class="block text-label-lg leading-tight">{{ $nama }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Bagian 1 --}}
    <section id="langkah-1" data-section="1" class="{{ $kartu }}">
        <div class="mb-space-lg flex items-center gap-space-md">
            <div class="{{ $ikonBagian }}"><x-icon name="report_problem" class="text-[22px]" /></div>
            <div>
                <span class="{{ $nomorBagian }}">Bagian 1 dari 4</span>
                <h2 class="{{ $judulBagian }}">Informasi Kerusakan</h2>
            </div>
        </div>

        <div class="flex flex-col gap-space-lg">
            <fieldset>
                <legend class="{{ $label }}">Kategori Infrastruktur <span class="text-error">*</span></legend>
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    @foreach ($jenisObjek as $nilai => [$judul, $keterangan, $ikon, $warna])
                        <label class="relative flex cursor-pointer items-start gap-space-md rounded-xl bg-surface-container-low p-space-lg transition-all hover:bg-surface-container-high has-[:checked]:bg-primary-fixed has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-secondary">
                            <input type="radio" name="object_type" value="{{ $nilai }}" data-object-type data-label="{{ $judul }}" class="sr-only" @checked($jenisDipilih === $nilai)>
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $warna }}"><x-icon :name="$ikon" class="text-[26px]" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-headline-sm text-headline-sm text-on-surface">{{ $judul }}</span>
                                <span class="mt-space-xs block text-body-sm text-on-surface-variant">{{ $keterangan }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-2">
                <div>
                    <label for="category_id" class="{{ $label }}">Jenis Kerusakan <span class="text-error">*</span></label>
                    <div class="relative">
                        <select id="category_id" name="category_id" required class="{{ $input }} appearance-none pr-10">
                            <option value="">Pilih jenis kerusakan</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" data-type="{{ $category->object_type }}" @selected($kategoriDipilih == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <x-icon name="expand_more" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-on-surface-variant" />
                    </div>
                    @error('category_id') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="title" class="{{ $label }}">Judul Laporan <span class="text-error">*</span></label>
                    <input id="title" name="title" type="text" value="{{ old('title', $report->title) }}" required maxlength="150" placeholder="Contoh: Lubang jalan sedalam ±20 cm di tikungan SPBU Sigli" class="{{ $input }}">
                    @error('title') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="description" class="{{ $label }}">Deskripsi Kerusakan <span class="text-error">*</span></label>
                <textarea id="description" name="description" rows="4" required minlength="20" maxlength="2000" placeholder="Jelaskan kondisi kerusakan secara rinci, perkiraan ukuran, serta dampaknya terhadap pengguna jalan (minimal 20 karakter)..." class="{{ $input }} h-auto resize-none py-space-md">{{ old('description', $report->description) }}</textarea>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    {{-- Bagian 2 --}}
    <section id="langkah-2" data-section="2" class="{{ $kartu }}">
        <div class="mb-space-lg flex flex-col justify-between gap-space-md sm:flex-row sm:items-center">
            <div class="flex items-center gap-space-md">
                <div class="{{ $ikonBagian }}"><x-icon name="location_on" class="text-[22px]" /></div>
                <div>
                    <span class="{{ $nomorBagian }}">Bagian 2 dari 4</span>
                    <h2 class="{{ $judulBagian }}">Lokasi Kerusakan</h2>
                </div>
            </div>
            <button type="button" data-gps class="flex items-center gap-space-sm self-start rounded-xl bg-secondary-container px-space-md py-space-sm text-label-lg text-on-secondary-fixed transition-colors hover:bg-secondary-fixed-dim disabled:opacity-60 sm:self-auto">
                <x-icon name="my_location" class="text-[18px]" /> <span data-gps-text>Gunakan Lokasi GPS Saya</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-space-xl lg:grid-cols-12">
            <div class="flex flex-col gap-space-lg lg:col-span-5">
                <div>
                    <label for="location_name" class="{{ $label }}">Nama Jalan atau Jembatan <span class="text-error">*</span></label>
                    <input id="location_name" name="location_name" type="text" value="{{ old('location_name', $report->location_name) }}" required maxlength="150" placeholder="Contoh: Jl. Banda Aceh - Medan Km 112" class="{{ $input }}">
                    @error('location_name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="village" class="{{ $label }}">Desa / Gampong <span class="text-error">*</span></label>
                    <input id="village" name="village" type="text" value="{{ old('village', $report->village) }}" required maxlength="100" placeholder="Contoh: Gampong Blok Sawah" class="{{ $input }}">
                    @error('village') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="district" class="{{ $label }}">Kecamatan di Kab. Pidie <span class="text-error">*</span></label>
                    <div class="relative">
                        <select id="district" name="district" required class="{{ $input }} appearance-none pr-10">
                            <option value="">Pilih kecamatan</option>
                            @foreach (config('jalankita.districts') as $district)
                                <option value="{{ $district }}" @selected(old('district', $report->district) === $district)>Kecamatan {{ $district }}</option>
                            @endforeach
                        </select>
                        <x-icon name="expand_more" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-on-surface-variant" />
                    </div>
                    @error('district') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-space-md">
                    <div>
                        <label for="latitude" class="mb-space-xs block text-label-md text-on-surface-variant">Latitude</label>
                        <input id="latitude" name="latitude" type="text" value="{{ old('latitude', $report->latitude) }}" readonly placeholder="Klik peta" class="h-11 w-full rounded-xl bg-surface-container px-space-md font-mono text-body-md text-on-surface placeholder:text-outline focus:outline-none">
                    </div>
                    <div>
                        <label for="longitude" class="mb-space-xs block text-label-md text-on-surface-variant">Longitude</label>
                        <input id="longitude" name="longitude" type="text" value="{{ old('longitude', $report->longitude) }}" readonly placeholder="Klik peta" class="h-11 w-full rounded-xl bg-surface-container px-space-md font-mono text-body-md text-on-surface placeholder:text-outline focus:outline-none">
                    </div>
                </div>
                @error('latitude') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col lg:col-span-7">
                <div class="relative isolate h-80 min-h-[300px] w-full overflow-hidden rounded-xl bg-surface-container shadow-sm lg:h-auto lg:flex-1">
                    <div class="absolute inset-0 z-0 cursor-crosshair!" data-map-picker
                         data-lat="{{ config('jalankita.map.lat') }}" data-lng="{{ config('jalankita.map.lng') }}" data-zoom="{{ config('jalankita.map.zoom') }}"></div>
                    <div class="absolute right-3 bottom-3 left-3 z-10 flex items-center justify-between gap-space-sm rounded-xl bg-surface/90 p-space-sm px-space-md shadow-sm backdrop-blur-md">
                        <div class="flex items-center gap-space-sm text-body-sm text-on-surface">
                            <x-icon name="touch_app" class="text-[18px] text-secondary" />
                            <span>Klik pada area peta untuk memindahkan titik lokasi kerusakan</span>
                        </div>
                        <span data-map-status aria-live="polite" class="hidden text-label-sm text-secondary sm:inline">Belum Ada Titik</span>
                    </div>
                </div>
                <p data-error="lokasi" class="error" role="alert" hidden></p>
            </div>
        </div>

        {{-- Tampilan penanda pada peta --}}
        <template data-pin>
            <div class="absolute top-0 left-0 flex w-max -translate-x-1/2 -translate-y-[calc(100%-4px)] flex-col items-center">
                <div class="mb-1 rounded-lg bg-primary px-space-sm py-space-xs font-label-sm text-label-sm whitespace-nowrap text-on-primary shadow-md">Titik Kerusakan</div>
                <x-icon name="location_on" class="text-[40px] text-error drop-shadow-md" />
            </div>
        </template>
    </section>

    {{-- Bagian 3 --}}
    <section id="langkah-3" data-section="3" class="{{ $kartu }}">
        <div class="mb-space-lg flex items-center gap-space-md">
            <div class="{{ $ikonBagian }}"><x-icon name="photo_camera" class="text-[22px]" /></div>
            <div>
                <span class="{{ $nomorBagian }}">Bagian 3 dari 4</span>
                <h2 class="{{ $judulBagian }}">Dokumentasi Foto</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-space-xl lg:grid-cols-12" data-photos data-max-count="{{ $maxFoto }}" data-max-kb="{{ $maxKb }}">
            <div class="lg:col-span-5">
                <label data-dropzone class="relative flex min-h-56 w-full cursor-pointer flex-col items-center justify-center rounded-xl bg-surface-container-low p-space-lg text-center transition-colors hover:bg-surface-container-high has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-secondary data-dragging:bg-surface-container-high data-dragging:ring-2 data-dragging:ring-secondary">
                    <span class="mb-space-md flex h-14 w-14 items-center justify-center rounded-full bg-secondary-fixed text-on-secondary-fixed"><x-icon name="cloud_upload" class="text-[28px]" /></span>
                    <span class="mb-space-xs font-headline-sm text-headline-sm text-on-surface">Seret &amp; lepas foto di sini</span>
                    <span class="mb-space-md text-body-sm text-on-surface-variant">atau klik untuk memilih file dari perangkat Anda</span>
                    <span class="rounded-full bg-surface-container-highest px-space-sm py-space-xs text-label-sm text-on-surface-variant">Format: JPG, PNG • Maks. {{ $maxKb / 1024 }}MB per foto</span>
                    <input type="file" name="photos[]" multiple accept="image/jpeg,image/png" class="sr-only">
                </label>
                <p data-error="foto" class="error whitespace-pre-line" role="alert" hidden></p>
                @if ($errors->any())
                    <p class="error">Foto yang tadi dipilih perlu dipilih kembali.</p>
                @endif
            </div>

            <div class="lg:col-span-7">
                <div class="mb-space-sm flex flex-wrap items-center justify-between gap-space-xs">
                    <span class="text-label-lg text-on-surface">Foto Terunggah (<span data-photo-count>{{ $report->exists ? $report->photos->count() : 0 }}</span>)</span>
                    <span class="text-body-sm text-on-surface-variant">Pastikan foto terlihat jelas dan tidak buram</span>
                </div>

                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2" data-photo-grid>
                    @if ($report->exists)
                        @foreach ($report->photos as $photo)
                            <div data-old-photo class="group relative overflow-hidden rounded-xl bg-surface-container-low">
                                <input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" class="sr-only" tabindex="-1" aria-hidden="true" @checked(in_array($photo->id, old('remove_photos', [])))>
                                <div class="aspect-video w-full overflow-hidden">
                                    <img src="{{ route('photos.report', $photo) }}" alt="{{ $photo->original_name }}" class="h-full w-full object-cover transition group-has-[:checked]:opacity-30">
                                </div>
                                <div class="flex items-center justify-between gap-space-sm p-space-sm px-space-md">
                                    <div class="min-w-0">
                                        <div class="truncate text-label-md text-on-surface">{{ $photo->original_name }}</div>
                                        <div data-old-note class="text-body-sm text-on-surface-variant">Foto tersimpan</div>
                                    </div>
                                    <button type="button" data-toggle-old title="Hapus Foto" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-error-container text-on-error-container transition-colors hover:bg-error hover:text-white">
                                        <x-icon name="delete" class="text-[18px]" />
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div data-photo-empty class="flex h-56 items-center justify-center rounded-xl border-2 border-dashed border-outline-variant text-body-sm text-on-surface-variant" @if ($report->exists) hidden @endif>
                    Belum ada foto yang dipilih (maksimal {{ $maxFoto }} foto)
                </div>
            </div>

            {{-- Tampilan satu kartu foto baru --}}
            <template data-photo-card>
                <div data-new-photo class="group relative overflow-hidden rounded-xl bg-surface-container-low">
                    <div class="aspect-video w-full overflow-hidden">
                        <img alt="" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                    </div>
                    <div class="flex items-center justify-between gap-space-sm p-space-sm px-space-md">
                        <div class="min-w-0">
                            <div data-name class="truncate text-label-md text-on-surface"></div>
                            <div data-size class="text-body-sm text-on-surface-variant"></div>
                        </div>
                        <button type="button" data-remove title="Hapus Foto" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-error-container text-on-error-container transition-colors hover:bg-error hover:text-white">
                            <x-icon name="delete" class="text-[18px]" />
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- Bagian 4 --}}
    <section id="langkah-4" data-section="4" class="{{ $kartu }}">
        <div class="mb-space-lg flex items-center gap-space-md">
            <div class="{{ $ikonBagian }}"><x-icon name="fact_check" class="text-[22px]" /></div>
            <div>
                <span class="{{ $nomorBagian }}">Bagian 4 dari 4</span>
                <h2 class="{{ $judulBagian }}">Konfirmasi &amp; Kirim Laporan</h2>
            </div>
        </div>

        <div class="mb-space-lg rounded-xl bg-surface-container-low p-space-lg">
            <div class="mb-space-md text-label-lg text-primary">Ringkasan Laporan Anda</div>
            <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
                <div class="min-w-0 rounded-xl bg-surface-container-lowest p-space-md break-words">
                    <div class="text-label-sm text-on-surface-variant uppercase">Kategori &amp; Jenis</div>
                    <div data-summary="type" class="mt-space-xs text-label-lg text-on-surface">-</div>
                    <div data-summary="category" class="text-body-sm text-on-surface-variant">-</div>
                </div>
                <div class="min-w-0 rounded-xl bg-surface-container-lowest p-space-md break-words">
                    <div class="text-label-sm text-on-surface-variant uppercase">Lokasi</div>
                    <div data-summary="location" class="mt-space-xs text-label-lg text-on-surface">-</div>
                    <div data-summary="area" class="text-body-sm text-on-surface-variant">-</div>
                </div>
                <div class="min-w-0 rounded-xl bg-surface-container-lowest p-space-md break-words">
                    <div class="text-label-sm text-on-surface-variant uppercase">Titik Koordinat &amp; Lampiran</div>
                    <div data-summary="coordinates" class="mt-space-xs font-mono text-body-md text-on-surface">-</div>
                    <div class="text-body-sm text-on-surface-variant"><span data-summary="photos">0</span> Foto Dokumentasi Terlampir</div>
                </div>
            </div>
        </div>

        <label class="mb-space-xl flex cursor-pointer items-start gap-space-md rounded-xl bg-surface-container-low p-space-md">
            <input type="checkbox" name="statement" value="1" required class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer rounded accent-primary" @checked(old('statement'))>
            <span class="text-body-md text-on-surface">Saya menyatakan bahwa informasi dan foto yang saya kirimkan adalah benar dan sesuai kondisi lapangan.</span>
        </label>

        <div class="flex flex-col-reverse items-center justify-end gap-space-md sm:flex-row">
            <a href="{{ $report->exists ? route('warga.reports.show', $report) : route('warga.dashboard') }}" class="flex w-full items-center justify-center gap-space-sm rounded-xl bg-surface-container-low px-space-xl py-space-md text-label-lg text-secondary transition-colors hover:bg-surface-container-high sm:w-auto">
                <x-icon name="close" class="text-[20px]" /> Batal
            </a>
            <button type="submit" data-submit class="flex w-full items-center justify-center gap-space-sm rounded-xl bg-primary-container px-space-xl py-space-md text-label-lg text-on-primary shadow-sm transition-all hover:bg-primary disabled:opacity-60 sm:w-auto">
                <x-icon :name="$report->exists ? 'save' : 'send'" class="text-[20px]" /> {{ $report->exists ? 'Simpan Perubahan' : 'Kirim Laporan' }}
            </button>
        </div>
    </section>
</div>