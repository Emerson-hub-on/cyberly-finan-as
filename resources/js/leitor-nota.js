const temChave = (texto) => /\d{6}[A-Z0-9]{12}\d{26}/.test(texto);

// Leitura do QR Code da nota pela câmera ou por uma foto. O leitor só é baixado quando é usado.
export default () => {
    const carregarLeitor = () => import('./leitor-qr');
    let fluxo = null; // fora do Alpine: o vídeo não aceita a câmera embrulhada por ele

    return {
        camera: false,
        enviando: false,
        erro: '',

        async abrir() {
            this.erro = '';

            if (!navigator.mediaDevices?.getUserMedia) {
                this.erro = 'Este navegador não libera a câmera. Use uma foto do QR Code ou digite a chave.';

                return;
            }

            this.camera = true;

            try {
                const [leitor] = await Promise.all([
                    carregarLeitor(),
                    navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    }).then((aberto) => (fluxo = aberto)),
                ]);

                if (!this.camera) {
                    this.fechar();

                    return;
                }

                this.$refs.video.srcObject = fluxo;
                await this.$refs.video.play();
                await this.procurar(leitor);
            } catch (falha) {
                if (this.camera) {
                    this.erro = falha.name === 'NotAllowedError'
                        ? 'A câmera está bloqueada para este site. Libere nas configurações do navegador ou use uma foto do QR Code.'
                        : 'Não consegui abrir a câmera. Use uma foto do QR Code ou digite a chave.';
                }

                this.fechar();
            }
        },

        async procurar(leitor) {
            const video = this.$refs.video;
            const tela = document.createElement('canvas');
            const pincel = tela.getContext('2d', { willReadFrequently: true });

            while (this.camera) {
                // O mesmo quadrado do meio que aparece na tela.
                const lado = Math.min(video.videoWidth, video.videoHeight);

                if (lado > 0) {
                    tela.width = lado;
                    tela.height = lado;
                    pincel.drawImage(video, (video.videoWidth - lado) / 2, (video.videoHeight - lado) / 2, lado, lado, 0, 0, lado, lado);

                    const texto = await leitor.lerQrCode(pincel.getImageData(0, 0, lado, lado));

                    if (this.camera && texto) {
                        if (temChave(texto)) {
                            navigator.vibrate?.(100);
                            this.enviar(texto);

                            return;
                        }

                        this.erro = 'Este QR Code não é de uma nota fiscal. Procure o que fica no fim do cupom.';
                    }
                }

                await new Promise((seguir) => setTimeout(seguir, 100));
            }
        },

        async lerFoto(campo) {
            const foto = campo.files[0];

            if (!foto) {
                return;
            }

            this.erro = '';

            try {
                const texto = await (await carregarLeitor()).lerQrCode(foto);

                if (texto && temChave(texto)) {
                    this.enviar(texto);
                } else {
                    this.erro = 'Não encontrei o QR Code da nota nesta foto. Tente mais de perto, com boa luz e sem dobras no papel.';
                }
            } catch {
                this.erro = 'Não consegui ler esta foto. Tente outra ou digite a chave.';
            } finally {
                campo.value = '';
            }
        },

        enviar(texto) {
            this.fechar();
            this.erro = '';
            this.$refs.codigo.value = texto;
            this.$refs.formulario.requestSubmit();
        },

        fechar() {
            this.camera = false;
            fluxo?.getTracks().forEach((faixa) => faixa.stop());
            fluxo = null;
        },
    };
};
