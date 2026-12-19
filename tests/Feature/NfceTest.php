<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\QrCodeNfce;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Lojas, chaves e páginas fictícias. */
class NfceTest extends TestCase
{
    use RefreshDatabase;

    private const CNPJ = '11222333000181';

    private User $titular;

    private Conta $cartao;

    private Categoria $mercado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-19 10:00');
        Http::preventStrayRequests();
        $this->titular = User::factory()->create(['admin' => true]);
        $this->cartao = Conta::factory()->for($this->titular)->create(['tipo' => 'cartao', 'ativo' => true]);
        $this->mercado = Categoria::factory()->for($this->titular)->create(['nome' => 'Alimentação', 'tipo' => 'saida']);
        $this->actingAs($this->titular);
    }

    private static function chave(string $uf = '35', string $numero = '000001234', string $modelo = '65', string $cnpj = self::CNPJ, string $mes = '2612'): string
    {
        $base = $uf.$mes.$cnpj.$modelo.'001'.$numero.'112345678';
        $soma = 0;

        foreach (str_split(strrev($base)) as $i => $c) {
            $soma += (ord($c) - 48) * ($i % 8 + 2);
        }

        return $base.($soma % 11 < 2 ? 0 : 11 - $soma % 11);
    }

    private static function pagina(string $chave, string $pagamentos = '<div id="linhaTotal"><label class="tx"> Cartão de Crédito </label><span class="totalNumb">1.320,00</span></div>', string $extra = ''): string
    {
        $item = fn (string $nome, string $qtd, string $un, string $total) => "<tr id=\"Item + 1\"><td><span class=\"txtTit\">$nome</span><span class=\"RCod\">(Código: 1001 )</span><br>
            <span class=\"Rqtd\"><strong>Qtde.:</strong>$qtd</span><span class=\"RUN\"><strong>UN: </strong>$un</span><span class=\"RvlUnit\"><strong>Vl. Unit.:</strong>&nbsp;39,9</span></td>
            <td class=\"txtTit noWrap\">Vl. Total<br><span class=\"valor\">$total</span></td></tr>";

        return '<html><head><meta charset="utf-8"></head><body>'.$extra.'<div class="txtCenter"><div id="u20" class="txtTopo">MERCADO SÃO JOÃO &amp; FILHOS</div><div class="text">CNPJ: 11.222.333/0001-81</div></div>
            <table id="tabResult">'.$item('PÃO FRANCÊS', '1,234', 'KG', '49,24').$item('CAIXA TÉRMICA', '1', 'UN', '1.276,38').'</table>
            <div id="totalNota"><div id="linhaTotal"><label>Qtd. total de itens:</label><span class="totalNumb">2</span></div>
            <div id="linhaTotal"><label>Valor total R$:</label><span class="totalNumb">1.325,62</span></div>
            <div id="linhaTotal"><label>Descontos R$:</label><span class="totalNumb">5,62</span></div>
            <div id="linhaTotal" class="linhaShade"><label>Valor a pagar R$:</label><span class="totalNumb txtMax">1.320,00</span></div>
            <div id="linhaForma"><label>Forma de pagamento:</label><span class="totalNumb txtTitR">Valor pago R$:</span></div>'.$pagamentos.'
            <div id="linhaTotal"><label class="tx">Troco </label><span class="totalNumb">NaN</span></div></div>
            <div id="infos"><strong>EMISSÃO NORMAL</strong> <strong>Número: </strong>1234<strong> Série: </strong>1<strong> Emissão: </strong>18/12/2026 17:14:11 - Via Consumidor
            <span class="chave">'.implode(' ', str_split($chave, 4)).'</span><li><strong>CPF: </strong>123.456.789-09</li></div></body></html>';
    }

    private function formulario(string $chave, array $mudancas = []): array
    {
        return [
            'nfce' => $chave, 'tipo' => 'saida', 'valor' => '1.320,00', 'data' => '2026-12-18', 'descricao' => 'Mercado',
            'conta_id' => $this->cartao->id, 'categoria_id' => $this->mercado->id, 'forma_pagamento' => 'credito', ...$mudancas,
        ];
    }

    public function test_le_a_nota_confere_e_importa_com_os_itens(): void
    {
        $chave = self::chave();
        Http::fake(['www.nfce.fazenda.sp.gov.br/*' => Http::response(self::pagina($chave))]);

        // O endereço do QR Code é ignorado: só a SEFAZ do estado da chave é acessada.
        $this->post('/nota-fiscal', ['codigo' => "http://127.0.0.1/interno?p=$chave|2|1|1|ABCDEF0123"])->assertRedirect('/lancamentos/create?nota=1');
        Http::assertSentCount(1);
        Http::assertSent(fn ($pedido) => $pedido->url() === 'https://www.nfce.fazenda.sp.gov.br/qrcode?p='.rawurlencode("$chave|2|1|1|ABCDEF0123"));
        $this->assertDatabaseCount('lancamentos', 0);

        $this->get('/lancamentos/create?nota=1')->assertOk()
            ->assertSee('Conferir compra')->assertSee('value="1.320,00"', false)->assertSee('value="2026-12-18"', false)
            ->assertSee('MERCADO SÃO JOÃO & FILHOS')->assertSee('PÃO FRANCÊS')->assertSee('1,234 KG')
            ->assertSee('Descontos')->assertSee('-R$ 5,62')->assertDontSee('123.456.789-09');

        $this->post('/lancamentos', $this->formulario($chave))->assertSessionHasNoErrors()->assertRedirect('/lancamentos?mes=2026-12');

        $lancamento = Lancamento::sole();
        $this->assertSame(['1320.00', 'importado', $chave], [$lancamento->valor, $lancamento->origem->value, $lancamento->id_externo]);
        $this->assertSame([['PÃO FRANCÊS', '1.2340', 'KG', '49.24'], ['CAIXA TÉRMICA', '1.0000', 'UN', '1276.38']],
            $lancamento->itens->map(fn ($i) => [$i->descricao, $i->quantidade, $i->unidade, $i->valor])->all());
        $this->get("/lancamentos/$lancamento->id/edit")->assertOk()->assertSee('Itens da nota (2)')->assertSee('CAIXA TÉRMICA');
        $this->assertNull(session('nfce'));

        // A mesma nota leva ao lançamento que já existe, sem consultar de novo.
        $this->post('/nota-fiscal', ['codigo' => $chave])->assertRedirect("/lancamentos/$lancamento->id/edit");
        Http::assertSentCount(1);
    }

    public function test_le_o_formato_de_minas_gerais(): void
    {
        $chave = self::chave('31');
        $linha = fn (string $rotulo, string $valor) => "<div class=\"row\"><div class=\"col-xs-4\"><strong>$rotulo </strong></div><div><strong>$valor</strong></div></div>";
        Http::fake(['portalsped.fazenda.mg.gov.br/*' => Http::response('<html><body><table><thead><tr><th class="text-center text-uppercase"><h4><b>ATACADO MINEIRO</b></h4></th></tr></thead></table>
            <table><tbody id="myTable"><tr><td><h7>BATATA kg </h7>(Código: 74687)</td><td>Qtde total de ítens: 0.3600</td><td>UN: KG</td><td>Valor total R$: R$ 1,26</td></tr>
            <tr><td><h7>ARROZ 5KG </h7>(Código: 2)</td><td>Qtde total de ítens: 2.0000</td><td>UN: UN</td><td>Valor total R$: R$ 1.100,00</td></tr></tbody></table>'
            .$linha('Qtde total de ítens', '2').$linha('Valor total R$', '1101.26').$linha('Valor pago R$', '1101.26').$linha('Forma de Pagamento', '17 - Pagamento Instantâneo (PIX)')
            .'<table><tr><th>Número</th><th>Data Emissão</th></tr><tr><td>1234</td><td>05/12/2026 18:17:59</td></tr></table></body></html>')]);

        $this->post('/nota-fiscal', ['codigo' => $chave]);

        $nota = session('nfce');
        $this->assertSame(['ATACADO MINEIRO', '2026-12-05', '1101.26', 'pix', true], [$nota['emitente'], $nota['data'], $nota['valor'], $nota['forma_pagamento'], $nota['completa']]);
        $this->assertSame([['descricao' => 'BATATA kg', 'quantidade' => '0.3600', 'unidade' => 'KG', 'valor' => '1.26'], ['descricao' => 'ARROZ 5KG', 'quantidade' => '2.0000', 'unidade' => 'UN', 'valor' => '1100.00']], session('nfce.itens'));
    }

    public static function semDados(): array
    {
        return [
            'verificação humana' => [fn () => Http::response('<html><div class="cf-turnstile"></div></html>')],
            'página vazia' => [fn () => Http::response('')],
            'erro' => [fn () => Http::response('x', 500)],
            'sem conexão' => [fn () => throw new ConnectionException('tempo esgotado')],
            'outra nota' => [fn () => Http::response(self::pagina(self::chave(numero: '000009999')))],
        ];
    }

    #[DataProvider('semDados')]
    public function test_sem_a_pagina_da_sefaz_o_usuario_completa_os_campos(callable $resposta): void
    {
        Http::fake(['*' => $resposta]);
        $chave = self::chave();

        $this->post('/nota-fiscal', ['codigo' => $chave])->assertRedirect('/lancamentos/create?nota=1');
        $this->get('/lancamentos/create?nota=1')->assertOk()->assertSee('não entregou os dados da nota nº 1234, de dezembro de 2026')
            ->assertSee('Ver a nota no site da SEFAZ')->assertDontSee('value="2026-12-19"', false);
        $this->post('/lancamentos', $this->formulario($chave))->assertSessionHasNoErrors();
        $this->assertSame($chave, Lancamento::sole()->id_externo);
    }

    public function test_nota_em_contingencia_traz_dia_e_valor_no_proprio_codigo(): void
    {
        $qr = QrCodeNfce::ler('http://x/qrcode?p='.self::chave().'|2|1|07|474.85|6A6B|1|HASH');
        $this->assertSame(['2026-12-07', '474.85'], [$qr->data, $qr->valor]);

        $comum = QrCodeNfce::ler('http://x/qrcode?p='.self::chave().'|2|1|000001|ABCDEF');
        $this->assertSame([null, null], [$comum->data, $comum->valor]);
    }

    public function test_aceita_chave_digitada_com_espacos_e_cnpj_com_letras(): void
    {
        $this->assertSame(self::chave(), QrCodeNfce::ler(implode(' ', str_split(self::chave(), 4)))->chave);
        $comLetras = self::chave(cnpj: '12ABC34501DE35');
        $this->assertSame('12ABC34501DE35', QrCodeNfce::ler("https://x/?p=$comLetras|3|1")->cnpj());
    }

    public static function recusados(): array
    {
        return [
            'texto qualquer' => ['https://exemplo.com/pix'],
            'número errado' => [substr(self::chave(), 0, 43).((int) substr(self::chave(), -1) + 1) % 10],
            'NF-e de empresa' => [self::chave(modelo: '55')],
            'nota de teste' => [self::chave().'|2|2|1|ABC'],
        ];
    }

    #[DataProvider('recusados')]
    public function test_recusa_codigo_que_nao_e_nota_de_consumidor(string $codigo): void
    {
        $this->post('/nota-fiscal', ['codigo' => $codigo])->assertSessionHasErrors('codigo');
        $this->post('/nota-fiscal', ['codigo' => ['a']])->assertSessionHasErrors('codigo');
        $this->expectException(DomainException::class);
        QrCodeNfce::ler($codigo);
    }

    public function test_recusa_nota_cancelada(): void
    {
        Http::fake(['*' => Http::response(self::pagina(self::chave(), extra: '<input type="hidden" id="hdfNotaCancelada" value="1">'))]);

        $this->post('/nota-fiscal', ['codigo' => self::chave()])->assertSessionHasErrors('codigo');
        $this->assertNull(session('nfce'));
    }

    public function test_nao_segue_redirecionamento_para_fora_do_governo(): void
    {
        Http::fake(['www.nfce.fazenda.sp.gov.br/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/interno'])]);

        $this->post('/nota-fiscal', ['codigo' => self::chave()]);
        $this->assertFalse(session('nfce.completa'));
    }

    public function test_segunda_compra_na_loja_repete_descricao_categoria_e_conta(): void
    {
        $outroCartao = Conta::factory()->for($this->titular)->create(['tipo' => 'cartao', 'ativo' => true]);
        Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'conta_id' => $outroCartao->id, 'categoria_id' => $this->mercado->id, 'forma_pagamento' => 'credito',
            'descricao' => 'Compras da semana', 'id_externo' => self::chave(numero: '000000001'), 'origem' => 'importado',
        ]);
        Http::fake(['*' => Http::response(self::pagina(self::chave()))]);

        $this->post('/nota-fiscal', ['codigo' => self::chave()]);
        $modelo = $this->get('/lancamentos/create?nota=1')->viewData('modelo');

        $this->assertSame(['Compras da semana', $this->mercado->id, $outroCartao->id], [$modelo->descricao, $modelo->categoria_id, $modelo->conta_id]);
    }

    public function test_duas_formas_de_pagamento_ficam_para_o_usuario_escolher(): void
    {
        $linha = fn (string $forma) => "<div id=\"linhaTotal\"><label class=\"tx\">$forma</label><span class=\"totalNumb\">1,00</span></div>";
        Http::fake(['*' => Http::response(self::pagina(self::chave(), $linha('Dinheiro').$linha('Vale Alimentação')))]);

        $this->post('/nota-fiscal', ['codigo' => self::chave()]);
        $this->assertNull(session('nfce.forma_pagamento'));
        $this->assertTrue(session('nfce.completa'));
    }

    public function test_compra_excluida_pode_ser_importada_de_novo_e_repetida_nao(): void
    {
        Http::fake(['*' => Http::response(self::pagina(self::chave()))]);
        $chave = self::chave();

        $this->post('/nota-fiscal', ['codigo' => $chave]);
        $nota = session('nfce');
        $this->post('/lancamentos', $this->formulario($chave))->assertSessionHasNoErrors();

        $this->withSession(['nfce' => $nota])->post('/lancamentos', $this->formulario($chave))->assertSessionHasErrors('nfce');
        $this->assertSame(1, Lancamento::count());

        $this->delete('/lancamentos/'.Lancamento::sole()->id);
        $this->withSession(['nfce' => $nota])->post('/lancamentos', $this->formulario($chave))->assertSessionHasNoErrors();
        $this->assertSame(1, Lancamento::count());
    }

    public function test_so_importa_a_nota_que_foi_lida_e_sempre_como_saida(): void
    {
        $this->post('/lancamentos', $this->formulario(self::chave()))->assertSessionHasErrors('nfce');
        $this->get('/lancamentos/create?nota=1')->assertRedirect('/nota-fiscal');

        $this->withSession(['nfce' => ['chave' => self::chave(), 'itens' => []]])
            ->post('/lancamentos', $this->formulario(self::chave(), ['tipo' => 'entrada']))->assertSessionHasErrors('tipo');
        $this->assertDatabaseCount('lancamentos', 0);
    }

    public function test_cada_titular_importa_a_propria_nota_e_o_acesso_usa_a_do_titular(): void
    {
        Http::fake(['*' => Http::response(self::pagina(self::chave()))]);
        $lancamento = Lancamento::factory()->create(['user_id' => $this->titular->id, 'id_externo' => self::chave()]);

        $this->actingAs(User::factory()->create(['titular_id' => $this->titular->id]))
            ->post('/nota-fiscal', ['codigo' => self::chave()])->assertRedirect("/lancamentos/$lancamento->id/edit");
        $this->actingAs(User::factory()->create())
            ->post('/nota-fiscal', ['codigo' => self::chave()])->assertRedirect('/lancamentos/create?nota=1');

        $this->post('/logout');
        $this->get('/nota-fiscal')->assertRedirect('/login');
    }
}
