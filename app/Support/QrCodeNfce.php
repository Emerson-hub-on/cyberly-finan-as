<?php

namespace App\Support;

use DomainException;
use Illuminate\Support\Carbon;

/**
 * O que dá para saber só com o QR Code (ou a chave) de uma NFC-e, sem consultar a SEFAZ.
 * Data completa e valor só vêm no código das notas emitidas em contingência.
 */
final readonly class QrCodeNfce
{
    private const CHAVE = '\d{6}[A-Z0-9]{12}\d{26}'; // o CNPJ pode ter letras desde 2026

    private function __construct(
        public string $chave,
        public string $complemento,
        public ?string $data,
        public ?string $valor,
    ) {}

    /** @throws DomainException com a explicação para o usuário */
    public static function ler(string $texto): self
    {
        $texto = rawurldecode(trim($texto));

        if (! str_contains($texto, '/') && ! str_contains($texto, '|')) {
            $texto = strtoupper(preg_replace('/[\s.\-]+/', '', $texto)); // chave digitada como está no papel
        }

        // Aceita a chave em qualquer posição, porque cada sistema de loja monta o endereço de um jeito.
        preg_match_all('/(?=('.self::CHAVE.'))/', $texto, $achadas, PREG_OFFSET_CAPTURE);
        $achada = collect($achadas[1])->first(fn (array $achada) => self::digitoConfere($achada[0]));

        if (! $achada) {
            throw new DomainException('Não encontrei a chave de uma nota fiscal aí. Confira se é o QR Code do cupom ou se os 44 números estão certos.');
        }

        [$chave, $posicao] = $achada;

        if (substr($chave, 20, 2) !== '65' || ! isset(config('nfce.consultas')[substr($chave, 0, 2)])) {
            throw new DomainException('Esta nota não é uma NFC-e, o cupom de compras de consumidor. Cadastre a compra como um lançamento comum.');
        }

        preg_match('/^[A-Za-z0-9|.+\/=:\-]*/', substr($texto, $posicao + 44), $resto);
        $partes = explode('|', $resto[0]);

        if (($partes[2] ?? null) === '2') {
            throw new DomainException('Esta nota é de teste, sem valor fiscal.');
        }

        // Contingência: chave|versão|ambiente|dia|valor|...
        $temValor = preg_match('/^\d{1,10}\.\d{2}$/', $partes[4] ?? '') === 1;
        $data = $temValor ? sprintf('20%s-%s-%02d', substr($chave, 2, 2), substr($chave, 4, 2), (int) $partes[3]) : null;

        return new self(
            $chave,
            $resto[0] ?: '|3|1',
            $data && Carbon::canBeCreatedFromFormat($data, 'Y-m-d') ? $data : null,
            $temValor ? $partes[4] : null,
        );
    }

    public function cnpj(): string
    {
        return substr($this->chave, 6, 14);
    }

    public function numero(): int
    {
        return (int) substr($this->chave, 25, 9);
    }

    public function uf(): string
    {
        return config('nfce.consultas')[substr($this->chave, 0, 2)][0];
    }

    /** "2026-12" */
    public function mes(): string
    {
        return '20'.substr($this->chave, 2, 2).'-'.substr($this->chave, 4, 2);
    }

    public function endereco(): string
    {
        return config('nfce.consultas')[substr($this->chave, 0, 2)][1].'?p='.rawurlencode($this->chave.$this->complemento);
    }

    private static function digitoConfere(string $chave): bool
    {
        $mes = (int) substr($chave, 4, 2);
        $soma = 0;

        foreach (str_split(strrev(substr($chave, 0, 43))) as $i => $caractere) {
            $soma += (ord($caractere) - 48) * ($i % 8 + 2);
        }

        $resto = $soma % 11;

        return $mes >= 1 && $mes <= 12 && (int) $chave[43] === ($resto < 2 ? 0 : 11 - $resto);
    }
}
