<?php

namespace Database\Factories;

use App\Enums\TipoLancamento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => 'Categoria '.fake()->unique()->numberBetween(1, 99999),
            'tipo' => TipoLancamento::Saida,
            'cor' => 'slate',
            'icone' => 'tag',
        ];
    }

    public function entrada(): static
    {
        return $this->state(['tipo' => TipoLancamento::Entrada]);
    }
}
