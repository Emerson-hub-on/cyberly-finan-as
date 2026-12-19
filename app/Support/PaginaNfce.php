<?php

namespace App\Support;

use App\Enums\FormaPagamento;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Lê a página de consulta da SEFAZ: o modelo nacional, usado pela maioria dos estados, e o de Minas Gerais.
 * Os dados do consumidor (CPF, nome) que aparecem na página nunca são lidos.
 */
class PaginaNfce
{
    private DOMXPath $xpath;

    private function __construct(string $html)
    {
        if (! mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
        }

        $documento = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        // O texto já está em UTF-8; a declaração da página não pode mandar converter de novo.
        $documento->loadHTML('<?xml encoding="UTF-8">'.preg_replace('/<meta[^>]+charset[^>]*>/i', '', $html), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $this->xpath = new DOMXPath($documento);
    }

    /**
     * Nulo quando a página não traz a nota pedida.
     *
     * @return ?array{cancelada: bool, emitente: ?string, data: ?string, valor: string, forma_pagamento: ?string, itens: array}
     */
    public static function ler(string $html, QrCodeNfce $qr): ?array
    {
        if (trim($html) === '') {
            return null;
        }

        $pagina = new self($html);
        $chave = preg_replace('/[^A-Z0-9]/', '', $pagina->texto('//*['.self::classe('chave').']'));
        $itens = $pagina->itensNacional() ?: $pagina->itensMinas();
        $valor = $pagina->valor();

        if (! $itens || $valor === null || ($chave !== '' && $chave !== $qr->chave)) {
            return null;
        }

        return [
            'cancelada' => $pagina->xpath->query('//*[@id="hdfNotaCancelada" or @id="hdfNotaDenegada"]')->length > 0,
            'emitente' => Str::limit($pagina->texto('//*['.self::classe('txtTopo').'] | //th['.self::classe('text-uppercase').']'), 200, '') ?: null,
            'data' => $pagina->data($qr->mes()),
            'valor' => $valor,
            'forma_pagamento' => $pagina->formaPagamento()?->value,
            'itens' => $itens,
        ];
    }

    private function itensNacional(): array
    {
        return $this->itens('//tr[.//span['.self::classe('txtTit').'] and .//span['.self::classe('valor').']]', fn (DOMElement $linha) => [
            $this->texto('.//span['.self::classe('txtTit').']', $linha),
            $this->texto('.//*['.self::classe('Rqtd').']', $linha),
            $this->texto('.//*['.self::classe('RUN').']', $linha),
            $this->texto('.//span['.self::classe('valor').']', $linha),
        ]);
    }

    private function itensMinas(): array
    {
        return $this->itens('//*[@id="myTable"]//tr[td[4]]', fn (DOMElement $linha) => [
            $this->texto('td[1]/*[1]', $linha),
            $this->texto('td[2]', $linha),
            $this->texto('td[3]', $linha),
            $this->texto('td[4]', $linha),
        ]);
    }

    private function itens(string $linhas, callable $campos): array
    {
        $itens = [];

        foreach ($this->xpath->query($linhas) as $linha) {
            [$descricao, $quantidade, $unidade, $valor] = $campos($linha);

            if ($descricao !== '' && ($valor = self::numero($valor)) !== null) {
                $itens[] = [
                    'descricao' => Str::limit($descricao, 250, ''),
                    'quantidade' => self::numero($quantidade, 4),
                    'unidade' => Str::limit(trim(Str::afterLast($unidade, ':')), 10, '') ?: null,
                    'valor' => $valor,
                ];
            }
        }

        return $itens;
    }

    /** O que foi pago de fato: já com os descontos. */
    private function valor(): ?string
    {
        $linhas = $this->totais();
        $achar = fn (string $inicio) => self::numero($linhas->first(fn (array $l) => str_starts_with($l[0], $inicio))[1] ?? '');

        if (($aPagar = $achar('valor a pagar')) !== null) {
            return $aPagar;
        }

        $total = $achar('valor total');

        return $total === null ? null : Dinheiro::deCentavos(Dinheiro::paraCentavos($total) - Dinheiro::paraCentavos($achar('desconto') ?? '0.00'));
    }

    /** Nula quando foi usada mais de uma forma ou uma que o sistema não tem, como vale-alimentação. */
    private function formaPagamento(): ?FormaPagamento
    {
        $formas = collect($this->xpath->query('//label['.self::classe('tx').']'))
            ->map(fn (DOMNode $rotulo) => self::limpar($rotulo->textContent))
            ->merge($this->totais()->filter(fn (array $l) => str_starts_with($l[0], 'forma de pagamento'))->pluck(1))
            ->map(fn (string $rotulo) => Str::lower(Str::ascii($rotulo)))
            ->reject(fn (string $rotulo) => $rotulo === '' || str_contains($rotulo, 'valor pago') || str_contains($rotulo, 'troco'))
            ->map(fn (string $rotulo) => match (true) {
                str_contains($rotulo, 'dinheiro') => FormaPagamento::Dinheiro,
                str_contains($rotulo, 'pix') || str_contains($rotulo, 'instantaneo') => FormaPagamento::Pix,
                str_contains($rotulo, 'cartao') && str_contains($rotulo, 'debito') => FormaPagamento::Debito,
                str_contains($rotulo, 'cartao') && str_contains($rotulo, 'credito') => FormaPagamento::Credito,
                default => null,
            })
            ->uniqueStrict();

        return $formas->count() === 1 ? $formas->first() : null;
    }

    private function data(string $mes): ?string
    {
        preg_match('/Emissão.{0,120}?(\d{2})\/(\d{2})\/(\d{4})/u', $this->texto('//body'), $partes);
        $data = $partes ? "{$partes[3]}-{$partes[2]}-{$partes[1]}" : '';

        return str_starts_with($data, $mes) ? $data : null;
    }

    /** Linhas "rótulo, valor" do fim da nota, com o rótulo em minúsculas. */
    private function totais(): Collection
    {
        return collect($this->xpath->query('//*[@id="totalNota"]//*[label] | //div['.self::classe('row').'][count(.//strong) = 2]'))
            ->map(fn (DOMElement $linha) => [
                Str::lower($this->texto('.//label | (.//strong)[1]', $linha)),
                $this->texto('.//span['.self::classe('totalNumb').'] | (.//strong)[2]', $linha),
            ]);
    }

    private function texto(string $consulta, ?DOMNode $dentro = null): string
    {
        return self::limpar($this->xpath->query($consulta, $dentro)->item(0)?->textContent ?? '');
    }

    private static function limpar(string $texto): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $texto));
    }

    private static function classe(string $classe): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' $classe ')";
    }

    /** "Qtde.: 1.234,5" → "1234.5000". Sem vírgula, o ponto é a casa decimal, como em Minas. */
    private static function numero(string $texto, int $casas = 2): ?string
    {
        if (! preg_match('/(\d[\d.]*(?:,\d+)?)\D*$/', $texto, $achado)) {
            return null;
        }

        $numero = str_contains($achado[1], ',') ? str_replace(['.', ','], ['', '.'], $achado[1]) : $achado[1];

        return is_numeric($numero) && $numero < 100_000_000 ? number_format((float) $numero, $casas, '.', '') : null;
    }
}
