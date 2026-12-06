@props(['label', 'value', 'icon'])
<div class="card flex items-start justify-between gap-3">
    <div>
        <p class="text-xs font-semibold text-muted uppercase">{{ $label }}</p>
        <p class="mt-2 font-display text-3xl font-bold text-primary tabular-nums">{{ number_format($value, 0, ',', '.') }}</p>
    </div>
    <span class="grid size-11 shrink-0 place-items-center rounded-lg border-[3px] border-black bg-[#ffd447] text-black"><x-icon :name="$icon" /></span>
</div>