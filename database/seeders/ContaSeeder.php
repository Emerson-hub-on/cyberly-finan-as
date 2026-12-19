<?php

namespace Database\Seeders;

use App\Enums\TipoConta;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContaSeeder extends Seeder
{
    /** Só preenche titulares sem nenhuma conta, para não desfazer edições. */
    public function run(): void
    {
        User::whereNull('titular_id')->whereDoesntHave('contas')->each(function (User $user) {
            $user->contas()->createMany([
                ['nome' => 'Carteira', 'tipo' => TipoConta::Carteira],
                ['nome' => 'Conta corrente', 'tipo' => TipoConta::Corrente],
                ['nome' => 'Cartão de crédito', 'tipo' => TipoConta::Cartao, 'dia_fechamento' => 3, 'dia_vencimento' => 10],
            ]);
        });
    }
}
