<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\ContaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContaETransferenciaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Conta $corrente;

    private Conta $cartao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->corrente = Conta::factory()->for($this->user)->create(['nome' => 'Banco', 'saldo_inicial' => '1000.50']);
        $this->cartao = Conta::factory()->for($this->user)->cartao()->create(['nome' => 'Cartão']);
        $this->actingAs($this->user);
    }

    private function saldos(): array
    {
        return app(ContaService::class)->comSaldo($this->user)->pluck('saldo_atual', 'nome')->all();
    }

    private function transferir(array $extra = []): Lancamento
    {
        $this->post('/transferencias', [
            'conta_origem_id' => $this->corrente->id,
            'conta_destino_id' => $this->cartao->id,
            'valor' => '300,25',
            'data' => today()->toDateString(),
            ...$extra,
        ])->assertSessionHasNoErrors();

        return $this->user->lancamentos()->where('tipo', 'saida')->latest('id')->first();
    }

    public function test_saldo_soma_lancamentos_ate_hoje_e_ignora_excluidos(): void
    {
        $base = ['user_id' => $this->user->id, 'conta_id' => $this->corrente->id, 'data' => today()];
        Lancamento::factory()->create([...$base, 'valor' => '0.10']);
        Lancamento::factory()->entrada()->create([...$base, 'valor' => '0.20']);
        Lancamento::factory()->create([...$base, 'valor' => '50', 'data' => today()->addDay()]);
        Lancamento::factory()->create([...$base, 'valor' => '70'])->delete();

        $this->assertSame(['Banco' => '1000.60', 'Cartão' => '0.00'], $this->saldos());
    }

    public function test_transferencia_move_saldo_edita_duplica_e_exclui_os_dois_lados(): void
    {
        $saida = $this->transferir();
        $this->assertSame(['Banco' => '700.25', 'Cartão' => '300.25'], $this->saldos());

        $this->get("/lancamentos/{$saida->id}/edit")->assertRedirect("/transferencias/{$saida->transferencia_id}/edit");
        $this->get("/transferencias/{$saida->transferencia_id}/edit")->assertOk()->assertSee('300,25');
        $this->put("/lancamentos/{$saida->id}", [])->assertSessionHasErrors();

        $this->put("/transferencias/{$saida->transferencia_id}", [
            'conta_origem_id' => $this->cartao->id,
            'conta_destino_id' => $this->corrente->id,
            'valor' => '100,00',
            'data' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Banco' => '1100.50', 'Cartão' => '-100.00'], $this->saldos());

        $this->post("/lancamentos/{$saida->id}/duplicar");
        $this->assertSame(['Banco' => '1200.50', 'Cartão' => '-200.00'], $this->saldos());
        $this->assertSame(2, $this->user->lancamentos()->distinct()->count('transferencia_id'));

        $this->delete("/lancamentos/{$saida->id}");
        $this->assertSame(['Banco' => '1100.50', 'Cartão' => '-100.00'], $this->saldos());
        $this->assertSame(2, $this->user->lancamentos()->count());
    }

    public function test_transferencia_exige_contas_proprias_e_diferentes(): void
    {
        $dados = ['valor' => '10,00', 'data' => today()->toDateString(), 'conta_origem_id' => $this->corrente->id];

        $this->post('/transferencias', [...$dados, 'conta_destino_id' => $this->corrente->id])->assertSessionHasErrors('conta_destino_id');
        $this->post('/transferencias', [...$dados, 'conta_destino_id' => Conta::factory()->create()->id])->assertSessionHasErrors('conta_destino_id');
        $this->assertSame(0, Lancamento::count());
    }

    public function test_transferencia_de_outras_financas_nao_e_encontrada(): void
    {
        $id = $this->transferir()->transferencia_id;
        $outro = User::factory()->create();
        [$a, $b] = Conta::factory()->count(2)->for($outro)->create();

        $this->actingAs($outro)->get("/transferencias/{$id}/edit")->assertNotFound();
        $this->put("/transferencias/{$id}", [
            'conta_origem_id' => $a->id, 'conta_destino_id' => $b->id, 'valor' => '1,00', 'data' => today()->toDateString(),
        ])->assertNotFound();
        $this->assertSame('700.25', $this->saldos()['Banco']);
    }

    public function test_cadastro_de_conta(): void
    {
        $this->post('/contas', ['nome' => 'Nubank', 'tipo' => 'cartao', 'saldo_inicial' => '-1.500,00', 'ativo' => 1])
            ->assertSessionHasErrors(['dia_fechamento', 'dia_vencimento']);
        $this->post('/contas', ['nome' => 'Nubank', 'tipo' => 'cartao', 'saldo_inicial' => '-1.500,00', 'dia_fechamento' => 5, 'dia_vencimento' => 12, 'ativo' => 1])
            ->assertSessionHasNoErrors();
        $conta = $this->user->contas()->where('nome', 'Nubank')->sole();
        $this->assertSame('-1500.00', $conta->saldo_inicial);

        $this->put("/contas/{$conta->id}", ['nome' => 'Conta', 'tipo' => 'corrente', 'saldo_inicial' => '', 'dia_fechamento' => 5, 'ativo' => 0])
            ->assertSessionHasNoErrors();
        $conta->refresh();
        $this->assertNull($conta->dia_fechamento);
        $this->assertFalse($conta->ativo);

        $this->delete("/contas/{$conta->id}")->assertSessionHas('sucesso');
        $this->assertModelMissing($conta);
    }

    public function test_conta_com_historico_nao_e_excluida_e_conta_alheia_e_negada(): void
    {
        $this->transferir();
        $this->delete("/contas/{$this->corrente->id}")->assertSessionHas('erro');
        $this->assertModelExists($this->corrente);

        $alheia = Conta::factory()->create();
        $this->get("/contas/{$alheia->id}/edit")->assertForbidden();
        $this->put("/contas/{$alheia->id}", ['nome' => 'x', 'tipo' => 'corrente'])->assertForbidden();
        $this->delete("/contas/{$alheia->id}")->assertForbidden();
    }

    public function test_telas_abrem(): void
    {
        $this->transferir();

        foreach (['/dashboard', '/contas', '/contas/create', "/contas/{$this->cartao->id}/edit", '/transferencias/create', '/lancamentos', '/lancamentos/create', '/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
