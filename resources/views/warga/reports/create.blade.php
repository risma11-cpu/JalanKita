@extends('layouts.dashboard')
@section('title', 'Buat Laporan')

@section('content')
<div class="mb-space-xl flex flex-col justify-between gap-space-md md:flex-row md:items-end">
    <div>
        <div class="mb-space-xs flex flex-wrap items-center gap-space-sm">
            <span class="rounded-full bg-secondary-fixed px-space-sm py-space-xs font-label-sm text-label-sm tracking-wider text-on-secondary-fixed uppercase">Layanan Pengaduan Masyarakat</span>
            <span class="text-label-sm text-on-surface-variant">•</span>
            <span class="text-label-sm text-on-surface-variant">Kabupaten Pidie</span>
        </div>
        <h1 class="font-headline-lg text-headline-lg text-primary">Buat Laporan Kerusakan Baru</h1>
        <p class="mt-space-xs max-w-2xl text-body-md text-on-surface-variant">Laporkan kerusakan jalan atau jembatan di sekitar Anda untuk diperiksa dan ditindaklanjuti oleh admin JalanKita.</p>
    </div>
    <a href="{{ route('home') }}#cara-melapor" target="_blank" rel="noopener" class="flex items-center gap-space-xs self-start rounded-xl bg-surface-container-low px-space-md py-space-sm text-label-lg text-on-surface-variant transition-colors hover:bg-surface-container-high hover:text-on-surface md:self-auto">
        <x-icon name="help" class="text-[18px]" /> Panduan Pelaporan
    </a>
</div>

<form method="POST" action="{{ route('warga.reports.store') }}" enctype="multipart/form-data" data-report-form>
    @csrf
    @include('warga.reports._form')
</form>
@endsection