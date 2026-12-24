<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use Illuminate\Database\Seeder;

class EquipmentCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Tipos y su categoría.
        $types = [
            'Laptop' => EquipmentType::CATEGORY_MAIN,
            'Desktop' => EquipmentType::CATEGORY_MAIN,
            'Impresora' => EquipmentType::CATEGORY_MAIN,
            'Monitor' => EquipmentType::CATEGORY_ACCESSORY,
            'Mouse' => EquipmentType::CATEGORY_ACCESSORY,
            'Teclado' => EquipmentType::CATEGORY_ACCESSORY,
        ];

        foreach ($types as $name => $category) {
            EquipmentType::updateOrCreate(['name' => $name], ['category' => $category]);
        }

        // Modelos: [marca, tipo, modelo].
        $models = [
            ['Dell', 'Laptop', 'Latitude 5440'],
            ['Dell', 'Laptop', 'Latitude 3440'],
            ['HP', 'Laptop', 'EliteBook 840'],
            ['Lenovo', 'Laptop', 'ThinkPad E14'],
            ['Asus', 'Laptop', 'ExpertBook B1'],
            ['Acer', 'Laptop', 'Aspire 5'],
            ['Lenovo', 'Desktop', 'ThinkCentre M70q'],
            ['Lenovo', 'Desktop', 'ThinkCentre M70s'],
            ['HP', 'Desktop', 'ProDesk 400'],
            ['Dell', 'Desktop', 'OptiPlex 3000'],
            ['Epson', 'Impresora', 'L3250'],
            ['HP', 'Impresora', 'LaserJet M111'],
            ['Brother', 'Impresora', 'HL-L2350DW'],
            ['LG', 'Monitor', '24MK430H'],
            ['LG', 'Monitor', '27MK400H'],
            ['Dell', 'Monitor', 'P2222H'],
            ['Samsung', 'Monitor', 'S24C310'],
            ['Logitech', 'Mouse', 'B100'],
            ['HP', 'Mouse', 'X1000'],
            ['Logitech', 'Teclado', 'K120'],
            ['Genius', 'Teclado', 'KB-110'],
        ];

        foreach ($models as [$brandName, $typeName, $modelName]) {
            // firstOrCreate evita duplicados si el seeder se ejecuta de nuevo.
            $brand = Brand::firstOrCreate(['name' => $brandName]);
            $type = EquipmentType::where('name', $typeName)->firstOrFail();

            EquipmentModel::firstOrCreate([
                'brand_id' => $brand->id,
                'equipment_type_id' => $type->id,
                'name' => $modelName,
            ]);
        }
    }
}
