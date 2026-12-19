import { prepareZXingModule, readBarcodes } from 'zxing-wasm/reader';
import arquivoDoLeitor from 'zxing-wasm/reader/zxing_reader.wasm?url';

// Servido pelo próprio site; o padrão da biblioteca seria baixar de um CDN.
prepareZXingModule({
    overrides: {
        locateFile: (arquivo, pasta) => (arquivo.endsWith('.wasm') ? arquivoDoLeitor : pasta + arquivo),
    },
});

/** Aceita um quadro da câmera (ImageData) ou uma foto (File). Devolve o texto ou null. */
export async function lerQrCode(imagem) {
    const [codigo] = await readBarcodes(imagem, { formats: ['QRCode'], maxNumberOfSymbols: 1, tryHarder: true });

    return codigo?.isValid ? codigo.text : null;
}
