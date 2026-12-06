<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReportPolicy
{
    /** Pemilik atau admin. Orang lain mendapat 404 agar keberadaan laporan tidak bocor. */
    public function view(User $user, Report $report): Response
    {
        return $user->isAdmin() || $this->owns($user, $report)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Report $report): Response
    {
        if (! $this->owns($user, $report)) {
            return Response::denyAsNotFound();
        }

        return $report->status === ReportStatus::Menunggu
            ? Response::allow()
            : Response::deny('Laporan hanya dapat diubah atau dihapus saat Menunggu Verifikasi.');
    }

    public function delete(User $user, Report $report): Response
    {
        return $this->update($user, $report);
    }

    public function manageStatus(User $user, Report $report): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, Report $report): bool
    {
        return (int) $report->user_id === (int) $user->id;
    }
}