<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Menunggu = 'menunggu_verifikasi';
    case Diverifikasi = 'diverifikasi';
    case Proses = 'dalam_proses';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Verifikasi',
            self::Diverifikasi => 'Diverifikasi',
            self::Proses => 'Dalam Proses',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
        };
    }

    /** Alur status: tidak bisa mundur, Selesai dan Ditolak bersifat final. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Menunggu => [self::Diverifikasi, self::Ditolak],
            self::Diverifikasi => [self::Proses],
            self::Proses => [self::Selesai],
            self::Selesai, self::Ditolak => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-[#ffb84d] text-black border-black',
            self::Diverifikasi => 'bg-[#4da6ff] text-black border-black',
            self::Proses => 'bg-[#ff85e4] text-black border-black',
            self::Selesai => 'bg-[#c6f432] text-black border-black',
            self::Ditolak => 'bg-[#ff6b6b] text-black border-black',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Menunggu => '#ffb84d',
            self::Diverifikasi => '#4da6ff',
            self::Proses => '#ff85e4',
            self::Selesai => '#8fd400',
            self::Ditolak => '#ff6b6b',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Menunggu => 'hourglass_top',
            self::Diverifikasi => 'fact_check',
            self::Proses => 'engineering',
            self::Selesai => 'task_alt',
            self::Ditolak => 'block',
        };
    }
}