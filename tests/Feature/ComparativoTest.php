<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use App\Services\ComparativoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComparativoTest extends TestCase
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

    private function categoria(string $nome, string $tipo = 'saida', ?Categoria $pai = null): Categoria
    {
        return Categoria::factory()->for($this->titular)->create(['nome' => $nome, 'tipo' => $tipo, 'parent_id' => $pai?->id]);
    }

    private function lancar(?Categoria $categoria, string $valor, string $data, array $extra = []): Lancamento
    {
        return Lancamento::factory()->create([
            'user_id' => $this->titular->id, 'conta_id' => $this->conta->id, 'categoria_id' => $categoria?->id,
            'tipo' => $categoria?->tipo->value ?? 'saida', 'valor' => $valor, 'data' => $data, ...$extra,
        ]);
    }

    public function test_compara_totais_e_categorias_dos_dois_meses(): void
    {
        $salario = $this->categoria('Salário', 'entrada');
        $moradia = $this->categoria('Moradia');
        $luz = $this->categoria('Luz', pai: $moradia);
        $mercado = $this->categoria('Mercado');

        $this->lancar($salario, '1000.00', '2026-11-01');
        $this->lancar($salario, '1000.00', '2026-12-01');
        $this->lancar($moradia, '200.00', '2026-11-30');
        $this->lancar($moradia, '200.10', '2026-12-01');
        $this->lancar($luz, '99.90', '2026-12-31');
        $this->lancar($mercado, '400.00', '2026-11-10');
        $this->lancar(null, '50.00', '2026-12-10');
        $this->lancar($mercado, '999.00', '2026-10-31');
        $this->lancar($mercado, '888.00', '2026-12-05')->delete();
        $this->lancar(null, '777.00', '2026-12-05', ['transferencia_id' => (string) Str::uuid()]);

        $comparacao = app(ComparativoService::class)->comparar($this->titular, '2026-12', '2026-11');

        $this->assertSame(['atual' => '1000.00', 'base' => '1000.00', 'diferenca' => '0.00', 'percentual' => 0.0], $comparacao['totais']['entradas']);
        $this->assertSame(['atual' => '350.00', 'base' => '600.00', 'diferenca' => '-250.00', 'percentual' => -41.7], $comparacao['totais']['saidas']);
        $this->assertSame(['atual' => '650.00', 'base' => '400.00', 'diferenca' => '250.00', 'percentual' => 62.5], $comparacao['totais']['saldo']);
        $this->assertSame([
            ['Moradia', '300.00', '200.00', 50.0],
            ['Sem categoria', '50.00', '0.00', null],
            ['Mercado', '0.00', '400.00', -100.0],
        ], array_map(fn ($c) => [$c['nome'], $c['atual'], $c['base'], $c['percentual']], $comparacao['categorias']['saida']));
        $this->assertSame(['Salário'], array_column($comparacao['categorias']['entrada'], 'nome'));
    }

    public function test_ultimos_seis_meses_incluem_os_vazios(): void
    {
        $mercado = $this->categoria('Mercado');
        $this->lancar($mercado, '10.00', '2026-12-31');
        $this->lancar($mercado, '20.00', '2026-07-01');
        $this->lancar($mercado, '30.00', '2026-06-30');

        $ultimos = app(ComparativoService::class)->ultimosMeses($this->titular, '2026-12');

        $this->assertSame(['2026-12', '2026-11', '2026-10', '2026-09', '2026-08', '2026-07'], array_column($ultimos, 'mes'));
        $this->assertSame(['10.00', '0.00', '0.00', '0.00', '0.00', '20.00'], array_column($ultimos, 'saidas'));
        $this->assertSame('-10.00', $ultimos[0]['saldo']);
    }

    public function test_tela_abre_no_mes_atual_contra_o_anterior_e_aceita_outra_escolha(): void
    {
        $this->get('/comparativo')->assertOk()->assertSeeInOrder(['Nov/2026', 'Dez/2026', 'Diferença'])->assertSee('ainda está em andamento');
        $this->get('/comparativo?mes=2026-03&base=2025-03')->assertOk()->assertSeeInOrder(['Mar/2025', 'Mar/2026'])->assertDontSee('ainda está em andamento');
        $this->get('/comparativo?mes=2026-01')->assertOk()->assertSeeInOrder(['Dez/2025', 'Jan/2026']);
        $this->get('/comparativo?mes=abc&base[]=x')->assertOk()->assertSeeInOrder(['Nov/2026', 'Dez/2026']);
        $this->get('/relatorios')->assertSee('/comparativo?mes=2026-12');
    }

    public function test_acesso_ve_as_financas_do_titular_e_outras_financas_nao(): void
    {
        $this->lancar($this->categoria('Mercado'), '77.00', '2026-12-05');

        $this->actingAs(User::factory()->create(['titular_id' => $this->titular->id]))->get('/comparativo')->assertSee('R$ 77,00');
        $this->actingAs(User::factory()->create())->get('/comparativo')->assertOk()->assertDontSee('R$ 77,00');
        $this->post('/logout');
        $this->get('/comparativo')->assertRedirect('/login');
    }
}
