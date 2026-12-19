<?php

namespace Database\Factories;

use App\Models\Lancamento;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ComprovanteFactory extends Factory
{
    /** Cria somente o registro; o arquivo em disco fica a cargo de quem usa a factory. */
    public function definition(): array
    {
        return [
            'lancamento_id' => Lancamento::factory(),
            'caminho' => 'comprovantes/'.now()->format('Y/m').'/'.Str::uuid().'.png',
            'nome_original' => 'comprovante.png',
            'mime' => 'image/png',
            'tamanho' => fake()->numberBetween(10_000, 500_000),
        ];
    }
}
