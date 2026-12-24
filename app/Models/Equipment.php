<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Equipment extends Model
{
    protected $fillable = [
        'client_id',
        'location_id',
        'area_id',
        'current_responsible_employee_id',
        'equipment_model_id',
        'parent_equipment_id',
        'asset_number',
        'name',
        'serial_number',
        'status',
        'purchase_date',
        'warranty_expires_at',
        'notes',
        'is_active',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // Filtro por cliente: Equipment::forClient($clientId)->get()
    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where($this->getTable() . '.client_id', $clientId);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    // Modelo del catálogo; de aquí salen la marca y el tipo.
    public function equipmentModel(): BelongsTo
    {
        return $this->belongsTo(EquipmentModel::class);
    }

    // Equipo principal al que está conectado este accesorio.
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_equipment_id');
    }

    // Accesorios conectados a este equipo.
    public function accessories(): HasMany
    {
        return $this->hasMany(self::class, 'parent_equipment_id');
    }

    // Antes se llamaba assigment() (con error de ortografía).
    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }
}
