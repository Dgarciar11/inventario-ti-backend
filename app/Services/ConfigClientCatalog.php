<?php

namespace App\Services;

use App\Contracts\ClientCatalog;
use Illuminate\Support\Collection;

// Implementación temporal: lee el catálogo ficticio de config/clients.php.
class ConfigClientCatalog implements ClientCatalog
{
    public function all(): Collection
    {
        // Normalizamos los tipos para que el resto del sistema no dependa del formato del mock.
        return collect(config('clients.items'))
            ->map(fn ($client) => [
                'id' => (int) $client['id'],
                'nombre' => (string) $client['nombre'],
                'numero_identificacion' => (string) $client['numero_identificacion'],
            ])
            ->values();
    }

    public function find(int $id): ?array
    {
        return $this->all()->firstWhere('id', $id);
    }
}
