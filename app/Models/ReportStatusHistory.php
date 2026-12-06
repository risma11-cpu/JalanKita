<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportStatusHistory extends Model
{
    protected $fillable = ['changed_by', 'old_status', 'new_status', 'notes'];

    protected function casts(): array
    {
        return [
            'old_status' => ReportStatus::class,
            'new_status' => ReportStatus::class,
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function heading(): string
    {
        return match (true) {
            $this->old_status === null => 'Laporan dikirim',
            $this->old_status === $this->new_status => 'Catatan tindak lanjut',
            default => 'Status: '.$this->new_status->label(),
        };
    }
}