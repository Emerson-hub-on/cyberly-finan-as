<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelasNoCelularTest extends TestCase
{
    use RefreshDatabase;

    private User $titular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titular = User::factory()->create(['admin' => true]);
        $this->actingAs($this->titular);
    }

    public function test_tabelas_oferecem_as_acoes_no_menu_de_tres_pontinhos(): void
    {
        $conta = Conta::factory()->for($this->titular)->create(['nome' => 'Banco']);
        $categoria = Categoria::factory()->for($this->titular)->create(['nome' => 'Mercado', 'tipo' => 'saida']);
        $lancamento = Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'conta_id' => $conta->id, 'categoria_id' => $categoria->id, 'tipo' => 'saida', 'data' => today(), 'descricao' => 'Troca de "óleo"',
        ]);
        $acesso = User::factory()->create(['name' => 'Fulano', 'titular_id' => $this->titular->id]);

        $this->get('/lancamentos')->assertOk()
            ->assertSee('Ações de Troca de "óleo"')
            ->assertSee(route('lancamentos.edit', $lancamento))
            ->assertSee(route('lancamentos.duplicar', $lancamento))
            ->assertSee('value="DELETE"', false);
        $this->get('/contas')->assertSee('Ações de Banco')->assertSee(route('contas.edit', $conta));
        $this->get('/categorias')->assertSee('Ações de Mercado')->assertSee('Nova subcategoria');
        $this->get('/admin/acessos')->assertSee('Ações de Fulano')->assertSee(route('admin.acessos.edit', $acesso))->assertDontSee('Ações de '.$this->titular->name);
    }

    public function test_barra_de_atalhos_some_nos_formularios(): void
    {
        $this->get('/lancamentos')->assertSee('aria-label="Atalhos"', false)->assertDontSee('Limpar filtros');
        $this->get('/lancamentos?tipo=saida')->assertSee('Limpar filtros');
        $this->get('/lancamentos/create')->assertOk()->assertDontSee('aria-label="Atalhos"', false);
    }
}
