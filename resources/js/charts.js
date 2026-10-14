import Chart from 'chart.js/auto';

// Цвета графиков из палитры приложения
const colors = {
    primary: '#2F6FED',
    success: '#12B76A',
    warning: '#F79009',
    danger: '#D92D20',
    muted: '#667085',
    line: '#E4E7EC',
    neutral: '#98A2B3',
};

Chart.defaults.font.family = "'IBM Plex Sans', system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = colors.muted;
Chart.defaults.borderColor = colors.line;
Chart.defaults.plugins.legend.labels.boxWidth = 12;
Chart.defaults.maintainAspectRatio = false;

/**
 * Строит графики для всех элементов <canvas data-chart='{"type": ..., "data": ...}'>.
 * Цвета наборов данных задаются названиями из палитры: "primary", "success" и т. д.
 */
export function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.chart);

        config.data.datasets.forEach((dataset) => {
            const color = Array.isArray(dataset.color)
                ? dataset.color.map((c) => colors[c])
                : colors[dataset.color] ?? colors.primary;
            dataset.backgroundColor ??= color;
            dataset.borderColor ??= color;
            delete dataset.color;
        });

        config.options = {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            ...(config.type === 'doughnut' ? { cutout: '65%' } : {
                scales: {
                    x: { stacked: config.stacked ?? false, grid: { display: false } },
                    y: { stacked: config.stacked ?? false, beginAtZero: true, ticks: { precision: 0 } },
                },
            }),
            ...config.options,
        };

        new Chart(canvas, config);
    });
}
