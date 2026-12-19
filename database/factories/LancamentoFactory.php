<?php

namespace Database\Factories;

use App\Enums\OrigemLancamento;
use App\Enums\TipoLancamento;
use App\Models\Categoria;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LancamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tipo' => TipoLancamento::Saida,
            // Conta e categoria sempre do mesmo dono do lançamento.
            'conta_id' => fn (array $dados) => Conta::factory()->state(['user_id' => $dados['user_id']]),
            'categoria_id' => fn (array $dados) => Categoria::factory()->state([
                'user_id' => $dados['user_id'],
                'tipo' => $dados['tipo'],
            ]),
            'valor' => fake()->randomFloat(2, 5, 500),
            'data' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'descricao' => fake()->words(3, true),
            'origem' => OrigemLancamento::Manual,
        ];
    }

    public function entrada(): static
    {
        return $this->state(['tipo' => TipoLancamento::Entrada]);
    }
}
