<?php

namespace Tests\Feature;

use App\Enums\OrigemLancamento;
use App\Models\Comprovante;
use App\Models\Conta;
use App\Models\Lancamento;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemonstracaoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModelagemFinanceiraTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_cria_contas_e_categorias_padrao_sem_duplicar_nem_desfazer_edicoes(): void
    {
        $user = User::factory()->create();

        $this->seed(DatabaseSeeder::class);
        $user->categorias()->where('nome', 'Lazer')->update(['nome' => 'Diversão']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, $user->contas()->count());
        $this->assertSame(11, $user->categorias()->count());
        $this->assertSame(2, $user->categorias()->where('tipo', 'entrada')->count());
        $this->assertFalse($user->categorias()->where('nome', 'Lazer')->exists());
    }

    public function test_lancamento_guarda_valor_exato_e_pertence_a_um_unico_dono(): void
    {
        $lancamento = Lancamento::factory()->create(['valor' => '1234567890.12', 'data' => '2026-12-31'])->fresh();

        $this->assertSame('1234567890.12', $lancamento->valor);
        $this->assertSame('31/12/2026', $lancamento->data->format('d/m/Y'));
        $this->assertSame(OrigemLancamento::Manual, $lancamento->origem);
        $this->assertTrue($lancamento->conta->user->is($lancamento->user));
        $this->assertTrue($lancamento->categoria->user->is($lancamento->user));
    }

    public function test_exclusao_de_lancamento_e_logica(): void
    {
        $lancamento = Lancamento::factory()->create();

        $lancamento->delete();

        $this->assertSoftDeleted($lancamento);
    }

    public function test_nao_aceita_transacao_importada_repetida_na_mesma_conta(): void
    {
        $lancamento = Lancamento::factory()->create(['id_externo' => 'OFX-1']);

        $this->expectException(UniqueConstraintViolationException::class);

        Lancamento::factory()->create([
            'user_id' => $lancamento->user_id,
            'conta_id' => $lancamento->conta_id,
            'id_externo' => 'OFX-1',
        ]);
    }

    public function test_lancamentos_manuais_sem_id_externo_podem_se_repetir_na_conta(): void
    {
        $conta = Conta::factory()->create();

        Lancamento::factory()->count(2)->create(['user_id' => $conta->user_id, 'conta_id' => $conta->id]);

        $this->assertSame(2, $conta->lancamentos()->count());
    }

    public function test_conta_com_lancamentos_nao_pode_ser_apagada(): void
    {
        $lancamento = Lancamento::factory()->create();

        $this->expectException(QueryException::class);

        $lancamento->conta->delete();
    }

    public function test_apagar_usuario_remove_todos_os_dados_dele(): void
    {
        $lancamento = Lancamento::factory()->create();
        Comprovante::factory()->for($lancamento)->create();
        $lancamento->delete();

        $lancamento->user->delete();

        foreach (['contas', 'categorias', 'lancamentos', 'comprovantes'] as $tabela) {
            $this->assertDatabaseEmpty($tabela);
        }
    }

    public function test_seeder_de_demonstracao_grava_comprovantes_no_disco_privado(): void
    {
        Storage::fake('local');

        $this->seed(DemonstracaoSeeder::class);

        $this->assertSame(28, Lancamento::count());
        $this->assertSame(4, Comprovante::count());
        Comprovante::all()->each(fn ($comprovante) => Storage::disk('local')->assertExists($comprovante->caminho));
    }
}
