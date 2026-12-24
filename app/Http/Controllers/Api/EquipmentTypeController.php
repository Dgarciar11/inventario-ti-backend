<?php

namespace App\Http\Controllers\Api;

use App\Models\EquipmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentTypeController extends ApiController
{
    // Lista los tipos. Los inactivos solo se devuelven a un admin que los pida.
    public function index(Request $request): JsonResponse
    {
        $query = EquipmentType::query()->orderBy('name');

        $includeInactive = $request->boolean('include_inactive') && $request->user()->isAdmin();

        if (! $includeInactive) {
            $query->active();
        }

        return $this->success($query->get()->map(fn ($type) => $this->present($type))->values());
    }

    // Crea un tipo nuevo.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $type = EquipmentType::create($data);

        return $this->created($this->present($type), 'Tipo de equipo creado correctamente.');
    }

    // Edita nombre y categoría.
    public function update(Request $request, EquipmentType $equipmentType): JsonResponse
    {
        $data = $request->validate($this->rules($equipmentType));

        $equipmentType->update($data);

        return $this->success($this->present($equipmentType), 'Tipo de equipo actualizado correctamente.');
    }

    // Activa o desactiva el tipo. No se borra para no dejar equipos huérfanos.
    public function toggle(EquipmentType $equipmentType): JsonResponse
    {
        $equipmentType->update(['is_active' => ! $equipmentType->is_active]);

        return $this->success($this->present($equipmentType), 'Estado actualizado correctamente.');
    }

    // Reglas de validación; al editar se ignora el propio registro en la regla unique.
    private function rules(?EquipmentType $current = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('equipment_types', 'name')->ignore($current?->id)],
            'category' => ['required', Rule::in([EquipmentType::CATEGORY_MAIN, EquipmentType::CATEGORY_ACCESSORY])],
        ];
    }

    private function present(EquipmentType $type): array
    {
        return $type->only(['id', 'name', 'category', 'is_active']);
    }
}
