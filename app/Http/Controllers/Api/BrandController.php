<?php

namespace App\Http\Controllers\Api;

use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends ApiController
{
    // Lista las marcas; los inactivos solo para un admin que los pida.
    public function index(Request $request): JsonResponse
    {
        $query = Brand::query()->orderBy('name');

        $includeInactive = $request->boolean('include_inactive') && $request->user()->isAdmin();

        if (! $includeInactive) {
            $query->active();
        }

        return $this->success($query->get()->map(fn ($brand) => $this->present($brand))->values());
    }

    // Crea una marca.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $brand = Brand::create($data);

        return $this->created($this->present($brand), 'Marca creada correctamente.');
    }

    // Edita el nombre de la marca.
    public function update(Request $request, Brand $brand): JsonResponse
    {
        $data = $request->validate($this->rules($brand));

        $brand->update($data);

        return $this->success($this->present($brand), 'Marca actualizada correctamente.');
    }

    // Activa o desactiva la marca.
    public function toggle(Brand $brand): JsonResponse
    {
        $brand->update(['is_active' => ! $brand->is_active]);

        return $this->success($this->present($brand), 'Estado actualizado correctamente.');
    }

    private function rules(?Brand $current = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($current?->id)],
        ];
    }

    private function present(Brand $brand): array
    {
        return $brand->only(['id', 'name', 'is_active']);
    }
}
