<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\FatiasDeGasto;
use App\Support\GraficoSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ExportacaoRelatorioTest extends TestCase
{
    use RefreshDatabase;

    private User $titular;

    private Conta $conta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-19 10:00');
        $this->titular = User::factory()->create(['admin' => true]);
        $this->conta = Conta::factory()->for($this->titular)->create();
        $this->actingAs($this->titular);
    }

    private function lancar(string $tipo, string $valor, string $data, string $categoria, string $descricao = 'Teste'): Lancamento
    {
        return Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'conta_id' => $this->conta->id, 'tipo' => $tipo, 'valor' => $valor, 'data' => $data, 'descricao' => $descricao,
            'categoria_id' => Categoria::firstWhere('nome', $categoria)?->id ?? Categoria::factory()->for($this->titular)->create(['nome' => $categoria, 'tipo' => $tipo])->id,
        ]);
    }

    private function planilha(string $mes): Spreadsheet
    {
        $resposta = $this->get("/relatorios/{$mes}/excel")->assertOk()->assertDownload("relatorio-{$mes}.xlsx");

        return IOFactory::load($resposta->baseResponse->getFile()->getPathname());
    }

    public function test_excel_traz_numeros_e_datas_de_verdade(): void
    {
        $this->lancar('saida', '100.00', '2026-11-03', 'Mercado');
        $this->lancar('entrada', '1000.00', '2026-12-01', 'Salário');
        $this->lancar('saida', '1234.56', '2026-12-05', 'Mercado', '=1+1');

        $planilha = $this->planilha('2026-12');

        $this->assertSame(['Movimentações', 'Resumo', 'O que ajustar', 'Categorias', 'Maiores gastos', 'Saldo diário'], $planilha->getSheetNames());
        $resumo = $planilha->getSheetByName('Resumo');
        $this->assertSame(['Dezembro de 2026', 'Mês em andamento'], [$resumo->getCell('B2')->getValue(), $resumo->getCell('B3')->getValue()]);
        $this->assertSame(1234.56, $resumo->getCell('B5')->getValue());
        $this->assertSame('-R$ 234.56', $resumo->getCell('B6')->getFormattedValue());
        $this->assertSame('-23.5%', $resumo->getCell('B7')->getFormattedValue());

        // Totais no topo, uma linha em branco, o cabeçalho e só as movimentações do mês.
        $movimentacoes = $planilha->getSheetByName('Movimentações')->rangeToArray('A1:E7', null, true, false);
        $this->assertSame([
            ['Total de entradas', null, null, 1000.0, null],
            ['Total de saídas', null, null, 1234.56, null],
            [null, null, null, null, null],
            ['Data', 'Tipo', 'Descrição', 'Valor', 'Status'],
        ], array_slice($movimentacoes, 0, 4));
        $this->assertSame(['Salário', 'Teste', 1000.0, 'Entrada'], array_slice($movimentacoes[4], 1));
        $this->assertSame(['Mercado', '=1+1', 1234.56, 'Saída'], array_slice($movimentacoes[5], 1));
        $this->assertSame('05/12/2026', $planilha->getSheetByName('Movimentações')->getCell('A6')->getFormattedValue());
        $this->assertNull($movimentacoes[6][1]);

        $gastos = $planilha->getSheetByName('Maiores gastos');
        $this->assertSame('05/12/2026', $gastos->getCell('A2')->getFormattedValue());
        $this->assertSame(['=1+1', 's'], [$gastos->getCell('B2')->getValue(), $gastos->getCell('B2')->getDataType()]);

        $categorias = $planilha->getSheetByName('Categorias');
        $this->assertSame(['Mercado', 1234.56, '100.0%', 100.0, '1134.6%'], [
            $categorias->getCell('A2')->getValue(), $categorias->getCell('B2')->getValue(), $categorias->getCell('C2')->getFormattedValue(),
            $categorias->getCell('D2')->getValue(), $categorias->getCell('E2')->getFormattedValue(),
        ]);
        $this->assertSame(20, $planilha->getSheetByName('Saldo diário')->getHighestDataRow());
    }

    public function test_pdf_e_gerado_em_todas_as_situacoes(): void
    {
        $this->lancar('entrada', '1000.00', '2026-11-01', 'Salário');
        $this->assertPdf('2026-11');

        foreach (range(1, 7) as $i) {
            $this->lancar('saida', "{$i}00.00", '2026-12-05', "Categoria {$i}", '<b>Descrição</b> & ção');
        }
        $this->assertPdf('2026-12');
        $this->post('/relatorios/2026-11/fechar');
        $this->assertPdf('2026-11');
    }

    private function assertPdf(string $mes): void
    {
        $resposta = $this->get("/relatorios/{$mes}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload("relatorio-{$mes}.pdf");
        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
    }

    public function test_exporta_o_retrato_do_mes_fechado(): void
    {
        $gasto = $this->lancar('saida', '77.00', '2026-11-05', 'Mercado');
        $this->post('/relatorios/2026-11/fechar');
        $gasto->update(['valor' => '88.00']);

        $resumo = $this->planilha('2026-11')->getSheetByName('Resumo');
        $this->assertSame('Fechado em 19/12/2026 às 10:00', $resumo->getCell('B3')->getValue());
        $this->assertSame(77.0, $resumo->getCell('B5')->getValue());
    }

    public function test_mes_vazio_invalido_ou_de_outras_financas_nao_exporta(): void
    {
        $this->lancar('saida', '77.00', '2026-12-05', 'Mercado');
        $this->get('/relatorios')->assertSee('/relatorios/2026-12/pdf');
        $this->get('/relatorios?mes=2026-01')->assertDontSee('/relatorios/2026-01/pdf');

        foreach (['pdf', 'excel'] as $formato) {
            $this->get("/relatorios/2026-01/{$formato}")->assertRedirect('/relatorios?mes=2026-01')->assertSessionHas('erro');
            $this->get("/relatorios/2026-13/{$formato}")->assertNotFound();
        }
        $this->get('/relatorios/2026-12/csv')->assertNotFound();

        $this->actingAs(User::factory()->create())->get('/relatorios/2026-12/excel')->assertRedirect();
        $this->actingAs(User::factory()->create(['titular_id' => $this->titular->id]))->get('/relatorios/2026-12/excel')->assertOk();
        $this->post('/logout');
        $this->get('/relatorios/2026-12/pdf')->assertRedirect('/login');
    }

    public function test_fatias_juntam_o_excedente_e_os_graficos_aceitam_extremos(): void
    {
        $categorias = array_map(fn ($i) => ['nome' => "C{$i}", 'valor' => (10 - $i).'.00', 'percentual' => 10.0], range(1, 7));
        $fatias = FatiasDeGasto::calcular([...$categorias, ['nome' => 'Zerada', 'valor' => '0.00', 'percentual' => 0.0]]);
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5', 'Demais (2)'], $fatias->pluck('nome')->all());
        $this->assertSame('7.00', $fatias->last()['valor']);

        foreach ([['0.00'], ['0.01', '-0.01'], ['9999999999.99', '5.00'], ['-50.00', '-70.00']] as $saldos) {
            $evolucao = array_map(fn ($s, $i) => ['dia' => '2026-12-0'.($i + 1), 'saldo' => $s], $saldos, array_keys($saldos));
            $svg = base64_decode(substr(GraficoSvg::linha($evolucao), 26));
            $this->assertNotFalse(simplexml_load_string($svg));
            $this->assertDoesNotMatchRegularExpression('/nan|inf/i', preg_replace('/font-family="[^"]*"/', '', $svg));
            $this->assertLessThanOrEqual(8, substr_count($svg, '<line'));
        }
    }
}
