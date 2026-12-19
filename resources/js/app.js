import Alpine from 'alpinejs';
import leitorNota from './leitor-nota';

window.Alpine = Alpine;

// $reais('123456') → '1.234,56'
Alpine.magic('reais', () => (texto, permiteNegativo = false) => {
    const centavos = texto.replace(/\D/g, '').replace(/^0+/, '').slice(0, 12);
    const sinal = permiteNegativo && texto.trim().startsWith('-') ? '-' : '';

    if (centavos === '') {
        return sinal;
    }

    const completo = centavos.padStart(3, '0');
    const inteiro = completo.slice(0, -2).replace(/\B(?=(\d{3})+$)/g, '.');

    return `${sinal}${inteiro},${completo.slice(-2)}`;
});

// Chart.js só é baixado nas páginas que têm gráfico.
Alpine.data('grafico', (tipo, dados) => ({
    async init() {
        const graficos = await import('./graficos');
        graficos[tipo](this.$refs.canvas, dados);
    },
}));

Alpine.data('leitorNota', leitorNota);

// Android e computador avisam quando dá para instalar; o iPhone não avisa e só instala pelo menu Compartilhar.
Alpine.store('instalar', {
    convite: null,
    iphone: /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
    aberto: navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches,

    get disponivel() {
        return !this.aberto && (this.iphone || this.convite !== null);
    },

    acionar() {
        if (this.iphone) {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'instalar-iphone' }));

            return;
        }

        // Cada convite do navegador só pode ser usado uma vez.
        this.convite.prompt();
        this.convite = null;
    },
});

window.addEventListener('beforeinstallprompt', (evento) => {
    evento.preventDefault();
    Alpine.store('instalar').convite = evento;
});

// Sem internet, segura o envio para não perder o que já foi digitado.
window.addEventListener('submit', (evento) => {
    if (!navigator.onLine) {
        evento.preventDefault();
        evento.stopImmediatePropagation();
        alert('Você está sem internet. Nada foi enviado: espere a conexão voltar e tente de novo.');
    }
}, true);

if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js'));
}

Alpine.start();
