<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ClientAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientAccessTest extends TestCase
{
    use RefreshDatabase;

    // Asigna un cliente a un usuario en la tabla intermedia.
    private function assignClient(User $user, int $clientId): void
    {
        DB::table('client_user')->insert([
            'user_id' => $user->id,
            'client_id' => $clientId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // El administrador recibe todos los clientes del catálogo.
    public function test_admin_ve_todos_los_clientes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    // Un técnico solo recibe los clientes que tiene asignados.
    public function test_tecnico_solo_ve_sus_clientes_asignados(): void
    {
        $tecnico = User::factory()->create();
        $this->assignClient($tecnico, 2);

        $this->actingAs($tecnico)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 2);
    }

    // Sin asignaciones, la lista llega vacía.
    public function test_usuario_sin_asignaciones_recibe_lista_vacia(): void
    {
        $tecnico = User::factory()->create();

        $this->actingAs($tecnico)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // Sin sesión no se puede consultar el catálogo.
    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/clients')->assertUnauthorized();
    }

    // La regla de acceso por cliente se comprueba directamente en el servicio.
    public function test_servicio_rechaza_clientes_no_asignados(): void
    {
        $tecnico = User::factory()->create();
        $this->assignClient($tecnico, 2);

        $service = app(ClientAccessService::class);

        $this->assertTrue($service->canAccess($tecnico, 2));
        $this->assertFalse($service->canAccess($tecnico, 1));
    }

    // Una asignación a un cliente que ya no está en el catálogo se ignora.
    public function test_asignaciones_a_clientes_inexistentes_se_ignoran(): void
    {
        $tecnico = User::factory()->create();
        $this->assignClient($tecnico, 999);

        $this->assertSame([], app(ClientAccessService::class)->authorizedClientIds($tecnico));
    }
}
