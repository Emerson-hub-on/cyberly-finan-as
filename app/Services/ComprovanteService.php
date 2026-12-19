<?php

namespace App\Services;

use App\Models\Comprovante;
use App\Models\Lancamento;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ComprovanteService
{
    private const DISCO = 'local';

    private const LADO_MAXIMO = 1920;

    private const QUALIDADE = 80;

    /** Acima disso a imagem é guardada sem compressão, para não estourar a memória do PHP. */
    private const PIXELS_MAXIMOS = 25_000_000;

    private const EXTENSOES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /** @param array<int, UploadedFile> $arquivos já validados pelo Form Request */
    public function anexar(Lancamento $lancamento, array $arquivos): void
    {
        $gravados = [];

        try {
            foreach ($arquivos as $arquivo) {
                $mime = $arquivo->getMimeType();
                $conteudo = $this->comprimir($arquivo, $mime);
                $caminho = sprintf(
                    'comprovantes/%s/%s.%s',
                    $lancamento->data->format('Y/m'),
                    Str::uuid(),
                    self::EXTENSOES[$mime],
                );

                Storage::disk(self::DISCO)->put($caminho, $conteudo);
                $gravados[] = $caminho;

                $lancamento->comprovantes()->create([
                    'caminho' => $caminho,
                    'nome_original' => Str::limit($arquivo->getClientOriginalName(), 250, ''),
                    'mime' => $mime,
                    'tamanho' => strlen($conteudo),
                ]);
            }
        } catch (Throwable $erro) {
            // O banco é desfeito pela transação de quem chamou; os arquivos precisam sair aqui.
            Storage::disk(self::DISCO)->delete($gravados);

            throw $erro;
        }
    }

    public function excluir(Comprovante $comprovante): void
    {
        $comprovante->delete();
        Storage::disk(self::DISCO)->delete($comprovante->caminho);
    }

    private function comprimir(UploadedFile $arquivo, string $mime): string
    {
        $original = $arquivo->getContent();

        if (! str_starts_with($mime, 'image/')) {
            return $original;
        }

        $dimensoes = @getimagesizefromstring($original);

        if (! $dimensoes || $dimensoes[0] * $dimensoes[1] > self::PIXELS_MAXIMOS) {
            return $original;
        }

        $imagem = @imagecreatefromstring($original);

        if (! $imagem) {
            return $original;
        }

        $girou = $mime === 'image/jpeg' && $this->corrigirOrientacao($imagem, $arquivo);
        $reduziu = $this->reduzir($imagem);

        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($imagem, null, self::QUALIDADE),
            'image/webp' => imagewebp($imagem, null, self::QUALIDADE),
            'image/png' => imagepng($imagem, null, 9),
        };
        $comprimida = ob_get_clean();

        return $girou || $reduziu || strlen($comprimida) < strlen($original) ? $comprimida : $original;
    }

    /** A compressão descarta o EXIF; sem isto, fotos de celular ficariam deitadas. */
    private function corrigirOrientacao(GdImage &$imagem, UploadedFile $arquivo): bool
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($arquivo->getRealPath()) : false;
        $angulo = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angulo === 0) {
            return false;
        }

        $imagem = imagerotate($imagem, $angulo, 0);

        return true;
    }

    private function reduzir(GdImage &$imagem): bool
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $escala = self::LADO_MAXIMO / max($largura, $altura);

        if (! imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }

        imagealphablending($imagem, false);
        imagesavealpha($imagem, true);

        if ($escala >= 1) {
            return false;
        }

        $novaLargura = max(1, (int) round($largura * $escala));
        $novaAltura = max(1, (int) round($altura * $escala));
        $reduzida = imagecreatetruecolor($novaLargura, $novaAltura);
        imagealphablending($reduzida, false);
        imagesavealpha($reduzida, true);
        imagecopyresampled($reduzida, $imagem, 0, 0, 0, 0, $novaLargura, $novaAltura, $largura, $altura);
        $imagem = $reduzida;

        return true;
    }
}
