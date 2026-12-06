<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = array_filter($request->only(['q', 'status', 'urut', 'per']), 'is_string');
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $sort = $filters['urut'] ?? '';
        $perPage = in_array((int) ($filters['per'] ?? 10), [25, 50], true) ? (int) $filters['per'] : 10;

        // Halaman ini hanya mengelola akun masyarakat, bukan akun admin.
        $residents = fn () => User::query()->where('role', User::ROLE_USER);

        $users = $residents()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->withCount([
                'reports',
                'reports as pending_count' => fn ($query) => $query->where('status', ReportStatus::Menunggu->value),
                'reports as done_count' => fn ($query) => $query->where('status', ReportStatus::Selesai->value),
            ]);

        match ($sort) {
            'terlama' => $users->oldest()->orderBy('id'),
            'nama' => $users->orderBy('name')->orderBy('id'),
            'laporan' => $users->orderByDesc('reports_count')->orderBy('name'),
            default => $users->latest()->orderByDesc('id'),
        };

        return view('admin.users.index', [
            'users' => $users->paginate($perPage)->withQueryString(),
            'filters' => $filters,
            'perPage' => $perPage,
            'total' => $residents()->count(),
            'active' => $residents()->where('is_active', true)->count(),
            'newThisMonth' => $residents()->where('created_at', '>=', now()->startOfMonth())->count(),
            'reporters' => $residents()->has('reports')->count(),
        ]);
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin(), 403);

        $user->is_active = ! $user->is_active;
        $user->save();

        return back()->with('success', "Akun {$user->name} ".($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    /** Warga lupa kata sandi: admin membuat kata sandi sementara yang hanya tampil sekali. */
    public function resetPassword(User $user)
    {
        abort_if($user->isAdmin(), 403);

        // Memenuhi aturan kata sandi: huruf besar, huruf kecil, dan angka.
        $temporary = Str::upper(Str::random(3)).Str::lower(Str::random(4)).random_int(1000, 9999);

        $user->password = $temporary;
        $user->setRememberToken(Str::random(60));
        $user->save();

        return back()
            ->with('success', "Kata sandi {$user->name} direset. Berikan kata sandi sementara di bawah ini kepada pemilik akun.")
            ->with('temp_password', $temporary);
    }
}