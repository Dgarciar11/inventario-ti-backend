<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tablas con client_id y si su FK original borraba en cascada.
    private array $tables = [
        'locations' => true,
        'areas' => true,
        'equipment' => true,
        'equipment_assignments' => false,
    ];

    public function up(): void
    {
        // Quitamos las FK; client_id queda como número sin relación física.
        foreach (array_keys($this->tables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['client_id']);
            });
        }

        // Los clientes viven en el catálogo externo, no en esta BD.
        Schema::dropIfExists('clients');
    }

    public function down(): void
    {
        // Recreamos la tabla clients tal como estaba.
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id')->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Restauramos las FK originales de cada tabla.
        foreach ($this->tables as $tableName => $cascade) {
            Schema::table($tableName, function (Blueprint $table) use ($cascade) {
                $foreign = $table->foreign('client_id')->references('id')->on('clients');

                if ($cascade) {
                    $foreign->cascadeOnDelete();
                }
            });
        }
    }
};
