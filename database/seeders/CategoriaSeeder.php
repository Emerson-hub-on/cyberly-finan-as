<?php

namespace Database\Seeders;

use App\Enums\RegraSugestao;
use App\Enums\TipoLancamento;
use App\Models\User;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /** [nome, tipo, cor da paleta Tailwind, ícone, papel nas sugestões] */
    private const PADRAO = [
        ['Salário', TipoLancamento::Entrada, 'emerald', 'banknotes'],
        ['Renda extra', TipoLancamento::Entrada, 'teal', 'plus-circle'],
        ['Moradia', TipoLancamento::Saida, 'blue', 'home'],
        ['Alimentação', TipoLancamento::Saida, 'orange', 'shopping-cart'],
        ['Transporte', TipoLancamento::Saida, 'amber', 'truck'],
        ['Saúde', TipoLancamento::Saida, 'red', 'heart'],
        ['Lazer', TipoLancamento::Saida, 'pink', 'ticket', RegraSugestao::Lazer],
        ['Empréstimos e dívidas', TipoLancamento::Saida, 'rose', 'credit-card', RegraSugestao::Dividas],
        ['Assinaturas', TipoLancamento::Saida, 'violet', 'arrow-path', RegraSugestao::Assinaturas],
        ['Educação', TipoLancamento::Saida, 'indigo', 'academic-cap'],
        ['Outros', TipoLancamento::Saida, 'slate', 'tag'],
    ];

    /** Só preenche titulares sem nenhuma categoria, para não desfazer edições. */
    public function run(): void
    {
        User::whereNull('titular_id')->whereDoesntHave('categorias')->each(function (User $user) {
            foreach (self::PADRAO as $padrao) {
                [$nome, $tipo, $cor, $icone, $regra] = [...$padrao, null];
                $user->categorias()->create(compact('nome', 'tipo', 'cor', 'icone', 'regra'));
            }
        });
    }
}
