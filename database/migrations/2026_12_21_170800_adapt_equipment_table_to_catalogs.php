<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Quitar los índices que dependen de las columnas que van a cambiar.
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropIndex(['client_id', 'type']);
            $table->dropUnique(['code']);
        });

        // 2. Quitar los textos libres: ahora salen del catálogo.
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn(['type', 'brand', 'model']);
        });

        // 3. "code" pasa a ser el número de activo.
        Schema::table('equipment', function (Blueprint $table) {
            $table->renameColumn('code', 'asset_number');
        });

        // 4. El nombre ya no es obligatorio (no está en los datos del equipo).
        Schema::table('equipment', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
        });

        // 5. Columnas nuevas: el modelo del catálogo y el equipo principal.
        Schema::table('equipment', function (Blueprint $table) {
            // El modelo ya implica la marca y el tipo.
            $table->foreignId('equipment_model_id')->constrained('equipment_models');

            // Si es un accesorio, apunta al equipo al que está conectado.
            $table->foreignId('parent_equipment_id')->nullable()->constrained('equipment');
        });

        // 6. El número de activo es único por cliente, no global.
        Schema::table('equipment', function (Blueprint $table) {
            $table->unique(['client_id', 'asset_number']);
            $table->index(['client_id', 'equipment_model_id']);
        });
    }

    // Solo para entornos de desarrollo: restaura la estructura anterior.
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropUnique(['client_id', 'asset_number']);
            $table->dropIndex(['client_id', 'equipment_model_id']);
            $table->dropForeign(['equipment_model_id']);
            $table->dropForeign(['parent_equipment_id']);
            $table->dropColumn(['equipment_model_id', 'parent_equipment_id']);
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->renameColumn('asset_number', 'code');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->string('type')->default('');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->unique('code');
            $table->index(['client_id', 'type']);
        });
    }
};
