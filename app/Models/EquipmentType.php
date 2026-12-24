<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class EquipmentType extends Model
{
    // Valores permitidos de category.
    public const CATEGORY_MAIN = 'main';
    public const CATEGORY_ACCESSORY = 'accessory';

    protected $fillable = ['name', 'category', 'is_active'];

    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Solo las opciones habilitadas, para los selects del formulario.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function models(): HasMany
    {
        return $this->hasMany(EquipmentModel::class);
    }
}
