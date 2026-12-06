<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class StatisticController extends Controller
{
    public function index(Request $request)
    {
        $filters = array_filter($request->only(['dari', 'sampai', 'district', 'type']), 'is_string');
        $from = $this->date($filters['dari'] ?? '');
        $until = $this->date($filters['sampai'] ?? '');

        // Tanggal yang terbalik ditukar agar hasilnya tetap masuk akal.
        if ($from && $until && $from > $until) {
            [$from, $until] = [$until, $from];
        }

        $type = isset(Category::TYPES[$filters['type'] ?? '']) ? $filters['type'] : '';
        $district = in_array($filters['district'] ?? '', config('jalankita.districts'), true) ? $filters['district'] : '';

        $reports = Report::query()
            ->filter(['district' => $district, 'type' => $type])
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($until, fn ($query) => $query->whereDate('created_at', '<=', $until))
            ->with(['category', 'histories' => fn ($query) => $query->where('new_status', ReportStatus::Selesai->value)])
            ->get();

        // Lama penyelesaian dihitung sejak laporan dikirim sampai dicatat selesai.
        $durations = $reports
            ->filter(fn (Report $report) => $report->status === ReportStatus::Selesai && $report->histories->isNotEmpty())
            ->map(fn (Report $report) => ($report->histories->first()->created_at->getTimestamp() - $report->created_at->getTimestamp()) / 86400);

        $format = fn (string $value): string => Carbon::parse($value)->locale('id')->translatedFormat('d M Y');

        $data = [
            'from' => $from,
            'until' => $until,
            'type' => $type,
            'district' => $district,
            'periodLabel' => match (true) {
                $from && $until => $format($from).' - '.$format($until),
                (bool) $from => 'Sejak '.$format($from),
                (bool) $until => 'Sampai '.$format($until),
                default => 'Semua Waktu',
            },
            'total' => $reports->count(),
            'byStatus' => $this->countStatus($reports),
            'byType' => $reports->countBy(fn (Report $report) => $report->category->object_type),
            'averageDays' => $durations->avg(),
            'measured' => $durations->count(),
            'trend' => $this->trend($reports, $from, $until),
            'byCategory' => $this->byCategory($reports, $type),
            'byDistrict' => $this->byDistrict($reports),
        ];

        return $request->query('ekspor') === 'rekap'
            ? $this->export($data)
            : view('admin.statistics.index', $data);
    }

    /** Hanya menerima tanggal yang benar dengan format TTTT-BB-HH. */
    private function date(string $value): ?string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
    }

    private function countStatus(Collection $reports): Collection
    {
        return $reports->countBy(fn (Report $report) => $report->status->value);
    }

    /** Laporan masuk per bulan, paling banyak 12 bulan terakhir pada periode. */
    private function trend(Collection $reports, ?string $from, ?string $until): Collection
    {
        $end = ($until ? Carbon::parse($until) : Carbon::now())->startOfMonth();
        $start = $end->copy()->subMonths(11);

        if ($from) {
            $first = Carbon::parse($from)->startOfMonth();

            if ($first->greaterThan($start)) {
                $start = $first->lessThan($end) ? $first : $end->copy();
            }
        }

        $monthly = $reports->groupBy(fn (Report $report) => $report->created_at->format('Y-m'));
        $months = ($end->year - $start->year) * 12 + $end->month - $start->month + 1;

        return collect(range(0, $months - 1))->map(function (int $i) use ($start, $monthly) {
            $month = $start->copy()->addMonths($i)->locale('id');
            $rows = $monthly->get($month->format('Y-m'), collect());

            return [
                'month' => $month->translatedFormat('M'),
                'year' => $month->format('Y'),
                'total' => $rows->count(),
                'done' => $this->countStatus($rows)->get(ReportStatus::Selesai->value, 0),
            ];
        });
    }

    private function byCategory(Collection $reports, string $type): Collection
    {
        $grouped = $reports->groupBy('category_id');

        return Category::query()
            ->when($type !== '', fn ($query) => $query->where('object_type', $type))
            ->orderBy('name')
            ->get()
            ->map(function (Category $category) use ($grouped) {
                $rows = $grouped->get($category->id, collect());

                return [
                    'name' => $category->name,
                    'type' => $category->typeLabel(),
                    'total' => $rows->count(),
                    'done' => $this->countStatus($rows)->get(ReportStatus::Selesai->value, 0),
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    private function byDistrict(Collection $reports): Collection
    {
        return $reports->groupBy('district')
            ->map(fn (Collection $rows, string $name) => [
                'district' => $name,
                'total' => $rows->count(),
                'status' => $this->countStatus($rows),
            ])
            ->sortBy([['total', 'desc'], ['district', 'asc']])
            ->values();
    }

    /** Unduhan rekapitulasi dalam CSV untuk Excel berbahasa Indonesia. */
    private function export(array $data)
    {
        // Teks yang diawali tanda rumus diberi kutip agar tidak dijalankan oleh Excel.
        $safe = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

        return response()->streamDownload(function () use ($data, $safe) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $write = fn (array $row) => fputcsv($output, array_map($safe, $row), ';', '"', '');

            $write(['Rekapitulasi Laporan JalanKita Kabupaten Pidie']);
            $write(['Periode', $data['periodLabel']]);
            $write(['Kecamatan', $data['district'] ?: 'Semua']);
            $write(['Infrastruktur', Category::TYPES[$data['type']] ?? 'Semua']);
            $write(['Total laporan', $data['total']]);
            $write(['Rata-rata penyelesaian (hari)', $data['measured'] ? number_format($data['averageDays'], 1, ',', '') : 'Belum ada']);

            $write([]);
            $write(['Status', 'Jumlah']);

            foreach (ReportStatus::cases() as $status) {
                $write([$status->label(), $data['byStatus'][$status->value] ?? 0]);
            }

            $write([]);
            $write(['Bulan', 'Laporan masuk', 'Sudah selesai']);

            foreach ($data['trend'] as $row) {
                $write([$row['month'].' '.$row['year'], $row['total'], $row['done']]);
            }

            $write([]);
            $write(['Kategori', 'Infrastruktur', 'Jumlah', 'Selesai']);

            foreach ($data['byCategory'] as $row) {
                $write([$row['name'], $row['type'], $row['total'], $row['done']]);
            }

            $write([]);
            $write(['Kecamatan', 'Jumlah', ...array_map(fn (ReportStatus $status) => $status->label(), ReportStatus::cases())]);

            foreach ($data['byDistrict'] as $row) {
                $write([
                    $row['district'],
                    $row['total'],
                    ...array_map(fn (ReportStatus $status) => $row['status'][$status->value] ?? 0, ReportStatus::cases()),
                ]);
            }

            fclose($output);
        }, 'rekap-jalankita-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}