<?php

namespace Tests\Feature;

use App\Models\Lancamento;
use App\Models\User;
use App\Services\AcessoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AcessoTest extends TestCase
{
    use RefreshDatabase;

    private User $titular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titular = User::factory()->create(['admin' => true]);
    }

    private function acesso(array $dados = []): User
    {
        return User::factory()->create(['titular_id' => $this->titular->id, ...$dados]);
    }

    private function dados(array $extra = []): array
    {
        return ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'senha-segura', 'password_confirmation' => 'senha-segura', 'ativo' => 1, ...$extra];
    }

    public function test_titular_cria_acesso_que_enxerga_e_lanca_nas_mesmas_financas(): void
    {
        $lancamento = Lancamento::factory()->create(['user_id' => $this->titular->id, 'data' => today(), 'descricao' => 'Aluguel compartilhado']);

        $this->actingAs($this->titular)->post('/admin/acessos', $this->dados())->assertSessionHasNoErrors()->assertRedirect('/admin/acessos');
        $maria = User::where('email', 'maria@example.com')->sole();
        $this->assertSame($this->titular->id, $maria->titular_id);
        $this->assertFalse($maria->ehAdmin());

        $this->post('/logout');
        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'senha-segura'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Aluguel compartilhado');
        $this->get('/lancamentos')->assertSee('Aluguel compartilhado');
        $this->get("/lancamentos/{$lancamento->id}/edit")->assertOk();

        $this->post('/lancamentos', [
            'tipo' => 'saida', 'valor' => '20,00', 'data' => today()->toDateString(), 'descricao' => 'Feira',
            'categoria_id' => $lancamento->categoria_id, 'conta_id' => $lancamento->conta_id, 'forma_pagamento' => 'debito',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->titular->lancamentos()->count());
    }

    public function test_quem_nao_e_admin_nao_entra_na_area_admin(): void
    {
        $alvo = $this->acesso();
        $this->actingAs($this->acesso());

        $this->get('/admin/acessos')->assertForbidden();
        $this->get('/admin/acessos/create')->assertForbidden();
        $this->post('/admin/acessos', $this->dados())->assertForbidden();
        $this->put("/admin/acessos/{$alvo->id}", $this->dados())->assertForbidden();
        $this->delete("/admin/acessos/{$alvo->id}")->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Administração');
    }

    public function test_admin_nao_altera_a_si_mesmo_nem_outras_financas(): void
    {
        $deOutro = User::factory()->create(['titular_id' => User::factory()]);

        $this->actingAs($this->titular)->get('/admin/acessos')->assertOk()->assertSee($this->titular->email)->assertDontSee($deOutro->email);

        foreach ([$this->titular, $deOutro->titular, $deOutro] as $alvo) {
            $this->get("/admin/acessos/{$alvo->id}/edit")->assertForbidden();
            $this->put("/admin/acessos/{$alvo->id}", $this->dados())->assertForbidden();
            $this->delete("/admin/acessos/{$alvo->id}")->assertForbidden();
        }

        $this->post('/admin/acessos', $this->dados(['titular_id' => $deOutro->titular_id]));
        $this->assertSame($this->titular->id, User::where('email', 'maria@example.com')->sole()->titular_id);
    }

    public function test_desativar_derruba_a_sessao_e_impede_o_login(): void
    {
        $acesso = $this->acesso();
        $this->post('/login', ['email' => $acesso->email, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();

        $acesso->forceFill(['ativo' => false])->save();
        Auth::forgetGuards();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $acesso->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_nenhuma_tela_concede_a_permissao_de_admin(): void
    {
        $acesso = $this->acesso();

        $this->actingAs($this->titular)->post('/admin/acessos', $this->dados(['admin' => 1]))->assertSessionHasNoErrors();
        $this->put("/admin/acessos/{$acesso->id}", $this->dados(['email' => $acesso->email, 'admin' => 1]))->assertSessionHasNoErrors();
        $this->actingAs($acesso)->patch('/profile', ['name' => 'X', 'email' => $acesso->email, 'admin' => 1]);

        $this->assertTrue(User::where('admin', true)->sole()->is($this->titular));
    }

    public function test_titular_sem_a_marca_de_admin_nao_entra_na_area_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/acessos')->assertForbidden();
    }

    public function test_acesso_nao_troca_a_propria_senha_nem_se_exclui(): void
    {
        Notification::fake();
        $acesso = $this->acesso();

        $this->post('/forgot-password', ['email' => $acesso->email])->assertSessionHasErrors('email');
        Notification::assertNothingSent();

        $this->actingAs($acesso)->get('/profile')->assertOk()->assertDontSee('Alterar senha')->assertDontSee('Excluir cadastro');
        $this->put('/password', ['current_password' => 'password', 'password' => 'senha-nova', 'password_confirmation' => 'senha-nova'])->assertForbidden();
        $this->delete('/profile', ['password' => 'password'])->assertForbidden();
        $this->assertTrue(Hash::check('password', $acesso->fresh()->password));

        $this->actingAs($this->titular)->get('/profile')->assertSee('Alterar senha')->assertSee('Excluir cadastro');
    }

    public function test_edicao_mantem_ou_troca_a_senha_e_a_troca_encerra_a_sessao(): void
    {
        $acesso = $this->acesso();
        $semSenha = ['email' => $acesso->email, 'password' => '', 'password_confirmation' => ''];

        $this->actingAs($this->titular)->get("/admin/acessos/{$acesso->id}/edit")->assertOk();
        $this->put("/admin/acessos/{$acesso->id}", $this->dados($semSenha))->assertSessionHasNoErrors();
        $acesso->refresh();
        $this->assertSame('Maria', $acesso->name);
        $this->assertTrue(Hash::check('password', $acesso->password));

        Auth::forgetGuards();
        $this->flushSession();
        $this->post('/login', ['email' => $acesso->email, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();

        app(AcessoService::class)->atualizar($acesso->fresh(), ['password' => 'senha-nova']);
        Auth::forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['email' => $acesso->email, 'password' => 'senha-nova'])->assertRedirect('/dashboard');
    }

    public function test_excluir_acesso_mantem_os_lancamentos(): void
    {
        Lancamento::factory()->create(['user_id' => $this->titular->id]);
        $acesso = $this->acesso();

        $this->actingAs($this->titular)->delete("/admin/acessos/{$acesso->id}")->assertRedirect();

        $this->assertModelMissing($acesso);
        $this->assertSame(1, Lancamento::count());
    }

    public function test_titular_com_acessos_nao_exclui_o_proprio_cadastro(): void
    {
        $this->acesso();

        $this->actingAs($this->titular)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($this->titular);
        $this->assertAuthenticated();
    }

    public function test_cadastro_publico_fecha_depois_do_primeiro_usuario(): void
    {
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', $this->dados())->assertRedirect('/login');
        $this->assertSame(1, User::count());
    }
}
