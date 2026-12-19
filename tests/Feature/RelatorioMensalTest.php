<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\RelatorioMensal;
use App\Models\User;
use App\Services\RelatorioMensalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RelatorioMensalTest extends TestCase
{
    use RefreshDatabase;

    private User $titular;

    private Conta $conta;

    /** @var array<string, Categoria> */
    private array $categorias = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-19 10:00');
        $this->titular = User::factory()->create(['admin' => true]);
        $this->conta = Conta::factory()->for($this->titular)->create();
    }

    private function lancar(string $tipo, string $valor, string $data, string $categoria = 'Outros', array $extra = []): Lancamento
    {
        $this->categorias[$categoria] ??= Categoria::factory()->for($this->titular)->create([
            'nome' => $categoria,
            'tipo' => $tipo,
            'regra' => ['Lazer' => 'lazer', 'Assinaturas' => 'assinaturas', 'Empréstimos e dívidas' => 'dividas'][$categoria] ?? null,
        ]);

        return Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'conta_id' => $this->conta->id, 'categoria_id' => $this->categorias[$categoria]->id,
            'tipo' => $tipo, 'valor' => $valor, 'data' => $data, ...$extra,
        ]);
    }

    private function gerar(string $mes = '2026-12'): array
    {
        return app(RelatorioMensalService::class)->gerar($this->titular, $mes);
    }

    private function titulos(array $resumo): array
    {
        return array_column($resumo['sugestoes'], 'titulo');
    }

    public function test_totais_percentuais_e_comparacoes(): void
    {
        $this->lancar('saida', '100.00', '2026-09-30', 'Mercado');
        $this->lancar('saida', '200.00', '2026-10-01', 'Mercado');
        $this->lancar('saida', '300.00', '2026-11-30', 'Mercado');
        $this->lancar('saida', '50.00', '2026-11-10', 'Saúde');
        $this->lancar('saida', '999.00', '2026-08-31', 'Mercado');
        $this->lancar('entrada', '1000.00', '2026-12-01', 'Salário');
        $this->lancar('saida', '150.10', '2026-12-01', 'Mercado');
        $this->lancar('saida', '150.10', '2026-12-31', 'Mercado');
        $this->lancar('saida', '100.10', '2026-12-05', 'Moradia');
        $this->lancar('saida', '70.00', '2026-12-05', 'Moradia')->delete();
        $this->lancar('saida', '500.00', '2026-12-05', 'Mercado', ['categoria_id' => null, 'transferencia_id' => (string) Str::uuid()]);

        $resumo = $this->gerar();

        $this->assertSame(['1000.00', '400.30', '599.70', 60.0, 3], [
            $resumo['total_entradas'], $resumo['total_saidas'], $resumo['saldo'], $resumo['taxa_economia'], $resumo['meses_na_media'],
        ]);
        [$mercado, $moradia, $saude] = $resumo['categorias'];
        $this->assertSame(['Mercado', '300.20', 75.0, '300.00', 0.1, '200.00', 50.1], [
            $mercado['nome'], $mercado['valor'], $mercado['percentual'], $mercado['mes_anterior'], $mercado['variacao_anterior'], $mercado['media'], $mercado['variacao_media'],
        ]);
        $this->assertSame(['Moradia', '100.10', '0.00', null], [$moradia['nome'], $moradia['valor'], $moradia['mes_anterior'], $moradia['variacao_anterior']]);
        $this->assertSame(['Saúde', '0.00', -100.0, '16.67'], [$saude['nome'], $saude['valor'], $saude['variacao_anterior'], $saude['media']]);
        $this->assertSame(['150.10', '150.10', '100.10'], array_column($resumo['maiores_gastos'], 'valor'));
        $this->assertSame(['Mercado subiu 50%'], $this->titulos($resumo));
    }

    public function test_movimentacoes_listam_cada_ganho_e_gasto_do_mes_em_ordem(): void
    {
        $this->lancar('saida', '20.00', '2026-12-10', 'Mercado', ['descricao' => 'Padaria']);
        $this->lancar('entrada', '1000.00', '2026-12-01', 'Salário', ['descricao' => 'Pagamento']);
        $this->lancar('saida', '5.50', '2026-12-31', 'Mercado', ['descricao' => 'Café', 'categoria_id' => null]);
        $this->lancar('saida', '7.00', '2026-11-30', 'Mercado', ['descricao' => 'Outro mês']);
        $this->lancar('saida', '8.00', '2026-12-05', 'Mercado', ['descricao' => 'Excluído'])->delete();
        $this->lancar('saida', '9.00', '2026-12-05', 'Mercado', ['descricao' => 'Transferido', 'categoria_id' => null, 'transferencia_id' => (string) Str::uuid()]);

        $this->assertSame([
            ['data' => '2026-12-01', 'categoria' => 'Salário', 'descricao' => 'Pagamento', 'valor' => '1000.00', 'tipo' => 'entrada'],
            ['data' => '2026-12-10', 'categoria' => 'Mercado', 'descricao' => 'Padaria', 'valor' => '20.00', 'tipo' => 'saida'],
            ['data' => '2026-12-31', 'categoria' => 'Sem categoria', 'descricao' => 'Café', 'valor' => '5.50', 'tipo' => 'saida'],
        ], $this->gerar()['movimentacoes']);

        $this->actingAs($this->titular)->get('/relatorios?mes=2026-12')
            ->assertSeeInOrder(['Total de entradas', 'R$ 1.000,00', 'Total de saídas', 'R$ 25,50', 'Movimentações', 'Pagamento', 'Entrada', 'Padaria', 'Saída'])
            ->assertDontSee('Transferido')
            ->assertDontSee('O que ajustar')
            ->assertDontSee('Comparação por categoria');
    }

    public function test_media_divide_so_pelos_meses_com_uso(): void
    {
        $this->lancar('saida', '100.00', '2026-11-20', 'Mercado');
        $this->lancar('saida', '110.00', '2026-12-02', 'Mercado');
        $this->lancar('entrada', '500.00', '2026-12-02', 'Salário');

        $resumo = $this->gerar();

        $this->assertSame(1, $resumo['meses_na_media']);
        $this->assertSame('100.00', $resumo['categorias'][0]['media']);
        $this->assertSame([], $resumo['sugestoes']);
        $this->assertSame(0, $this->gerar('2026-11')['meses_na_media']);
    }

    public function test_subcategoria_soma_na_principal_e_sem_categoria_aparece(): void
    {
        $this->lancar('saida', '10.00', '2026-12-01', 'Casa');
        $luz = Categoria::factory()->for($this->titular)->create(['nome' => 'Luz', 'parent_id' => $this->categorias['Casa']->id]);
        $this->lancar('saida', '20.00', '2026-12-01', 'Casa', ['categoria_id' => $luz->id]);
        $this->lancar('saida', '5.00', '2026-12-01', 'Casa', ['categoria_id' => null]);

        $this->assertSame(['Casa' => '30.00', 'Sem categoria' => '5.00'], array_column($this->gerar()['categorias'], 'valor', 'nome'));
    }

    public function test_evolucao_acumula_e_para_hoje_no_mes_em_andamento(): void
    {
        $this->lancar('entrada', '100.00', '2026-12-02', 'Salário');
        $this->lancar('saida', '130.50', '2026-12-04', 'Mercado');

        $evolucao = $this->gerar()['evolucao'];
        $this->assertCount(19, $evolucao);
        $this->assertSame(['0.00', '100.00', '100.00', '-30.50'], array_column(array_slice($evolucao, 0, 4), 'saldo'));

        $this->lancar('saida', '1.00', '2026-12-25', 'Mercado');
        $this->assertSame(['dia' => '2026-12-25', 'saldo' => '-31.50'], last($this->gerar()['evolucao']));

        $this->lancar('saida', '1.00', '2026-11-25', 'Mercado');
        $this->assertCount(30, $this->gerar('2026-11')['evolucao']);
        $this->assertSame([], $this->gerar('2026-10')['evolucao']);
    }

    public function test_sugestoes_so_aparecem_acima_do_limite(): void
    {
        $this->lancar('entrada', '1000.00', '2026-12-01', 'Salário');
        $this->lancar('saida', '200.00', '2026-12-02', 'Lazer');
        $this->lancar('saida', '100.00', '2026-12-02', 'Assinaturas');
        $this->lancar('saida', '300.00', '2026-12-02', 'Empréstimos e dívidas');
        $this->lancar('saida', '100.00', '2026-11-02', 'Moradia');
        $this->lancar('saida', '120.00', '2026-12-02', 'Moradia');
        foreach (range(1, 7) as $dia) {
            $this->lancar('saida', '10.00', "2026-12-0{$dia}", 'Café');
        }
        $this->assertSame([], $this->gerar()['sugestoes']);

        $this->lancar('saida', '0.01', '2026-12-03', 'Lazer');
        $this->lancar('saida', '0.01', '2026-12-03', 'Empréstimos e dívidas');
        $this->lancar('saida', '0.01', '2026-12-03', 'Moradia');
        $resumo = $this->gerar();
        $this->assertSame(['Dívidas pesando no orçamento', 'Lazer e assinaturas altos', 'Moradia subiu 20%', 'Gastos pequenos que somam'], $this->titulos($resumo));
        $this->assertStringContainsString('teto de R$ 300,00', $resumo['sugestoes'][1]['texto']);
        $this->assertStringContainsString('10 gastos de até R$ 30,00, num total de R$ 70,03. Se todo mês for assim, dá R$ 840,36 por ano', $resumo['sugestoes'][3]['texto']);
    }

    public function test_saldo_negativo_lista_as_categorias_que_mais_cresceram(): void
    {
        $this->lancar('saida', '100.00', '2026-11-02', 'Mercado');
        $this->lancar('saida', '500.00', '2026-11-02', 'Moradia');
        $this->lancar('saida', '400.00', '2026-12-02', 'Mercado');
        $this->lancar('saida', '450.00', '2026-12-02', 'Moradia');
        $this->lancar('saida', '50.00', '2026-12-02', 'Saúde');

        $resumo = $this->gerar();

        $this->assertNull($resumo['taxa_economia']);
        $this->assertSame('Você gastou R$ 900,00 a mais do que ganhou. O que mais cresceu em relação ao mês anterior: Mercado (+R$ 300,00) e Saúde (+R$ 50,00).', $resumo['sugestoes'][0]['texto']);
    }

    public function test_comando_fecha_o_mes_anterior_uma_unica_vez_por_titular(): void
    {
        $this->travelTo('2027-01-01 00:00');
        $this->lancar('entrada', '100.00', '2026-12-10', 'Salário');
        $this->lancar('saida', '250.00', '2026-12-31', 'Mercado');
        User::factory()->create(['titular_id' => $this->titular->id]);
        User::factory()->create();

        $this->artisan('relatorios:fechar')->expectsOutputToContain('2026-12: 1 relatório')->assertSuccessful();
        $this->travel(1)->hours();
        $this->artisan('relatorios:fechar')->expectsOutputToContain('2026-12: 0 relatório')->assertSuccessful();

        $relatorio = RelatorioMensal::sole();
        $this->assertSame([$this->titular->id, '2026-12', '100.00', '250.00', '-150.00'], [
            $relatorio->user_id, $relatorio->mes_referencia, $relatorio->total_entradas, $relatorio->total_saidas, $relatorio->saldo,
        ]);
        $this->assertStringStartsWith('Saldo negativo: ', $relatorio->sugestoes_texto);
        $this->assertSame('2027-01-01 00:00', $relatorio->gerado_em->format('Y-m-d H:i'));
        $this->artisan('schedule:list')->expectsOutputToContain('relatorios:fechar');
    }

    public function test_mes_fechado_mostra_o_retrato_e_avisa_quando_algo_muda(): void
    {
        $gasto = $this->lancar('saida', '77.00', '2026-11-05', 'Mercado');
        $this->actingAs($this->titular)->get('/relatorios?mes=2026-11')->assertOk()->assertSee('Fechar mês');

        $this->post('/relatorios/2026-11/fechar')->assertRedirect('/relatorios?mes=2026-11');
        $this->get('/relatorios?mes=2026-11')->assertSee('Fechado em 19/12/2026')->assertViewHas('desatualizado', false)->assertDontSee('Fechar mês');

        // Mudar outro mês mexe nas médias, mas não no que este relatório mostra.
        $this->lancar('saida', '500.00', '2026-10-05', 'Mercado');
        $this->get('/relatorios?mes=2026-11')->assertViewHas('desatualizado', false);

        $gasto->delete();
        $this->lancar('saida', '88.00', '2026-11-05', 'Mercado');
        $this->get('/relatorios?mes=2026-11')->assertSee('R$ 77,00')->assertDontSee('R$ 88,00')->assertSee('Atualizar relatório');

        $this->post('/relatorios/2026-11/fechar');
        $this->get('/relatorios?mes=2026-11')->assertSee('R$ 88,00')->assertViewHas('desatualizado', false);
        $this->assertSame(1, RelatorioMensal::count());
    }

    public function test_mes_em_andamento_nao_fecha_e_mes_invalido_vira_o_atual(): void
    {
        $this->actingAs($this->titular);

        $this->post('/relatorios/2026-12/fechar')->assertNotFound();
        $this->post('/relatorios/2026-13/fechar')->assertNotFound();
        $this->get('/relatorios?mes=abc')->assertOk()->assertSee('Relatório de dezembro de 2026')->assertSee('Nenhum ganho ou gasto');
        $this->assertSame(0, RelatorioMensal::count());
    }

    public function test_acesso_ve_o_relatorio_do_titular_e_outras_financas_nao(): void
    {
        $this->lancar('saida', '77.00', '2026-12-05', 'Mercado');

        $this->actingAs(User::factory()->create(['titular_id' => $this->titular->id]))->get('/relatorios')->assertOk()->assertSee('R$ 77,00');
        $this->actingAs(User::factory()->create())->get('/relatorios')->assertOk()->assertDontSee('R$ 77,00');
        $this->post('/logout');
        $this->get('/relatorios')->assertRedirect('/login');
    }
}
