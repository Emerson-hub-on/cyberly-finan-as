<?php

namespace Tests\Feature;

use App\Enums\FormaPagamento;
use App\Models\Categoria;
use App\Models\Comprovante;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LancamentoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Conta $conta;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->conta = Conta::factory()->for($this->user)->create(['saldo_inicial' => 0]);
        $this->categoria = Categoria::factory()->for($this->user)->create();
    }

    private function dados(array $extra = []): array
    {
        return [
            'tipo' => 'saida',
            'valor' => '1.234,56',
            'data' => '2026-12-10',
            'descricao' => 'Mercado',
            'categoria_id' => $this->categoria->id,
            'conta_id' => $this->conta->id,
            'forma_pagamento' => 'pix',
            ...$extra,
        ];
    }

    public function test_cria_lancamento_com_valor_no_formato_brasileiro(): void
    {
        $this->actingAs($this->user)->post('/lancamentos', $this->dados())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/lancamentos?mes=2026-12');

        $lancamento = $this->user->lancamentos()->sole();
        $this->assertSame('1234.56', $lancamento->valor);
        $this->assertSame(FormaPagamento::Pix, $lancamento->forma_pagamento);
    }

    public function test_entrada_nao_guarda_forma_de_pagamento(): void
    {
        $salario = Categoria::factory()->for($this->user)->entrada()->create();

        $this->actingAs($this->user)
            ->post('/lancamentos', $this->dados(['tipo' => 'entrada', 'categoria_id' => $salario->id]))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->user->lancamentos()->sole()->forma_pagamento);
    }

    public function test_recusa_dados_invalidos(): void
    {
        $contaAlheia = Conta::factory()->create();
        $desativada = Conta::factory()->for($this->user)->create(['ativo' => false]);
        $cartao = Conta::factory()->for($this->user)->cartao()->create();
        $entrada = Categoria::factory()->for($this->user)->entrada()->create();

        foreach ([
            [['valor' => '0,00'], 'valor'],
            [['valor' => '-5,00'], 'valor'],
            [['valor' => 'abc'], 'valor'],
            [['data' => '10/12/2026'], 'data'],
            [['tipo' => ['x']], 'tipo'],
            [['forma_pagamento' => null], 'forma_pagamento'],
            [['conta_id' => $contaAlheia->id], 'conta_id'],
            [['conta_id' => $desativada->id], 'conta_id'],
            [['categoria_id' => $entrada->id], 'categoria_id'],
            [['conta_id' => $cartao->id], 'forma_pagamento'],
            [['forma_pagamento' => 'credito'], 'conta_id'],
        ] as [$troca, $campo]) {
            $this->actingAs($this->user)->post('/lancamentos', $this->dados($troca))->assertSessionHasErrors($campo);
        }

        $this->assertSame(0, Lancamento::count());
    }

    public function test_lancamento_antigo_continua_editavel_em_conta_desativada(): void
    {
        $lancamento = $this->user->lancamentos()->create($this->dados(['valor' => '10']));
        $this->conta->update(['ativo' => false]);

        $this->actingAs($this->user)->put("/lancamentos/{$lancamento->id}", $this->dados(['descricao' => 'Feira']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Feira', $lancamento->fresh()->descricao);
    }

    public function test_lista_filtra_por_mes_e_soma_sem_transferencias(): void
    {
        $salario = Categoria::factory()->for($this->user)->entrada()->create();
        $outra = Conta::factory()->for($this->user)->create();
        $this->user->lancamentos()->create($this->dados(['valor' => '100.10', 'data' => '2026-12-01']));
        $this->user->lancamentos()->create($this->dados(['valor' => '200.20', 'data' => '2026-12-31']));
        $this->user->lancamentos()->create($this->dados(['valor' => '999', 'data' => '2026-11-30', 'descricao' => 'Mês passado']));
        $this->user->lancamentos()->create($this->dados(['tipo' => 'entrada', 'valor' => '1000', 'categoria_id' => $salario->id]));
        $this->actingAs($this->user)->post('/transferencias', [
            'conta_origem_id' => $this->conta->id, 'conta_destino_id' => $outra->id, 'valor' => '500,00', 'data' => '2026-12-05',
        ])->assertSessionHasNoErrors();

        $this->get('/lancamentos?mes=2026-12')
            ->assertOk()
            ->assertViewHas('totais', ['entradas' => '1000.00', 'saidas' => '300.30', 'saldo' => '699.70'])
            ->assertViewHas('lancamentos', fn ($lista) => $lista->count() === 5)
            ->assertDontSee('Mês passado');

        $this->get("/lancamentos?mes=2026-12&tipo=entrada&categoria_id={$salario->id}&conta_id={$this->conta->id}")
            ->assertViewHas('lancamentos', fn ($lista) => $lista->count() === 1);
    }

    public function test_filtro_invalido_na_url_e_ignorado(): void
    {
        $this->actingAs($this->user)->get('/lancamentos?mes=abc&tipo[]=x&categoria_id=zz')
            ->assertOk()
            ->assertViewHas('filtros', fn ($filtros) => $filtros === ['mes' => now()->format('Y-m')]);
    }

    public function test_duplica_com_a_data_de_hoje_sem_comprovante_nem_id_externo(): void
    {
        $original = $this->user->lancamentos()->create($this->dados(['valor' => '50', 'id_externo' => 'OFX-9', 'origem' => 'importado']));
        Comprovante::factory()->for($original)->create();

        $this->actingAs($this->user)->post("/lancamentos/{$original->id}/duplicar")->assertRedirect();

        $copia = $this->user->lancamentos()->latest('id')->first();
        $this->assertFalse($copia->is($original));
        $this->assertTrue($copia->data->isToday());
        $this->assertSame('50.00', $copia->valor);
        $this->assertNull($copia->id_externo);
        $this->assertSame('manual', $copia->origem->value);
        $this->assertSame(0, $copia->comprovantes()->count());
    }

    public function test_ninguem_mexe_em_lancamento_de_outras_financas(): void
    {
        $alheio = Lancamento::factory()->create();

        $this->actingAs($this->user);
        $this->get("/lancamentos/{$alheio->id}/edit")->assertForbidden();
        $this->put("/lancamentos/{$alheio->id}", $this->dados())->assertForbidden();
        $this->post("/lancamentos/{$alheio->id}/duplicar")->assertForbidden();
        $this->delete("/lancamentos/{$alheio->id}")->assertForbidden();
        $this->assertNotSoftDeleted($alheio);
    }

    public function test_comprovante_e_comprimido_guardado_no_privado_e_so_abre_para_o_dono(): void
    {
        $this->actingAs($this->user)->post('/lancamentos', $this->dados(['comprovantes' => [
            UploadedFile::fake()->image('nota.jpg', 4000, 2000),
            UploadedFile::fake()->createWithContent('recibo.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"),
        ]]))->assertSessionHasNoErrors();

        [$imagem, $pdf] = $this->user->lancamentos()->sole()->comprovantes;
        $this->assertStringStartsWith('comprovantes/2026/12/', $imagem->caminho);
        $this->assertSame('application/pdf', $pdf->mime);
        [$largura, $altura] = getimagesizefromstring(Storage::disk('local')->get($imagem->caminho));
        $this->assertSame([1920, 960], [$largura, $altura]);

        $this->get("/comprovantes/{$imagem->id}")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get("/comprovantes/{$pdf->id}?baixar=1")->assertDownload('recibo.pdf');
        $this->get("/lancamentos/{$imagem->lancamento_id}/edit")->assertOk()->assertSee('recibo.pdf');

        $this->actingAs(User::factory()->create());
        $this->get("/comprovantes/{$imagem->id}")->assertForbidden();
        $this->delete("/comprovantes/{$imagem->id}")->assertForbidden();

        $this->actingAs($this->user)->delete("/comprovantes/{$imagem->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($imagem->caminho);
        Storage::disk('local')->assertExists($pdf->caminho);

        $this->user->delete();
        Storage::disk('local')->assertMissing($pdf->caminho);
    }

    public function test_recusa_comprovante_grande_demais_ou_de_outro_tipo(): void
    {
        $falso = tempnam(sys_get_temp_dir(), 'teste');
        file_put_contents($falso, '<?php echo 1;');

        foreach ([
            UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf'),
            UploadedFile::fake()->createWithContent('pagina.html', '<html><script>alert(1)</script></html>'),
            // Arquivo real: o fake informa o tipo pela extensão, sem olhar o conteúdo.
            new UploadedFile($falso, 'falso.jpg', 'image/jpeg', test: true),
        ] as $arquivo) {
            $this->actingAs($this->user)->post('/lancamentos', $this->dados(['comprovantes' => [$arquivo]]))
                ->assertSessionHasErrors('comprovantes.0');
        }

        $this->assertSame(0, Lancamento::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_visitante_vai_para_o_login(): void
    {
        foreach (['/dashboard', '/lancamentos', '/contas', '/admin/acessos'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
