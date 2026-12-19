<?php

namespace Database\Seeders;

use App\Enums\FormaPagamento;
use App\Enums\TipoConta;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lançamentos e comprovantes fictícios, em um usuário separado do real.
 * Uso: php artisan db:seed --class=DemonstracaoSeeder
 */
class DemonstracaoSeeder extends Seeder
{
    private const EMAIL = 'demo@example.com';

    /** [categoria, descrição, dia, valor, tipo da conta] */
    private const MENSAIS = [
        ['Salário', 'Salário', 1, 4500.00, TipoConta::Corrente],
        ['Moradia', 'Aluguel', 1, 1200.00, TipoConta::Corrente],
        ['Alimentação', 'Supermercado', 2, 480.35, TipoConta::Cartao],
        ['Transporte', 'Combustível', 3, 180.00, TipoConta::Cartao],
        ['Assinaturas', 'Streaming', 4, 55.90, TipoConta::Cartao],
        ['Alimentação', 'Padaria', 5, 18.50, TipoConta::Carteira],
        ['Lazer', 'Cinema', 6, 64.00, TipoConta::Cartao],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Dados de demonstração só podem ser criados em ambiente local.');
        }

        if (User::where('email', self::EMAIL)->exists()) {
            return;
        }

        $user = User::factory()->create(['name' => 'Demonstração', 'email' => self::EMAIL]);
        $this->call([ContaSeeder::class, CategoriaSeeder::class]);

        $contas = $user->contas()->get()->keyBy(fn ($conta) => $conta->tipo->value);
        $categorias = $user->categorias()->get()->keyBy('nome');

        foreach (range(3, 0) as $mesesAtras) {
            $mes = now()->startOfMonth()->subMonths($mesesAtras);

            foreach (self::MENSAIS as [$categoria, $descricao, $dia, $valor, $conta]) {
                $lancamento = $user->lancamentos()->create([
                    'conta_id' => $contas[$conta->value]->id,
                    'categoria_id' => $categorias[$categoria]->id,
                    'tipo' => $categorias[$categoria]->tipo,
                    'forma_pagamento' => $categorias[$categoria]->tipo === TipoLancamento::Entrada ? null : match ($conta) {
                        TipoConta::Carteira => FormaPagamento::Dinheiro,
                        TipoConta::Corrente => FormaPagamento::Pix,
                        TipoConta::Cartao => FormaPagamento::Credito,
                    },
                    'valor' => $valor,
                    'data' => $mes->copy()->day($dia),
                    'descricao' => $descricao,
                ]);

                if ($lancamento->tipo === TipoLancamento::Saida && $descricao === 'Supermercado') {
                    $this->anexarComprovante($lancamento);
                }
            }
        }
    }

    private function anexarComprovante(Lancamento $lancamento): void
    {
        // PNG de 1x1 pixel.
        $conteudo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $caminho = 'comprovantes/'.$lancamento->data->format('Y/m').'/'.Str::uuid().'.png';

        Storage::disk('local')->put($caminho, $conteudo);

        $lancamento->comprovantes()->create([
            'caminho' => $caminho,
            'nome_original' => 'nota-supermercado.png',
            'mime' => 'image/png',
            'tamanho' => strlen($conteudo),
        ]);
    }
}
