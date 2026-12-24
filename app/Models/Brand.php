<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Brand extends Model
{
    protected $fillable = ['name', 'is_active'];

    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Solo las marcas habilitadas.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function models(): HasMany
    {
        return $this->hasMany(EquipmentModel::class);
    }
}
