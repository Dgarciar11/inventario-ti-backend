<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        // Coincide con la tabla real: sin password, con datos de LDAP.
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'ldap_username' => fake()->unique()->userName(),
            'is_active' => true,
            'rol' => 'tecnico',
        ];
    }

    // Estado para crear administradores de forma explícita.
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'admin',
        ]);
    }

    // Estado para usuarios inactivos, si lo necesitas más adelante.
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
