<?php

namespace App\Http\Middleware;

use App\Services\ClientAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientAccess
{
    public function __construct(private ClientAccessService $access)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request -> user();

        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $clientId = $request->input('client_id');

        if (! is_scalar($clientId) || ! ctype_digit((string) $clientId)) {
            return response()->json(['message' => 'Debes indicar un cliente.'], 422);
        }

        if (! $this->access->canAccess($user, (int) $clientId)) {
            return response()->json(['message' => 'No tienes acceso a este cliente.'], 403);
        }

        $request->attributes->set('client_id', (int) $clientId);

        return $next($request);
    }
}
