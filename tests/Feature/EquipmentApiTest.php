<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentModel;
use App\Models\User;
use Database\Seeders\EquipmentCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EquipmentCatalogSeeder::class);
    }

    private function actingAsRole(string $rol, array $clientIds = []): User
    {
        $user = User::factory()->create(['rol' => $rol, 'is_active' => true]);

        foreach ($clientIds as $clientId) {
            DB::table('client_user')->insert(['user_id' => $user->id, 'client_id' => $clientId]);
        }

        Sanctum::actingAs($user);

        return $user;
    }

    private function makeEquipment(int $clientId, string $asset, string $modelName, array $extra = []): Equipment
    {
        $model = EquipmentModel::where('name', $modelName)->firstOrFail();

        return Equipment::create([
            'client_id' => $clientId,
            'equipment_model_id' => $model->id,
            'asset_number' => $asset,
        ] + $extra);
    }

    private function modelId(string $name): int
    {
        return EquipmentModel::where('name', $name)->firstOrFail()->id;
    }

    public function test_requiere_sesion(): void
    {
        $this->getJson('/api/equipment?client_id=1')->assertUnauthorized();
    }

    public function test_exige_client_id(): void
    {
        $this->actingAsRole('admin');

        $this->getJson('/api/equipment')->assertUnprocessable();
    }

    // Cada cliente ve solo sus equipos.
    public function test_lista_solo_los_equipos_del_cliente(): void
    {
        $this->actingAsRole('admin');
        $this->makeEquipment(1, 'A-001', 'Latitude 5440');
        $this->makeEquipment(2, 'B-001', 'EliteBook 840');

        $this->getJson('/api/equipment?client_id=1')
            ->assertOk()
            ->assertJsonFragment(['asset_number' => 'A-001'])
            ->assertJsonMissing(['asset_number' => 'B-001']);
    }

    // Un usuario sin acceso al cliente recibe 403.
    public function test_usuario_sin_asignacion_recibe_403(): void
    {
        $this->actingAsRole('tecnico', [2]);

        $this->getJson('/api/equipment?client_id=1')->assertForbidden();
    }

    // Un equipo de otro cliente no se puede consultar por id.
    public function test_detalle_de_otro_cliente_responde_404(): void
    {
        $this->actingAsRole('admin');
        $other = $this->makeEquipment(2, 'B-001', 'Latitude 5440');

        $this->getJson("/api/equipment/{$other->id}?client_id=1")->assertNotFound();
    }

    public function test_consulta_no_puede_crear(): void
    {
        $this->actingAsRole('consulta', [1]);

        $this->postJson('/api/equipment', [
            'client_id' => 1,
            'equipment_model_id' => $this->modelId('Latitude 5440'),
            'asset_number' => 'A-001',
        ])->assertForbidden();
    }

    // Se crea con el cliente del middleware y el activo no se repite dentro del cliente.
    public function test_admin_crea_equipo_y_valida_activo_duplicado(): void
    {
        $this->actingAsRole('admin');
        $payload = [
            'client_id' => 1,
            'equipment_model_id' => $this->modelId('Latitude 5440'),
            'asset_number' => 'A-001',
            'serial_number' => 'SN-1',
        ];

        $this->postJson('/api/equipment', $payload)
            ->assertCreated()
            ->assertJsonFragment(['brand' => 'Dell', 'type' => 'Laptop', 'status' => 'available']);

        $this->postJson('/api/equipment', $payload)->assertUnprocessable();

        // El mismo activo y serie en otro cliente es válido.
        $this->postJson('/api/equipment', ['client_id' => 2] + $payload)->assertCreated();
    }

    // Un accesorio se vincula a un principal del mismo cliente y se puede desvincular.
    public function test_vincula_y_desvincula_accesorio(): void
    {
        $this->actingAsRole('admin');
        $laptop = $this->makeEquipment(1, 'A-001', 'Latitude 5440');
        $mouse = $this->makeEquipment(1, 'A-002', 'B100');

        $this->putJson("/api/equipment/{$mouse->id}/parent", [
            'client_id' => 1,
            'parent_equipment_id' => $laptop->id,
        ])->assertOk()->assertJsonFragment(['parent_asset_number' => 'A-001']);

        $this->getJson("/api/equipment/{$laptop->id}?client_id=1")
            ->assertOk()
            ->assertJsonFragment(['accessories_count' => 1])
            ->assertJsonFragment(['asset_number' => 'A-002']);

        $this->putJson("/api/equipment/{$mouse->id}/parent", [
            'client_id' => 1,
            'parent_equipment_id' => null,
        ])->assertOk();

        $this->assertNull($mouse->fresh()->parent_equipment_id);
    }

    // Reglas: un principal no puede tener padre y el padre debe ser del mismo cliente.
    public function test_rechaza_vinculos_invalidos(): void
    {
        $this->actingAsRole('admin');
        $laptop = $this->makeEquipment(1, 'A-001', 'Latitude 5440');
        $otherLaptop = $this->makeEquipment(1, 'A-003', 'EliteBook 840');
        $foreign = $this->makeEquipment(2, 'B-001', 'Latitude 3440');
        $mouse = $this->makeEquipment(1, 'A-002', 'B100');

        // Un equipo principal no puede conectarse a otro.
        $this->putJson("/api/equipment/{$otherLaptop->id}/parent", [
            'client_id' => 1, 'parent_equipment_id' => $laptop->id,
        ])->assertUnprocessable();

        // El equipo principal es de otro cliente.
        $this->putJson("/api/equipment/{$mouse->id}/parent", [
            'client_id' => 1, 'parent_equipment_id' => $foreign->id,
        ])->assertUnprocessable();
    }
}
