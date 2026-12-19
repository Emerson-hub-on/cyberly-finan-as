<?php

namespace App\Services;

use App\Enums\FormaPagamento;
use App\Enums\OrigemLancamento;
use App\Enums\TipoConta;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\PaginaNfce;
use App\Support\QrCodeNfce;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;
use Throwable;

class NfceService
{
    public function __construct(private LancamentoService $lancamentos) {}

    /**
     * Junta o que está no QR Code com a página da SEFAZ. Alguns estados exigem verificação humana ou
     * bloqueiam servidores; aí a nota volta com 'completa' falso e o usuário preenche o que faltar.
     */
    public function consultar(QrCodeNfce $qr): array
    {
        $pagina = $this->buscarPagina($qr);

        if ($pagina['cancelada'] ?? false) {
            throw ValidationException::withMessages(['codigo' => 'Esta nota foi cancelada na SEFAZ, então não há compra para importar.']);
        }

        return [
            'chave' => $qr->chave,
            'cnpj' => $qr->cnpj(),
            'numero' => $qr->numero(),
            'uf' => $qr->uf(),
            'mes' => $qr->mes(),
            'endereco' => $qr->endereco(),
            'completa' => $pagina !== null,
            'emitente' => $pagina['emitente'] ?? null,
            'data' => $pagina['data'] ?? $qr->data,
            'valor' => $pagina['valor'] ?? $qr->valor,
            'forma_pagamento' => $pagina['forma_pagamento'] ?? null,
            'itens' => $pagina['itens'] ?? [],
        ];
    }

    public function jaImportada(User $titular, string $chave): ?Lancamento
    {
        return $titular->lancamentos()->where('id_externo', $chave)->first();
    }

    /** Lançamento ainda não salvo, para preencher o formulário. Repete as escolhas da última compra na mesma loja. */
    public function sugerir(User $titular, array $nota): Lancamento
    {
        $anterior = $titular->lancamentos()
            ->where('id_externo', 'like', '______'.$nota['cnpj'].'%')
            ->latest('data')->latest('id')
            ->first();

        $forma = FormaPagamento::tryFrom($nota['forma_pagamento'] ?? '') ?? $anterior?->forma_pagamento;
        $contas = $forma === null ? collect() : $titular->contas()->where('ativo', true)->where('tipo', match ($forma) {
            FormaPagamento::Credito => TipoConta::Cartao,
            FormaPagamento::Dinheiro => TipoConta::Carteira,
            default => TipoConta::Corrente,
        })->pluck('id');

        return new Lancamento([
            'tipo' => TipoLancamento::Saida,
            'valor' => $nota['valor'],
            'data' => $nota['data'],
            'descricao' => $anterior->descricao ?? $nota['emitente'],
            'categoria_id' => $anterior?->categoria_id,
            'forma_pagamento' => $forma,
            'conta_id' => $contas->contains($anterior?->conta_id) ? $anterior->conta_id : ($contas->count() === 1 ? $contas->first() : null),
        ]);
    }

    public function importar(User $titular, array $nota, array $dados, array $arquivos = []): Lancamento
    {
        return DB::transaction(function () use ($titular, $nota, $dados, $arquivos) {
            // Um toque duplo ou dois celulares ao mesmo tempo não podem gravar a mesma nota duas vezes.
            User::whereKey($titular->id)->lockForUpdate()->first();

            if ($this->jaImportada($titular, $nota['chave'])) {
                throw ValidationException::withMessages(['nfce' => 'Esta nota já foi importada.']);
            }

            // Compra excluída libera a nota para ser importada de novo.
            $titular->lancamentos()->onlyTrashed()->where('id_externo', $nota['chave'])->update(['id_externo' => null]);

            $lancamento = $this->lancamentos->criar($titular, [
                ...$dados,
                'origem' => OrigemLancamento::Importado,
                'id_externo' => $nota['chave'],
            ], $arquivos);
            $lancamento->itens()->createMany($nota['itens']);

            return $lancamento;
        });
    }

    private function buscarPagina(QrCodeNfce $qr): ?array
    {
        $destino = null;
        $motivo = 'página sem os dados da nota';

        try {
            $resposta = Http::connectTimeout(5)->timeout(15)
                ->withUserAgent('Mozilla/5.0 (compatible; LeitorNfce/1.0)')
                ->withOptions([
                    'cookies' => new CookieJar,
                    'allow_redirects' => [
                        'max' => 5,
                        'on_redirect' => function (RequestInterface $pedido, ResponseInterface $resposta, UriInterface $novo) use (&$destino) {
                            $destino = $novo->getHost();
                            throw_unless(str_ends_with($destino, '.gov.br'), RuntimeException::class, 'redirecionou para fora do governo');
                        },
                    ],
                ])
                ->get($qr->endereco());

            if ($resposta->successful() && $pagina = PaginaNfce::ler($resposta->body(), $qr)) {
                return $pagina;
            }

            $motivo = $resposta->successful() ? $motivo : 'resposta '.$resposta->status();
        } catch (Throwable $erro) {
            $motivo = $erro::class;
        }

        // Sem a chave nem a mensagem do erro, que traz o endereço com ela.
        Log::info('NFC-e sem leitura automática.', ['uf' => $qr->uf(), 'destino' => $destino, 'motivo' => $motivo]);

        return null;
    }
}
