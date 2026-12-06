<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Batas awal tiap pilihan periode; selain itu berarti semua laporan.
        $starts = [
            'hari' => now()->startOfDay(),
            '7hari' => now()->subDays(6)->startOfDay(),
            'bulan' => now()->startOfMonth(),
        ];
        $period = $request->query('periode');
        $period = is_string($period) && isset($starts[$period]) ? $period : 'bulan';

        $scoped = fn () => Report::query()->when(
            $starts[$period] ?? null,
            fn ($query, $from) => $query->where('reports.created_at', '>=', $from),
        );

        $counts = $scoped()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $types = $scoped()->toBase()
            ->join('categories', 'categories.id', '=', 'reports.category_id')
            ->selectRaw('categories.object_type as object_type, count(*) as total')
            ->groupBy('categories.object_type')
            ->pluck('total', 'object_type');

        // Tren 6 bulan, dikelompokkan di PHP agar tidak bergantung pada jenis database.
        $start = now()->startOfMonth()->subMonths(5);
        $perMonth = Report::query()->where('created_at', '>=', $start)->get(['created_at'])
            ->countBy(fn (Report $report) => $report->created_at->format('Y-m'));

        $trend = collect(range(0, 5))->map(function (int $i) use ($start, $perMonth) {
            $month = $start->copy()->addMonths($i);

            return ['label' => $month->translatedFormat('M'), 'total' => (int) ($perMonth[$month->format('Y-m')] ?? 0)];
        });

        return view('admin.dashboard', [
            'period' => $period,
            'counts' => $counts,
            'total' => (int) $counts->sum(),
            'newThisMonth' => Report::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'types' => $types,
            'trend' => $trend,
            'topDistricts' => $scoped()->toBase()
                ->selectRaw(
                    'district, count(*) as total, sum(case when status in (?, ?) then 0 else 1 end) as aktif',
                    [ReportStatus::Selesai->value, ReportStatus::Ditolak->value],
                )
                ->groupBy('district')
                ->orderByDesc('total')
                ->orderBy('district')
                ->limit(3)
                ->get(),
            'latest' => $scoped()->with(['user', 'category'])
                ->latest()->orderByDesc('id')
                ->paginate(5, ['*'], 'halaman')
                ->withQueryString(),
            'markers' => $this->markers($scoped()->latest()->limit(200)),
        ]);
    }

    public function map(Request $request)
    {
        $filters = array_filter($request->only(['district', 'type', 'status', 'rentang', 'dari', 'sampai']), 'is_string');
        $date = fn (string $key): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$key] ?? '') ? $filters[$key] : null;

        [$from, $until] = match ($filters['rentang'] ?? '') {
            'hari' => [now()->toDateString(), null],
            '7hari' => [now()->subDays(6)->toDateString(), null],
            'bulan' => [now()->startOfMonth()->toDateString(), null],
            'tahun' => [now()->startOfYear()->toDateString(), null],
            'kustom' => [$date('dari'), $date('sampai')],
            default => [null, null],
        };

        $scoped = fn (array $filter) => Report::query()->filter($filter)
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($until, fn ($query) => $query->whereDate('created_at', '<=', $until));

        // Ringkasan dan angka pada pilihan status tidak ikut disaring berdasarkan status.
        $area = ['district' => $filters['district'] ?? null, 'type' => $filters['type'] ?? null];

        $matching = $scoped($filters);
        $matchTotal = (clone $matching)->count();
        $points = $matching->with(['user', 'category', 'photos', 'followUpPhotos', 'histories.changer'])
            ->limit(500)
            ->get()
            ->map(fn (Report $report) => $this->point($report));

        return view('admin.map', [
            'filters' => $filters,
            'from' => $from,
            'until' => $until,
            'counts' => $scoped($area)->reorder()->toBase()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'doneThisMonth' => Report::query()->filter($area)
                ->where('status', ReportStatus::Selesai)
                ->whereHas('histories', fn ($query) => $query
                    ->where('new_status', ReportStatus::Selesai->value)
                    ->where('created_at', '>=', now()->startOfMonth()))
                ->count(),
            'points' => $points->all(),
            'matchTotal' => $matchTotal,
        ]);
    }

    /** Data satu titik pada Peta Kerusakan beserta isi panel inspeksinya. */
    private function point(Report $report): array
    {
        $date = fn ($value): string => $value->locale('id')->translatedFormat('d M Y, H:i').' WIB';
        $followUp = $report->followUpPhotos->first();
        $photo = $followUp ?? $report->photos->first();
        $last = $report->histories->last();
        $phone = $report->user->phone;
        $village = preg_replace('/^(gampong|desa)\s+/i', '', $report->village);

        return [
            'lat' => $report->latitude,
            'lng' => $report->longitude,
            'code' => $report->code,
            'title' => $report->title,
            'status' => $report->status->value,
            'statusLabel' => $report->status->label(),
            'type' => $report->category->typeLabel(),
            'category' => $report->category->name,
            'district' => $report->district,
            'location' => "{$report->location_name}, Gampong {$village}, Kec. {$report->district}, Kab. Pidie",
            'coords' => sprintf('%.5F, %.5F', $report->latitude, $report->longitude),
            'reporter' => $report->user->name,
            'phone' => $phone ? (mb_strlen($phone) > 6 ? mb_substr($phone, 0, 4).'****'.mb_substr($phone, -2) : '****') : '-',
            'photo' => $photo ? route($followUp ? 'photos.followup' : 'photos.report', $photo) : null,
            'photoCaption' => $photo ? ($followUp ? 'Dokumentasi tindak lanjut' : 'Foto laporan warga').' ('.$photo->created_at->locale('id')->translatedFormat('d M Y').')' : '',
            'note' => $last?->notes ?: 'Belum ada catatan penanganan.',
            'noteBy' => $last?->changer?->name ?? 'Sistem',
            'noteDate' => $last ? $date($last->created_at) : '',
            'timeline' => $report->histories
                ->map(fn ($history) => ['title' => $history->heading(), 'date' => $date($history->created_at)])
                ->values()
                ->all(),
            'url' => route('admin.reports.show', $report),
            'updateUrl' => $report->status->allowedNext() === [] ? null : route('admin.reports.show', $report).'#notes',
            'osm' => "https://www.openstreetmap.org/?mlat={$report->latitude}&mlon={$report->longitude}#map=17/{$report->latitude}/{$report->longitude}",
        ];
    }

    private function markers($query): array
    {
        return $query->with('category')->get()
            ->map(fn (Report $report) => $report->toMarker(route('admin.reports.show', $report)) + [
                'type' => $report->category->object_type,
                'district' => $report->district,
                'location' => "{$report->village}, Kec. {$report->district}",
            ])
            ->all();
    }
}