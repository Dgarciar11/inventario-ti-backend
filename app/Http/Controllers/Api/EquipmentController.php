<?php

namespace App\Http\Controllers\Api;

use App\Models\Equipment;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentController extends ApiController
{
    // Estados permitidos y su etiqueta en español.
    private const STATUSES = [
        'available' => 'Disponible',
        'assigned' => 'Asignado',
        'maintenance' => 'En mantenimiento',
        'retired' => 'Retirado',
    ];

    // Lista los equipos del cliente activo, con filtros opcionales.
    public function index(Request $request): JsonResponse
    {
        $clientId = $request->attributes->get('client_id');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'equipment_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);

        $query = Equipment::forClient($clientId)
            ->with($this->relations())
            ->withCount('accessories')
            ->orderBy('asset_number');

        // Búsqueda por número de activo o serie.
        $query->when($filters['q'] ?? null, fn ($q, $text) => $q->where(
            fn ($w) => $w->where('asset_number', 'like', "%{$text}%")
                ->orWhere('serial_number', 'like', "%{$text}%")
        ));

        // El tipo vive en el modelo del catálogo, por eso se filtra con whereHas.
        $query->when($filters['equipment_type_id'] ?? null, fn ($q, $typeId) => $q->whereHas(
            'equipmentModel',
            fn ($m) => $m->where('equipment_type_id', $typeId)
        ));

        $query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status));

        return $this->success($query->get()->map(fn ($e) => $this->present($e))->values());
    }

    // Detalle de un equipo con sus accesorios conectados.
    public function show(Request $request, int $equipment): JsonResponse
    {
        // Se busca dentro del cliente: un id de otro cliente responde 404.
        $record = Equipment::forClient($request->attributes->get('client_id'))
            ->with(array_merge($this->relations(), [
                'accessories.equipmentModel.brand:id,name',
                'accessories.equipmentModel.equipmentType:id,name',
            ]))
            ->withCount('accessories')
            ->findOrFail($equipment);

        return $this->success($this->present($record, true));
    }

    // Crea un equipo en el cliente activo.
    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denyReadOnly($request)) {
            return $denied;
        }

        $clientId = $request->attributes->get('client_id');
        $data = $request->validate($this->rules($clientId));

        if ($error = $this->parentError($clientId, $data['equipment_model_id'], $data['parent_equipment_id'] ?? null)) {
            return $this->error($error, 422);
        }

        // El cliente sale del middleware, nunca del cuerpo de la petición.
        $data['client_id'] = $clientId;
        $data['status'] ??= 'available';

        $equipment = Equipment::create($data);

        return $this->created($this->present($this->reload($equipment)), 'Equipo creado correctamente.');
    }

    // Edita un equipo del cliente activo (se envían todos los campos).
    public function update(Request $request, int $equipment): JsonResponse
    {
        if ($denied = $this->denyReadOnly($request)) {
            return $denied;
        }

        $clientId = $request->attributes->get('client_id');
        $record = Equipment::forClient($clientId)->findOrFail($equipment);

        $data = $request->validate($this->rules($clientId, $record));

        if ($error = $this->parentError($clientId, $data['equipment_model_id'], $data['parent_equipment_id'] ?? null, $record)) {
            return $this->error($error, 422);
        }

        $data['status'] ??= $record->status;
        $data['parent_equipment_id'] ??= null;

        $record->update($data);

        return $this->success($this->present($this->reload($record)), 'Equipo actualizado correctamente.');
    }

    // Conecta un accesorio a un equipo principal; con null lo desvincula.
    public function setParent(Request $request, int $equipment): JsonResponse
    {
        if ($denied = $this->denyReadOnly($request)) {
            return $denied;
        }

        $clientId = $request->attributes->get('client_id');
        $record = Equipment::forClient($clientId)->findOrFail($equipment);

        $data = $request->validate([
            'parent_equipment_id' => ['nullable', 'integer'],
        ]);
        $parentId = $data['parent_equipment_id'] ?? null;

        if ($error = $this->parentError($clientId, $record->equipment_model_id, $parentId, $record)) {
            return $this->error($error, 422);
        }

        $record->update(['parent_equipment_id' => $parentId]);

        $message = $parentId ? 'Accesorio vinculado correctamente.' : 'Accesorio desvinculado correctamente.';

        return $this->success($this->present($this->reload($record)), $message);
    }

    // Reglas de validación; al editar se ignora el propio equipo en las reglas unique.
    private function rules(int $clientId, ?Equipment $current = null): array
    {
        return [
            // Solo modelos activos (se permite conservar el actual aunque se haya desactivado).
            'equipment_model_id' => [
                'required', 'integer',
                Rule::exists('equipment_models', 'id')->where(function ($query) use ($current) {
                    $query->where(function ($group) use ($current) {
                        $group->where('is_active', true);

                        if ($current) {
                            $group->orWhere('id', $current->equipment_model_id);
                        }
                    });
                }),
            ],
            // Número de activo único dentro del cliente.
            'asset_number' => [
                'required', 'string', 'max:100',
                Rule::unique('equipment', 'asset_number')->where('client_id', $clientId)->ignore($current?->id),
            ],
            // La serie es opcional, pero si viene no se repite dentro del cliente.
            'serial_number' => [
                'nullable', 'string', 'max:100',
                Rule::unique('equipment', 'serial_number')->where('client_id', $clientId)->ignore($current?->id),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'purchase_date' => ['nullable', 'date'],
            'warranty_expires_at' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'parent_equipment_id' => ['nullable', 'integer'],
        ];
    }

    // Reglas de negocio de accesorios; devuelve el mensaje de error o null si todo está bien.
    private function parentError(int $clientId, int|string $modelId, mixed $parentId, ?Equipment $current = null): ?string
    {
        $type = EquipmentModel::with('equipmentType')->findOrFail($modelId)->equipmentType;
        $isAccessory = $type->category === EquipmentType::CATEGORY_ACCESSORY;

        // Un equipo que ya tiene accesorios no puede pasar a ser accesorio.
        if ($current && $isAccessory && $current->accessories()->exists()) {
            return 'Este equipo tiene accesorios conectados; desvincúlalos antes de cambiarlo a un tipo accesorio.';
        }

        if ($parentId === null || $parentId === '') {
            return null;
        }

        $parentId = (int) $parentId;

        if (! $isAccessory) {
            return 'Solo un accesorio puede conectarse a un equipo principal.';
        }

        if ($current && $current->id === $parentId) {
            return 'Un equipo no puede conectarse a sí mismo.';
        }

        // El principal debe existir dentro del mismo cliente.
        $parent = Equipment::forClient($clientId)->with('equipmentModel.equipmentType')->find($parentId);

        if (! $parent) {
            return 'El equipo principal no existe en este cliente.';
        }

        if ($parent->equipmentModel->equipmentType->category !== EquipmentType::CATEGORY_MAIN) {
            return 'El equipo principal debe ser de categoría principal, no un accesorio.';
        }

        return null;
    }

    // El rol de consulta solo puede leer.
    private function denyReadOnly(Request $request): ?JsonResponse
    {
        if ($request->user()->rol === 'consulta') {
            return $this->error('Tu rol solo permite consultar.', 403);
        }

        return null;
    }

    // Relaciones que se cargan siempre para poder mostrar marca, modelo y tipo.
    private function relations(): array
    {
        return [
            'equipmentModel.brand:id,name',
            'equipmentModel.equipmentType:id,name,category',
            'parent:id,asset_number',
        ];
    }

    // Recarga un equipo recién guardado con todo lo necesario para presentarlo.
    private function reload(Equipment $equipment): Equipment
    {
        return $equipment->load($this->relations())->loadCount('accessories');
    }

    // Formato de respuesta; con $withAccessories incluye la lista de accesorios.
    private function present(Equipment $e, bool $withAccessories = false): array
    {
        $model = $e->equipmentModel;

        $data = [
            'id' => $e->id,
            'client_id' => $e->client_id,
            'asset_number' => $e->asset_number,
            'name' => $e->name,
            'serial_number' => $e->serial_number,
            'status' => $e->status,
            'status_label' => self::STATUSES[$e->status] ?? $e->status,
            'equipment_model_id' => $e->equipment_model_id,
            'model' => $model?->name,
            'brand_id' => $model?->brand_id,
            'brand' => $model?->brand?->name,
            'equipment_type_id' => $model?->equipment_type_id,
            'type' => $model?->equipmentType?->name,
            'category' => $model?->equipmentType?->category,
            'parent_equipment_id' => $e->parent_equipment_id,
            'parent_asset_number' => $e->parent?->asset_number,
            'accessories_count' => $e->accessories_count ?? 0,
            'purchase_date' => $e->purchase_date?->toDateString(),
            'warranty_expires_at' => $e->warranty_expires_at?->toDateString(),
            'notes' => $e->notes,
            'is_active' => $e->is_active,
            'current_responsible_employee_id' => $e->current_responsible_employee_id,
        ];

        if ($withAccessories) {
            $data['accessories'] = $e->accessories->map(fn ($a) => [
                'id' => $a->id,
                'asset_number' => $a->asset_number,
                'serial_number' => $a->serial_number,
                'status' => $a->status,
                'status_label' => self::STATUSES[$a->status] ?? $a->status,
                'type' => $a->equipmentModel?->equipmentType?->name,
                'brand' => $a->equipmentModel?->brand?->name,
                'model' => $a->equipmentModel?->name,
            ])->values();
        }

        return $data;
    }
}
