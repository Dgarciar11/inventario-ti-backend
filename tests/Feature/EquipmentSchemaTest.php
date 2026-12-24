<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentModel;
use Database\Seeders\EquipmentCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EquipmentCatalogSeeder::class);
    }

    // Crea un equipo mínimo con el modelo indicado.
    private function makeEquipment(int $clientId, string $asset, string $modelName, array $extra = []): Equipment
    {
        $model = EquipmentModel::where('name', $modelName)->firstOrFail();

        return Equipment::create([
            'client_id' => $clientId,
            'equipment_model_id' => $model->id,
            'asset_number' => $asset,
        ] + $extra);
    }

    // El mismo número de activo se permite en clientes distintos.
    public function test_activo_repetido_en_otro_cliente_es_valido(): void
    {
        $this->makeEquipment(1, 'TI-0001', 'Latitude 5440');
        $this->makeEquipment(2, 'TI-0001', 'Latitude 5440');

        $this->assertSame(1, Equipment::forClient(1)->count());
        $this->assertSame(1, Equipment::forClient(2)->count());
    }

    // Dentro del mismo cliente el número de activo no se repite.
    public function test_activo_repetido_en_el_mismo_cliente_falla(): void
    {
        $this->makeEquipment(1, 'TI-0001', 'Latitude 5440');

        $this->expectException(QueryException::class);

        $this->makeEquipment(1, 'TI-0001', 'EliteBook 840');
    }

    // Un accesorio se enlaza a su equipo principal y se puede leer en ambos sentidos.
    public function test_accesorio_se_relaciona_con_su_equipo(): void
    {
        $laptop = $this->makeEquipment(1, 'TI-0001', 'Latitude 5440');
        $mouse = $this->makeEquipment(1, 'TI-0002', 'B100', ['parent_equipment_id' => $laptop->id]);

        $this->assertSame($laptop->id, $mouse->parent->id);
        $this->assertSame(1, $laptop->accessories()->count());
        $this->assertSame('Latitude 5440', $laptop->equipmentModel->name);
        $this->assertSame('Dell', $laptop->equipmentModel->brand->name);
    }
}
