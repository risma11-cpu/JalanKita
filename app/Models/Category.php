<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    public const TYPES = ['jalan' => 'Jalan', 'jembatan' => 'Jembatan'];

    protected $fillable = ['name', 'object_type', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->object_type] ?? $this->object_type;
    }
}