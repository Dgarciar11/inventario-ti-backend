<?php

namespace App\Http\Controllers\Api;

use App\Models\EquipmentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentModelController extends ApiController
{
    // Lista los modelos. Admite brand_id y equipment_type_id para los selects en cascada.
    public function index(Request $request): JsonResponse
    {
        $query = EquipmentModel::query()
            ->with(['brand:id,name', 'equipmentType:id,name'])
            ->orderBy('name');

        // Filtros opcionales: integer() devuelve 0 si no vienen, y when() lo ignora.
        $query->when($request->integer('brand_id'), fn ($q, $id) => $q->where('brand_id', $id));
        $query->when($request->integer('equipment_type_id'), fn ($q, $id) => $q->where('equipment_type_id', $id));

        $includeInactive = $request->boolean('include_inactive') && $request->user()->isAdmin();

        if (! $includeInactive) {
            $query->active();
        }

        return $this->success($query->get()->map(fn ($model) => $this->present($model))->values());
    }

    // Crea un modelo ligado a una marca y a un tipo.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules($request));

        $model = EquipmentModel::create($data);

        return $this->created($this->present($model->load(['brand:id,name', 'equipmentType:id,name'])), 'Modelo creado correctamente.');
    }

    // Edita un modelo.
    public function update(Request $request, EquipmentModel $equipmentModel): JsonResponse
    {
        $data = $request->validate($this->rules($request, $equipmentModel));

        $equipmentModel->update($data);

        return $this->success($this->present($equipmentModel->load(['brand:id,name', 'equipmentType:id,name'])), 'Modelo actualizado correctamente.');
    }

    // Activa o desactiva el modelo.
    public function toggle(EquipmentModel $equipmentModel): JsonResponse
    {
        $equipmentModel->update(['is_active' => ! $equipmentModel->is_active]);

        return $this->success($this->present($equipmentModel->load(['brand:id,name', 'equipmentType:id,name'])), 'Estado actualizado correctamente.');
    }

    // El nombre es único solo dentro de la misma marca y tipo.
    private function rules(Request $request, ?EquipmentModel $current = null): array
    {
        return [
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'equipment_type_id' => ['required', 'integer', Rule::exists('equipment_types', 'id')],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('equipment_models', 'name')
                    ->where('brand_id', $request->input('brand_id'))
                    ->where('equipment_type_id', $request->input('equipment_type_id'))
                    ->ignore($current?->id),
            ],
        ];
    }

    // Devuelve el modelo con los nombres de su marca y tipo para pintarlo directo.
    private function present(EquipmentModel $model): array
    {
        return [
            'id' => $model->id,
            'name' => $model->name,
            'is_active' => $model->is_active,
            'brand_id' => $model->brand_id,
            'brand' => $model->brand?->name,
            'equipment_type_id' => $model->equipment_type_id,
            'equipment_type' => $model->equipmentType?->name,
        ];
    }
}
