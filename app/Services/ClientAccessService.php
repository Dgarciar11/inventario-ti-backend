<?php

namespace App\Services;

use App\Contracts\ClientCatalog;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientAccessService
{
    // Laravel inyecta aquí el catálogo (hoy el mock, mañana la BD real).
    public function __construct(private ClientCatalog $catalog)
    {
    }

    // Todos los clientes del catálogo, sin importar el usuario.
    public function allClients(): Collection
    {
        return $this->catalog->all();
    }

    // Ids de los clientes a los que el usuario puede acceder.
    public function authorizedClientIds(User $user): array
    {
        $catalogIds = $this->allClients()->pluck('id')->map(fn ($id) => (int) $id);

        // El administrador ve todos los clientes del catálogo.
        if ($user->rol === 'admin') {
            return $catalogIds->all();
        }

        // Los demás roles solo ven los clientes asignados en client_user.
        $assignedIds = DB::table('client_user')
            ->where('user_id', $user->id)
            ->pluck('client_id')
            ->map(fn ($id) => (int) $id);

        // Se descartan asignaciones de clientes que ya no existen en el catálogo.
        return $assignedIds->intersect($catalogIds)->values()->all();
    }

    // Datos completos de los clientes autorizados (lo que devuelve /api/clients).
    public function authorizedClients(User $user): Collection
    {
        $ids = $this->authorizedClientIds($user);

        return $this->allClients()
            ->filter(fn ($client) => in_array((int) $client['id'], $ids, true))
            ->values();
    }

    // Indica si el usuario puede acceder al cliente solicitado.
    public function canAccess(User $user, int $clientId): bool
    {
        return in_array($clientId, $this->authorizedClientIds($user), true);
    }
}
