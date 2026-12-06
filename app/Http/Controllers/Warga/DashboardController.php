<?php

namespace App\Http\Controllers\Warga;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Semua query dimulai dari relasi milik pengguna yang login.
        $reports = $request->user()->reports();

        $counts = (clone $reports)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = (int) $counts->sum();
        $done = (int) ($counts[ReportStatus::Selesai->value] ?? 0);

        return view('warga.dashboard', [
            'counts' => $counts,
            'total' => $total,
            'done' => $done,
            'percent' => $total ? (int) round($done / $total * 100) : 0,
            'latest' => (clone $reports)->with('category')->latest()->limit(5)->get(),
            'markers' => $this->markers($request),
        ]);
    }

    public function map(Request $request)
    {
        // Dimulai dari relasi milik pengguna yang login, jadi laporan warga lain tidak pernah ikut terambil.
        $reports = $request->user()->reports()
            ->with(['category', 'photos'])
            ->latest()->orderByDesc('id')
            ->get();

        return view('warga.map', ['reports' => $reports]);
    }

    private function markers(Request $request): array
    {
        return $request->user()->reports()->get()
            ->map(fn ($report) => $report->toMarker(route('warga.reports.show', $report)))
            ->all();
    }
}