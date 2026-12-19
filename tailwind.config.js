import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Cores das categorias
        './app/Models/Categoria.php',
        // Cores da rosca do relatório
        './app/Support/FatiasDeGasto.php',
    ],

    theme: {
        extend: {
            colors: {
                // Mesmo azul-marinho do pdv-fiscal
                marinho: {
                    DEFAULT: '#10284A',
                    claro: '#163A68',
                    destaque: '#163F86',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
