@props(['status'])
@php
    $warna = [
        'menunggu_verifikasi' => 'bg-[#ffb84d] text-black',
        'diverifikasi' => 'bg-sky text-black',
        'dalam_proses' => 'bg-[#ff85e4] text-black',
        'selesai' => 'bg-primary-container text-black',
        'ditolak' => 'bg-[#ff6b6b] text-black',
    ][$status->value];
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full border-2 border-black px-space-sm py-space-xs text-label-sm font-bold whitespace-nowrap', $warna]) }}>{{ $status->label() }}</span>