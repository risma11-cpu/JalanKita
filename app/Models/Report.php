<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    // user_id dan status hanya diisi lewat ReportService.
    protected $fillable = [
        'category_id', 'title', 'description', 'location_name',
        'village', 'district', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function followUpPhotos(): HasMany
    {
        return $this->hasMany(FollowUpPhoto::class)->latest();
    }

    /** Kode tampilan, contoh: LPR-PID-0007. */
    public function getCodeAttribute(): string
    {
        return 'LPR-PID-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $text = fn (string $key): string => is_string($filters[$key] ?? null) ? trim($filters[$key]) : '';

        if (ReportStatus::tryFrom($text('status'))) {
            $query->where('status', $text('status'));
        }

        if ($text('category') !== '') {
            $query->where('category_id', (int) $text('category'));
        }
                if (in_array($text('type'), ['jalan', 'jembatan'], true)) {
            $query->whereHas('category', fn (Builder $q) => $q->where('object_type', $text('type')));
        }
        
        if ($text('district') !== '') {
            $query->where('district', $text('district'));
        }

        if (($search = $text('q')) !== '') {
            $query->where(function (Builder $q) use ($search) {
                if (preg_match('/^(?:LPR-PID-)?0*(\d+)$/i', $search, $match)) {
                    $q->orWhere('id', (int) $match[1]);
                }

                    $q->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('location_name', 'like', "%{$search}%")
                    ->orWhere('village', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $direction = $text('sort') === 'terlama' ? 'asc' : 'desc';

        return $query->orderBy('created_at', $direction)->orderBy('id', $direction);
    }

    /** Data penanda untuk peta Leaflet. */
    public function toMarker(string $url): array
    {
        return [
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'title' => $this->title,
            'code' => $this->code,
            'status' => $this->status->label(),
            'color' => $this->status->color(),
            'url' => $url,
        ];
    }
}