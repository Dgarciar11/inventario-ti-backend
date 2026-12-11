<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientAccessService
{
    public function allClients(): Collection{
        return collect(config('clients.items'));
    }

    public function authorizedClientIds(User $user): array
    {
        $catalogIds = $this->allClients()->pluck('id')->map(fn($id)=>(int)$id);

        if($user->rol === 'admin'){
            return $catalogIds->all();
        }

        $assignedIds = DB::table('client_user')
            ->where('user_id', $user->id)
            ->pluck('client_id')
            ->map(fn($id) => (int)$id);

        return $assignedIds->intersect($catalogIds)->values()->all();
    }

    public function authorizedClients(User $user): Collection
    {
        $ids = $this->authorizedClientIds($user);

        return $this-> allClients()
            ->filter(fn($client) => in_array((int)$client['id'], $ids, true))
            ->values();
    }

    public function canAccess(User $user, int $clientId): bool
    {
        return in_array($clientId, $this->authorizedClientIds($user), true);
    }
}
