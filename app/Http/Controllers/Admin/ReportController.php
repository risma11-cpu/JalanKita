<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStatusRequest;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Menu "Verifikasi Laporan": langsung buka laporan antrean pertama.
        if ($request->query('mode') === 'verifikasi') {
            $first = $this->queue($request)->first();

            return $first
                ? redirect()->route('admin.reports.show', ['report' => $first] + $request->query())
                : view('admin.reports.show', $this->workspace($request, null));
        }

                if (in_array($request->query('ekspor'), ['excel', 'csv', 'geojson', 'kml'], true)) {
            return $this->export($request, $request->query('ekspor'));
        }

        $counts = Report::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $perPage = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : 10;

        return view('admin.reports.index', [
            'counts' => $counts,
            'total' => (int) $counts->sum(),
            'newThisWeek' => Report::query()->where('created_at', '>=', now()->subDays(6)->startOfDay())->count(),
            'overdue' => Report::query()->where('status', ReportStatus::Menunggu)->where('created_at', '<', now()->subDays(3))->count(),
            'types' => Report::query()->toBase()
                ->join('categories', 'categories.id', '=', 'reports.category_id')
                ->selectRaw('categories.object_type as object_type, count(*) as total')
                ->groupBy('categories.object_type')
                ->pluck('total', 'object_type'),
            'filters' => array_filter($request->only(['q', 'type', 'status', 'district', 'dari', 'sampai', 'sort', 'per']), 'is_string'),
            'perPage' => $perPage,
            'reports' => $this->filtered($request)->with(['user', 'category'])->paginate($perPage)->withQueryString(),
            'markers' => $this->filtered($request)->limit(200)->get()
                ->map(fn (Report $report) => $report->toMarker(route('admin.reports.show', $report)))
                ->all(),
            'topDistrict' => $this->filtered($request)->reorder()->toBase()
                ->selectRaw('district, count(*) as total')
                ->groupBy('district')
                ->orderByDesc('total')
                ->first(),
        ]);
    }

    public function show(Request $request, Report $report)
    {
        Gate::authorize('view', $report);

        $report->load(['user', 'category', 'photos', 'histories.changer', 'followUpPhotos']);

        return view('admin.reports.show', $this->workspace($request, $report));
    }

    public function updateStatus(UpdateStatusRequest $request, Report $report, ReportService $service)
    {
        $service->changeStatus(
            $report,
            $request->user(),
            ReportStatus::from($request->validated('current_status')),
            ReportStatus::from($request->validated('status')),
            $request->validated('notes'),
            $request->file('photos', []),
            $request->validated('caption'),
        );

        return back()->with('success', 'Perubahan laporan tersimpan.');
    }

    /** Daftar laporan sesuai pencarian, filter, dan rentang tanggal halaman Data Laporan. */
    private function filtered(Request $request): Builder
    {
        $date = function (string $key) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
        };

        return Report::query()
            ->filter($request->query())
            ->when($date('dari'), fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($date('sampai'), fn (Builder $query, string $until) => $query->whereDate('created_at', '<=', $until));
    }

    /** Unduhan data sesuai filter: CSV (untuk Excel atau umum) dan GeoJSON. */
    private function export(Request $request, string $format)
    {
        $reports = $this->filtered($request)->with(['category', 'user'])->get();
        $name = 'laporan-jalankita-'.now()->format('Ymd-His');
        $row = fn (Report $report): array => [
            'kode' => $report->code,
            'tanggal' => $report->created_at->format('Y-m-d H:i'),
            'status' => $report->status->label(),
            'infrastruktur' => $report->category->typeLabel(),
            'kategori' => $report->category->name,
            'judul' => $report->title,
            'lokasi' => $report->location_name,
            'gampong' => $report->village,
            'kecamatan' => $report->district,
        ];

        if ($format === 'geojson') {
            // Identitas pelapor sengaja tidak disertakan pada lapisan peta.
            $collection = [
                'type' => 'FeatureCollection',
                'features' => $reports->map(fn (Report $report) => [
                    'type' => 'Feature',
                    'geometry' => ['type' => 'Point', 'coordinates' => [$report->longitude, $report->latitude]],
                    'properties' => $row($report),
                ])->all(),
            ];

            return response()->streamDownload(function () use ($collection) {
                echo json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }, "{$name}.geojson", ['Content-Type' => 'application/geo+json']);
        }
                if ($format === 'kml') {
            $xml = fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED, 'UTF-8');

            return response()->streamDownload(function () use ($reports, $row, $xml) {
                echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
                echo '<kml xmlns="http://www.opengis.net/kml/2.2"><Document><name>Laporan JalanKita Pidie</name>'."\n";

                foreach ($reports as $report) {
                    $data = $row($report);
                    $info = "{$data['judul']} | {$data['status']} | {$data['kategori']} | {$data['lokasi']}, Kec. {$data['kecamatan']}";

                    echo '<Placemark><name>'.$xml($report->code).'</name><description>'.$xml($info).'</description>'
                        .'<Point><coordinates>'.$report->longitude.','.$report->latitude.'</coordinates></Point></Placemark>'."\n";
                }

                echo '</Document></kml>';
            }, "{$name}.kml", ['Content-Type' => 'application/vnd.google-earth.kml+xml']);
        }

        // Excel berbahasa Indonesia memakai titik koma sebagai pemisah kolom.
        $delimiter = $format === 'excel' ? ';' : ',';

        // Teks yang diawali tanda rumus diberi kutip agar tidak dijalankan oleh Excel.
        $safe = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

        // Format Excel: desimal memakai koma, dan nomor HP diberi spasi agar angka 0 di depan tidak hilang.
        $excel = $format === 'excel';
        $decimal = fn (float $value) => $excel ? str_replace('.', ',', (string) $value) : $value;
        $phone = fn (?string $value) => $excel && $value ? trim(chunk_split($value, 4, ' ')) : $value;

        return response()->streamDownload(function () use ($reports, $row, $safe, $decimal, $phone, $delimiter) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Kode', 'Tanggal', 'Status', 'Infrastruktur', 'Kategori', 'Judul', 'Lokasi', 'Gampong', 'Kecamatan',
                'Uraian', 'Latitude', 'Longitude', 'Pelapor', 'Nomor HP',
            ], $delimiter, '"', '');

            foreach ($reports as $report) {
                $values = [...array_values($row($report)), $report->description, $decimal($report->latitude), $decimal($report->longitude), $report->user->name, $phone($report->user->phone)];
                fputcsv($output, array_map($safe, $values), $delimiter, '"', '');
            }

            fclose($output);
        }, "{$name}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Antrean laporan yang menunggu verifikasi, mengikuti filter halaman. */
    private function queue(Request $request): Builder
    {
        return Report::query()->filter([
            'status' => ReportStatus::Menunggu->value,
            'district' => $request->query('district'),
            'type' => $request->query('type'),
            'sort' => $request->query('urut') === 'terbaru' ? 'terbaru' : 'terlama',
        ]);
    }

    /** Data halaman verifikasi: antrean di kiri dan laporan terpilih di kanan. */
    private function workspace(Request $request, ?Report $report): array
    {
        $queue = $this->queue($request);
        $limit = max(5, min(100, (int) $request->query('jumlah', 5)));

        $byDistrict = Report::query()
            ->where('status', ReportStatus::Menunggu)
            ->toBase()
            ->selectRaw('district, count(*) as total')
            ->groupBy('district')
            ->pluck('total', 'district');

        return [
            'report' => $report,
            'queueTotal' => (clone $queue)->count(),
            'queue' => $queue->with(['category', 'photos'])->limit($limit)->get(),
            'limit' => $limit,
            'filters' => array_filter($request->only(['district', 'type', 'urut']), 'is_string'),
            'byDistrict' => $byDistrict,
            'pendingTotal' => $byDistrict->sum(),
            'reporterTotal' => $report?->user->reports()->count() ?? 0,
            'reporterDone' => $report?->user->reports()->where('status', ReportStatus::Selesai)->count() ?? 0,
        ];
    }
}