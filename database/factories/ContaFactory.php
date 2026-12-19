<?php

namespace Database\Factories;

use App\Enums\TipoConta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => 'Conta '.fake()->unique()->numberBetween(1, 99999),
            'tipo' => TipoConta::Corrente,
            'saldo_inicial' => fake()->randomFloat(2, 0, 5000),
            'ativo' => true,
        ];
    }

    public function cartao(): static
    {
        return $this->state([
            'tipo' => TipoConta::Cartao,
            'saldo_inicial' => 0,
            'dia_fechamento' => 3,
            'dia_vencimento' => 10,
        ]);
    }
}
