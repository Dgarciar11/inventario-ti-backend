<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\LdapDirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class UserController extends ApiController
{
    public function __construct(private LdapDirectoryService $directory)
    {
    }

    // Lista los usuarios registrados en el sistema.
    public function index(): JsonResponse
    {
        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'ldap_username', 'email', 'is_active', 'rol', 'last_login_at']);

        return $this->success($users);
    }

    // Busca personas en LDAP y marca las que ya están registradas.
    public function searchDirectory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        try {
            $found = $this->directory->search($data['q']);
        } catch (RuntimeException $e) {
            return $this->directoryError($e);
        }

        $registered = User::query()
            ->whereIn('ldap_username', array_column($found, 'username'))
            ->pluck('ldap_username')
            ->map(fn ($username) => strtolower($username))
            ->all();

        $results = array_map(
            fn ($person) => $person + [
                'registered' => in_array(strtolower($person['username']), $registered, true),
            ],
            $found
        );

        return $this->success($results);
    }

    // Crea un usuario con los datos reales que devuelve LDAP.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ldap_username' => ['required', 'string', 'max:100'],
            'rol' => ['nullable', Rule::in(User::ROLES)],
        ]);

        try {
            $person = $this->directory->find($data['ldap_username']);
        } catch (RuntimeException $e) {
            return $this->directoryError($e);
        }

        if (! $person) {
            return $this->error(
                'El usuario no existe o está deshabilitado en Active Directory.',
                422
            );
        }

        $user = User::withTrashed()->where('ldap_username', $person['username'])->first();

        if ($user && ! $user->trashed()) {
            return $this->error('El usuario ya está registrado en el sistema.', 422);
        }

        $attributes = [
            'name' => $person['name'],
            'email' => $person['email'] ?: $user?->email,
            'ldap_username' => $person['username'],
            'is_active' => true,
            'rol' => $data['rol'] ?? 'consulta',
        ];

        // Si estaba eliminado, se restaura en lugar de duplicarlo.
        if ($user) {
            $user->restore();
            $user->update($attributes);
        } else {
            $user = User::create($attributes);
        }

        return $this->created($this->present($user), 'Usuario creado correctamente.');
    }

    // Asigna uno de los roles permitidos a un usuario.
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'rol' => ['required', Rule::in(User::ROLES)],
        ]);

        if ($request->user()->is($user)) {
            return $this->error('No puedes modificar tu propio rol.', 422);
        }

        $user->update(['rol' => $data['rol']]);

        return $this->success($this->present($user), 'Rol actualizado correctamente.');
    }

    public function activate(Request $request, User $user): JsonResponse
    {
        return $this->setActive($request, $user, true, 'Usuario activado correctamente.');
    }

    public function deactivate(Request $request, User $user): JsonResponse
    {
        return $this->setActive($request, $user, false, 'Usuario desactivado correctamente.');
    }

    // Eliminación lógica: conserva el historial de asignaciones.
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            return $this->error('No puedes eliminar tu propia cuenta.', 422);
        }

        $user->delete();

        return $this->success([], 'Usuario eliminado correctamente.');
    }

    private function setActive(Request $request, User $user, bool $active, string $message): JsonResponse
    {
        if ($request->user()->is($user)) {
            return $this->error('No puedes cambiar el estado de tu propia cuenta.', 422);
        }

        $user->update(['is_active' => $active]);

        return $this->success($this->present($user), $message);
    }

    private function present(User $user): array
    {
        return $user->only(['id', 'name', 'ldap_username', 'email', 'is_active', 'rol']);
    }

    // Registra el detalle técnico y responde con un mensaje genérico.
    private function directoryError(RuntimeException $e): JsonResponse
    {
        Log::error('Directorio LDAP: ' . $e->getMessage());

        return $this->error(
            'No fue posible consultar el directorio. Intenta de nuevo en unos minutos.',
            503
        );
    }
}
