<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentModel;
use Illuminate\Database\Seeder;

class EquipmentSampleSeeder extends Seeder
{
    public function run(): void
    {
        // Por cliente: [activo, modelo del catálogo, serie, estado, activo del equipo principal (opcional)].
        // Los principales van antes que sus accesorios.
        $data = [
            1 => [
                ['AM-0001', 'Latitude 5440', 'SN-AM-0001', 'assigned'],
                ['AM-0002', 'ThinkCentre M70q', 'SN-AM-0002', 'available'],
                ['AM-0003', '24MK430H', 'SN-AM-0003', 'available', 'AM-0001'],
                ['AM-0004', 'B100', 'SN-AM-0004', 'available', 'AM-0001'],
            ],
            2 => [
                ['CA-0001', 'EliteBook 840', 'SN-CA-0001', 'assigned'],
                ['CA-0002', 'L3250', 'SN-CA-0002', 'maintenance'],
                ['CA-0003', 'K120', 'SN-CA-0003', 'available', 'CA-0001'],
            ],
            3 => [
                ['IV-0001', 'OptiPlex 3000', 'SN-IV-0001', 'available'],
                ['IV-0002', 'ThinkPad E14', 'SN-IV-0002', 'assigned'],
                ['IV-0003', 'P2222H', 'SN-IV-0003', 'available', 'IV-0001'],
            ],
        ];

        foreach ($data as $clientId => $rows) {
            foreach ($rows as $row) {
                [$asset, $modelName, $serial, $status] = $row;

                // Busca el id del equipo principal dentro del mismo cliente.
                $parentId = isset($row[4])
                    ? Equipment::forClient($clientId)->where('asset_number', $row[4])->value('id')
                    : null;

                // updateOrCreate permite repetir el seeder sin duplicar.
                Equipment::updateOrCreate(
                    ['client_id' => $clientId, 'asset_number' => $asset],
                    [
                        'equipment_model_id' => EquipmentModel::where('name', $modelName)->firstOrFail()->id,
                        'serial_number' => $serial,
                        'status' => $status,
                        'parent_equipment_id' => $parentId,
                    ]
                );
            }
        }
    }
}
