<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_aponta_para_icones_que_existem_no_tamanho_certo(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach ($manifest['icons'] as $icone) {
            [$largura, $altura] = getimagesize(public_path($icone['src']));
            $this->assertSame($icone['sizes'], "{$largura}x{$altura}");
        }
    }

    public function test_service_worker_e_publico_e_so_lista_arquivos_que_existem(): void
    {
        $resposta = $this->get('/service-worker.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8');

        $this->assertSame([], $resposta->headers->getCookies());
        $this->assertSame(1, preg_match("/const ARQUIVOS = JSON\.parse\('(.+)'\);/", $resposta->getContent(), $partes));

        $arquivos = json_decode(json_decode('"'.$partes[1].'"'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('/offline', array_shift($arquivos));
        $this->assertCount(6, $arquivos);

        foreach ($arquivos as $arquivo) {
            $this->assertFileExists(public_path($arquivo));
        }
    }

    public function test_pagina_offline_nao_traz_dados_de_quem_esta_logado(): void
    {
        $usuario = User::factory()->create(['name' => 'Fulano de Teste']);

        $resposta = $this->actingAs($usuario)->get('/offline')
            ->assertOk()
            ->assertSee('Sem conexão')
            ->assertDontSee('Fulano de Teste');

        $this->assertSame([], $resposta->headers->getCookies());
    }

    public function test_telas_com_e_sem_login_oferecem_a_instalacao(): void
    {
        $this->get('/login')->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee('Instalar aplicativo')
            ->assertSee('Adicionar à Tela de Início');

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee('Instalar aplicativo')
            ->assertSee('Adicionar à Tela de Início');
    }
}
