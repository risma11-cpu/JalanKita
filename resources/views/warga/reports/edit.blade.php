@extends('layouts.dashboard')
@section('title', 'Ubah Laporan')

@section('content')
<div class="mb-space-xl">
    <span class="mb-space-xs inline-block rounded-full bg-secondary-fixed px-space-sm py-space-xs font-label-sm text-label-sm tracking-wider text-on-secondary-fixed uppercase">{{ $report->code }}</span>
    <h1 class="font-headline-lg text-headline-lg text-primary">Ubah Laporan Kerusakan</h1>
    <p class="mt-space-xs max-w-2xl text-body-md text-on-surface-variant">Laporan masih dapat diubah selama berstatus Menunggu Verifikasi.</p>
</div>

<form method="POST" action="{{ route('warga.reports.update', $report) }}" enctype="multipart/form-data" data-report-form>
    @csrf
    @method('PUT')
    @include('warga.reports._form')
</form>
@endsection