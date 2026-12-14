<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserClientAssignmentTest extends TestCase
{
    use RefreshDatabase;

    // Un administrador puede asignar clientes y una segunda llamada reemplaza la lista anterior.
    public function test_admin_reemplaza_las_asignaciones_de_un_usuario(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $tecnico = User::factory()->create(['rol' => 'tecnico']);

        // Primera asignación: clientes 1 y 2.
        $this->actingAs($admin)
            ->putJson("/api/users/{$tecnico->id}/clients", ['client_ids' => [1, 2]])
            ->assertOk();

        // Segunda asignación: solo el cliente 3.
        $this->actingAs($admin)
            ->putJson("/api/users/{$tecnico->id}/clients", ['client_ids' => [3]])
            ->assertOk();

        // En la base solo debe quedar el cliente 3.
        $this->assertSame(
            [3],
            DB::table('client_user')->where('user_id', $tecnico->id)->pluck('client_id')->map(fn ($id) => (int) $id)->all()
        );
    }

    // Un técnico no puede modificar asignaciones, ni siquiera las suyas.
    public function test_tecnico_no_puede_cambiar_asignaciones(): void
    {
        $tecnico = User::factory()->create(['rol' => 'tecnico']);

        $this->actingAs($tecnico)
            ->putJson("/api/users/{$tecnico->id}/clients", ['client_ids' => [1]])
            ->assertForbidden();
    }

    // Un cliente que no está en el catálogo se rechaza con error de validación.
    public function test_cliente_inexistente_responde_422(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $tecnico = User::factory()->create(['rol' => 'tecnico']);

        $this->actingAs($admin)
            ->putJson("/api/users/{$tecnico->id}/clients", ['client_ids' => [999]])
            ->assertStatus(422);
    }
}
