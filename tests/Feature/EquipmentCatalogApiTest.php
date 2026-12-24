<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Database\Seeders\EquipmentCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EquipmentCatalogSeeder::class);
    }

    private function actingAsRole(string $rol): User
    {
        $user = User::factory()->create(['rol' => $rol, 'is_active' => true]);
        Sanctum::actingAs($user);

        return $user;
    }

    // Sin sesión no se puede consultar.
    public function test_requiere_sesion(): void
    {
        $this->getJson('/api/catalogs/brands')->assertUnauthorized();
    }

    // Un usuario de solo consulta ve únicamente las opciones activas.
    public function test_usuario_normal_solo_ve_activos(): void
    {
        Brand::where('name', 'Dell')->update(['is_active' => false]);
        $this->actingAsRole('consulta');

        $this->getJson('/api/catalogs/brands?include_inactive=1')
            ->assertOk()
            ->assertJsonMissing(['name' => 'Dell'])
            ->assertJsonFragment(['name' => 'HP']);
    }

    // El admin puede pedir también las inactivas.
    public function test_admin_ve_inactivos_si_los_pide(): void
    {
        Brand::where('name', 'Dell')->update(['is_active' => false]);
        $this->actingAsRole('admin');

        $this->getJson('/api/catalogs/brands?include_inactive=1')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Dell']);
    }

    // El filtro por marca sirve para los selects en cascada.
    public function test_modelos_se_filtran_por_marca(): void
    {
        $this->actingAsRole('consulta');
        $dell = Brand::where('name', 'Dell')->firstOrFail();

        $this->getJson('/api/catalogs/equipment-models?brand_id=' . $dell->id)
            ->assertOk()
            ->assertJsonFragment(['name' => 'Latitude 5440'])
            ->assertJsonMissing(['name' => 'EliteBook 840']);
    }

    // Quien no es admin no puede crear.
    public function test_no_admin_no_puede_crear(): void
    {
        $this->actingAsRole('consulta');

        $this->postJson('/api/catalogs/brands', ['name' => 'Xiaomi'])->assertForbidden();
    }

    // El admin crea una marca y no puede repetirla.
    public function test_admin_crea_marca_y_rechaza_duplicado(): void
    {
        $this->actingAsRole('admin');

        $this->postJson('/api/catalogs/brands', ['name' => 'Xiaomi'])->assertCreated();
        $this->postJson('/api/catalogs/brands', ['name' => 'Xiaomi'])->assertUnprocessable();
    }

    // El admin activa y desactiva una marca.
    public function test_admin_activa_y_desactiva(): void
    {
        $this->actingAsRole('admin');
        $brand = Brand::where('name', 'Dell')->firstOrFail();

        $this->patchJson("/api/catalogs/brands/{$brand->id}/toggle")->assertOk();
        $this->assertFalse($brand->fresh()->is_active);

        $this->patchJson("/api/catalogs/brands/{$brand->id}/toggle")->assertOk();
        $this->assertTrue($brand->fresh()->is_active);
    }
}
