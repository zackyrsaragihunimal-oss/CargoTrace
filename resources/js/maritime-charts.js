import Chart from 'chart.js/auto';

document.querySelectorAll('canvas[data-maritime-chart]').forEach((canvas) => {
    const rawConfig = canvas.dataset.chartConfig;

    if (!rawConfig) {
        return;
    }

    try {
        const config = JSON.parse(rawConfig);

        new Chart(canvas.getContext('2d'), config);
    } catch {
        // Ignore malformed chart configuration to avoid blocking dashboard interaction.
    }
});
