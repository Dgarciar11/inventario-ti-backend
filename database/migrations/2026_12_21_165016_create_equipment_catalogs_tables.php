<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipos de equipo: Laptop, Monitor...
        Schema::create('equipment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // main = equipo principal; accessory = se conecta a un equipo principal.
            $table->string('category', 20)->default('main');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Marcas: Dell, HP, Lenovo...
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Modelos: cada uno pertenece a una marca y a un tipo.
        Schema::create('equipment_models', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete impide borrar una marca o tipo que tenga modelos.
            $table->foreignId('brand_id')->constrained();
            $table->foreignId('equipment_type_id')->constrained();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // No se repite el mismo modelo dentro de una marca y un tipo.
            $table->unique(['brand_id', 'equipment_type_id', 'name']);
        });
    }

    public function down(): void
    {
        // Se borra en orden inverso por las llaves foráneas.
        Schema::dropIfExists('equipment_models');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('equipment_types');
    }
};
