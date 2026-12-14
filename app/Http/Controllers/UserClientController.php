<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ClientAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserClientController extends Controller
{
    // Devuelve los ids de los clientes asignados a un usuario.
    public function show(User $user)
    {
        // Leemos las asignaciones de la tabla intermedia y las convertimos a enteros.
        $clientIds = DB::table('client_user')
            ->where('user_id', $user->id)
            ->pluck('client_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        return response()->json([
            'data' => ['client_ids' => $clientIds],
        ]);
    }

    // Reemplaza todas las asignaciones del usuario por la lista recibida.
    public function update(Request $request, User $user, ClientAccessService $access)
    {
        // Ids válidos según el catálogo de clientes (mock en config/clients.php).
        $catalogIds = $access->allClients()->pluck('id')->map(fn ($id) => (int) $id)->all();

        // La lista debe existir (puede venir vacía), no repetir ids y usar solo clientes del catálogo.
        $validated = $request->validate([
            'client_ids' => ['present', 'array'],
            'client_ids.*' => ['integer', 'distinct', Rule::in($catalogIds)],
        ]);

        // Preparamos las filas que se van a insertar.
        $now = now();
        $rows = collect($validated['client_ids'])
            ->map(fn ($clientId) => [
                'user_id' => $user->id,
                'client_id' => (int) $clientId,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        // Borramos e insertamos dentro de una transacción para no dejar datos a medias.
        DB::transaction(function () use ($user, $rows) {
            DB::table('client_user')->where('user_id', $user->id)->delete();

            if ($rows) {
                DB::table('client_user')->insert($rows);
            }
        });

        return response()->json([
            'data' => ['client_ids' => array_map('intval', $validated['client_ids'])],
        ]);
    }
}
