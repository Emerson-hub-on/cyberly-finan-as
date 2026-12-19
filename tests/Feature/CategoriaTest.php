<?php

namespace Tests\Feature;

use App\Enums\RegraSugestao;
use App\Models\Categoria;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\RelatorioMensalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    private User $titular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titular = User::factory()->create(['admin' => true]);
        $this->actingAs($this->titular);
    }

    private function categoria(array $dados = []): Categoria
    {
        return Categoria::factory()->for($this->titular)->create($dados);
    }

    private function dados(array $extra = []): array
    {
        return ['nome' => 'Moradia', 'tipo' => 'saida', 'cor' => 'blue', 'icone' => 'home', ...$extra];
    }

    private function lancar(Categoria $categoria, array $extra = []): Lancamento
    {
        return Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'categoria_id' => $categoria->id, 'tipo' => $categoria->tipo, 'data' => today(), ...$extra,
        ]);
    }

    public function test_cria_categoria_e_subcategoria(): void
    {
        $this->post('/categorias', $this->dados(['regra' => 'lazer']))->assertSessionHasNoErrors()->assertRedirect('/categorias');
        $pai = $this->titular->categorias()->sole();
        $this->assertSame(RegraSugestao::Lazer, $pai->regra);

        $this->get("/categorias/create?parent_id={$pai->id}")->assertOk()->assertViewHas('pai', fn ($p) => $p->is($pai));
        $this->post('/categorias', $this->dados(['nome' => 'Luz', 'parent_id' => $pai->id, 'regra' => 'dividas']))->assertSessionHasNoErrors();
        $luz = $pai->subcategorias()->sole();
        $this->assertSame('Moradia › Luz', $luz->nomeCompleto());
        $this->assertNull($luz->regra);

        $this->get('/categorias')->assertOk()->assertSeeInOrder(['Saídas', 'Moradia', 'Luz', 'Entradas']);
        $this->get('/lancamentos/create')->assertOk()->assertViewHas('categorias', fn ($c) => $c->map->nomeCompleto()->all() === ['Moradia', 'Moradia › Luz']);
    }

    public function test_recusa_dados_invalidos(): void
    {
        $pai = $this->categoria(['nome' => 'Moradia']);
        $filha = $this->categoria(['nome' => 'Luz', 'parent_id' => $pai->id]);
        $entrada = $this->categoria(['nome' => 'Salário', 'tipo' => 'entrada']);
        $alheia = Categoria::factory()->create();

        foreach ([
            [[], 'nome'],
            [['nome' => 'luz', 'parent_id' => $pai->id], 'nome'],
            [['nome' => ['x']], 'nome'],
            [['nome' => 'A', 'tipo' => 'x'], 'tipo'],
            [['nome' => 'A', 'cor' => 'bg-red-500'], 'cor'],
            [['nome' => 'A', 'icone' => 'inexistente'], 'icone'],
            [['nome' => 'A', 'regra' => 'x'], 'regra'],
            [['nome' => 'A', 'parent_id' => $filha->id], 'parent_id'],
            [['nome' => 'A', 'parent_id' => $entrada->id], 'parent_id'],
            [['nome' => 'A', 'parent_id' => $alheia->id], 'parent_id'],
        ] as [$troca, $campo]) {
            $this->post('/categorias', $this->dados($troca))->assertSessionHasErrors($campo);
        }
        $this->assertSame(3, $this->titular->categorias()->count());

        $this->post('/categorias', $this->dados(['nome' => 'Luz']))->assertSessionHasNoErrors();
        $this->post('/categorias', $this->dados(['tipo' => 'entrada']))->assertSessionHasNoErrors();
    }

    public function test_edicao_protege_hierarquia_e_tipo_em_uso(): void
    {
        $pai = $this->categoria(['nome' => 'Moradia']);
        $outra = $this->categoria(['nome' => 'Casa']);
        $filha = $this->categoria(['nome' => 'Luz', 'parent_id' => $pai->id]);

        $this->get("/categorias/{$pai->id}/edit")->assertOk();
        $this->put("/categorias/{$pai->id}", $this->dados(['nome' => 'Lar']))->assertSessionHasNoErrors();
        $this->assertSame('Lar', $pai->fresh()->nome);
        $this->put("/categorias/{$pai->id}", $this->dados(['parent_id' => $outra->id]))->assertSessionHasErrors('parent_id');
        $this->put("/categorias/{$outra->id}", $this->dados(['nome' => 'Casa', 'parent_id' => $outra->id]))->assertSessionHasErrors('parent_id');
        $this->put("/categorias/{$pai->id}", $this->dados(['tipo' => 'entrada']))->assertSessionHasErrors('tipo');

        $this->put("/categorias/{$filha->id}", $this->dados(['nome' => 'Luz', 'parent_id' => $outra->id]))->assertSessionHasNoErrors();
        $this->put("/categorias/{$pai->id}", $this->dados(['tipo' => 'entrada']))->assertSessionHasNoErrors();

        $this->lancar($filha);
        $this->put("/categorias/{$filha->id}", $this->dados(['nome' => 'Luz', 'tipo' => 'entrada']))->assertSessionHasErrors('tipo');
    }

    public function test_exclusao_so_quando_nao_esta_em_uso(): void
    {
        $pai = $this->categoria();
        $filha = $this->categoria(['parent_id' => $pai->id]);
        $lancamento = $this->lancar($filha);

        $this->delete("/categorias/{$pai->id}")->assertSessionHas('erro');
        $this->delete("/categorias/{$filha->id}")->assertSessionHas('erro');

        $lancamento->delete();
        $this->delete("/categorias/{$filha->id}")->assertSessionHas('sucesso');
        $this->delete("/categorias/{$pai->id}")->assertSessionHas('sucesso');
        $this->assertSame(0, $this->titular->categorias()->count());
        $this->assertSoftDeleted($lancamento);
    }

    public function test_filtro_pela_principal_inclui_as_subcategorias(): void
    {
        $pai = $this->categoria();
        $filha = $this->categoria(['parent_id' => $pai->id]);
        $this->lancar($pai, ['valor' => '10']);
        $this->lancar($filha, ['valor' => '5']);
        $this->lancar($this->categoria(), ['valor' => '99']);

        $this->get("/lancamentos?categoria_id={$pai->id}")->assertViewHas('totais', fn ($t) => $t['saidas'] === '15.00');
        $this->get("/lancamentos?categoria_id={$filha->id}")->assertViewHas('totais', fn ($t) => $t['saidas'] === '5.00');
    }

    public function test_renomear_nao_desliga_o_alerta_do_relatorio(): void
    {
        $lazer = $this->categoria(['nome' => 'Lazer', 'regra' => 'lazer']);
        $this->lancar($this->categoria(['tipo' => 'entrada']), ['valor' => '1000']);
        $this->lancar($lazer, ['valor' => '400']);

        $this->put("/categorias/{$lazer->id}", $this->dados(['nome' => 'Diversão', 'regra' => 'lazer']))->assertSessionHasNoErrors();

        $sugestoes = app(RelatorioMensalService::class)->gerar($this->titular, now()->format('Y-m'))['sugestoes'];
        $this->assertContains('Lazer e assinaturas altos', array_column($sugestoes, 'titulo'));
    }

    public function test_acesso_gerencia_as_mesmas_categorias_e_outras_financas_nao(): void
    {
        $categoria = $this->categoria(['nome' => 'Moradia']);

        $this->actingAs(User::factory()->create(['titular_id' => $this->titular->id]));
        $this->post('/categorias', $this->dados(['nome' => 'Pets']))->assertSessionHasNoErrors();
        $this->assertSame(2, $this->titular->categorias()->count());

        $this->actingAs(User::factory()->create());
        $this->get('/categorias')->assertOk()->assertDontSee('Moradia');
        $this->get("/categorias/{$categoria->id}/edit")->assertForbidden();
        $this->put("/categorias/{$categoria->id}", $this->dados())->assertForbidden();
        $this->delete("/categorias/{$categoria->id}")->assertForbidden();
    }
}
