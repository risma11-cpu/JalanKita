<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Models\Category;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

        public function index(Request $request)
    {
        $mine = Report::query()->where('user_id', $request->user()->id);

        return view('warga.reports.index', [
            'counts' => (clone $mine)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reports' => (clone $mine)->with(['category', 'photos', 'histories'])->filter($request->query())->paginate(10)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('warga.reports.create', [
            'report' => new Report,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(ReportRequest $request)
    {
        $report = $this->service->create($request->user(), $request->reportData(), $request->file('photos', []));

        return redirect()->route('warga.reports.show', $report)
            ->with('success', "Laporan {$report->code} berhasil dikirim.");
    }

    public function show(Report $report)
    {
        Gate::authorize('view', $report);

        return view('warga.reports.show', [
            'report' => $report->load(['category', 'photos', 'histories', 'followUpPhotos']),
        ]);
    }

    public function edit(Report $report)
    {
        Gate::authorize('update', $report);

        return view('warga.reports.edit', [
            'report' => $report->load('photos', 'category'),
            'categories' => Category::where('is_active', true)->orWhere('id', $report->category_id)->orderBy('name')->get(),
        ]);
    }

    public function update(ReportRequest $request, Report $report)
    {
        $this->service->update($report, $request->reportData(), $request->file('photos', []), $request->input('remove_photos', []));

        return redirect()->route('warga.reports.show', $report)->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Report $report)
    {
        Gate::authorize('delete', $report);

        $this->service->delete($report);

        return redirect()->route('warga.reports.index')->with('success', 'Laporan berhasil dihapus.');
    }
}