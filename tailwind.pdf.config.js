import principal from './tailwind.config.js';

// Compilação do Tailwind só para o PDF: o DomPDF não entende as variáveis CSS que o
// Tailwind usa para opacidade, então as cores saem em hexadecimal puro.
/** @type {import('tailwindcss').Config} */
export default {
    presets: [principal],
    content: ['./resources/views/relatorios/pdf.blade.php', './app/Support/FatiasDeGasto.php'],
    corePlugins: {
        backgroundOpacity: false,
        borderOpacity: false,
        textOpacity: false,
    },
    theme: {
        extend: {
            fontFamily: {
                // Fonte padrão de todo leitor de PDF: não precisa ir embutida no arquivo.
                sans: ['Helvetica'],
            },
        },
    },
};
