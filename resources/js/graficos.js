import { ArcElement, CategoryScale, Chart, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(ArcElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const MARINHO = '#10284A';
const GRADE = '#e2e8f0';
const TEXTO = '#64748b';

const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const reaisCurto = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', notation: 'compact', maximumFractionDigits: 1 });

Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = TEXTO;
Chart.defaults.animation = false;
Chart.defaults.maintainAspectRatio = false;
Object.assign(Chart.defaults.plugins.tooltip, { backgroundColor: MARINHO, padding: 10, cornerRadius: 8, displayColors: false, titleFont: { size: 14 }, bodyFont: { size: 12 } });

// Linha vertical que acompanha o ponteiro
const mira = {
    id: 'mira',
    beforeDatasetsDraw(grafico) {
        const ponto = grafico.tooltip?.getActiveElements()[0]?.element;

        if (! ponto) {
            return;
        }

        const { ctx, chartArea } = grafico;
        ctx.save();
        ctx.strokeStyle = '#94a3b8';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(ponto.x, chartArea.top);
        ctx.lineTo(ponto.x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

export function rosca(canvas, fatias) {
    return new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: fatias.map(fatia => fatia.nome),
            datasets: [{
                data: fatias.map(fatia => Number(fatia.valor)),
                backgroundColor: fatias.map(fatia => fatia.hex),
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 6,
            }],
        },
        options: {
            cutout: '68%',
            layout: { padding: 6 },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: ([item]) => reais.format(item.parsed),
                        label: item => [item.label, `${fatias[item.dataIndex].percentual.toLocaleString('pt-BR')}% dos gastos`],
                    },
                },
            },
        },
    });
}

export function linha(canvas, pontos) {
    const ultimo = pontos.length - 1;

    return new Chart(canvas, {
        type: 'line',
        plugins: [mira],
        data: {
            labels: pontos.map(ponto => ponto.dia.split('-').reverse().slice(0, 2).join('/')),
            datasets: [{
                data: pontos.map(ponto => Number(ponto.saldo)),
                borderColor: MARINHO,
                backgroundColor: 'rgba(16, 40, 74, 0.1)',
                borderWidth: 2,
                borderJoinStyle: 'round',
                fill: 'origin',
                pointBackgroundColor: MARINHO,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: contexto => contexto.dataIndex === ultimo ? 5 : 0,
                pointHoverRadius: 5,
            }],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 8, right: 8 } },
            scales: {
                x: { grid: { display: false }, border: { color: GRADE }, ticks: { maxRotation: 0, autoSkipPadding: 20 } },
                y: {
                    border: { display: false },
                    grid: { color: contexto => contexto.tick.value === 0 ? '#94a3b8' : GRADE },
                    ticks: { maxTicksLimit: 6, callback: valor => reaisCurto.format(valor) },
                },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: ([item]) => reais.format(item.parsed.y),
                        label: item => `Saldo acumulado até ${item.label}`,
                    },
                },
            },
        },
    });
}
