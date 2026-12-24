<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use Database\Seeders\EquipmentCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentCatalogTest extends TestCase
{
    use RefreshDatabase;

    // El seeder carga los tres catálogos y se puede repetir sin duplicar.
    public function test_seeder_carga_los_catalogos_sin_duplicar(): void
    {
        $this->seed(EquipmentCatalogSeeder::class);
        $this->seed(EquipmentCatalogSeeder::class);

        $this->assertSame(6, EquipmentType::count());
        $this->assertSame(21, EquipmentModel::count());
        $this->assertTrue(Brand::where('name', 'Dell')->exists());
    }

    // Un modelo no puede repetirse dentro de la misma marca y tipo.
    public function test_no_permite_modelos_duplicados(): void
    {
        $this->seed(EquipmentCatalogSeeder::class);

        $model = EquipmentModel::firstOrFail();

        $this->expectException(QueryException::class);

        EquipmentModel::create([
            'brand_id' => $model->brand_id,
            'equipment_type_id' => $model->equipment_type_id,
            'name' => $model->name,
        ]);
    }

    // Cada modelo conoce su marca y su tipo.
    public function test_el_modelo_resuelve_marca_y_tipo(): void
    {
        $this->seed(EquipmentCatalogSeeder::class);

        $model = EquipmentModel::where('name', 'Latitude 5440')->firstOrFail();

        $this->assertSame('Dell', $model->brand->name);
        $this->assertSame('Laptop', $model->equipmentType->name);
    }
}
