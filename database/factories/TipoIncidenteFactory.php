<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TipoIncidenteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => $this->faker->unique()->slug(1),
            'sigla' => strtoupper($this->faker->lexify('???')),
            'nombre' => $this->faker->words(3, true),
            'descripcion' => $this->faker->sentence(),
            'activo' => true,
        ];
    }
}
