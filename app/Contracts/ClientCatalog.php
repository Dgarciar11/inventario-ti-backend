<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

//Contrato de la fuente de clientes: hoy es un mock, mañana la BD real.
interface ClientCatalog
{
    // Devuelve todos los clientes con la forma ['id', 'nombre', 'numero_identificacion']
    public function all(): Collection;

    // Busca un cliente por su id; null si no existe.
    public function find(int $id): ?array;
}
