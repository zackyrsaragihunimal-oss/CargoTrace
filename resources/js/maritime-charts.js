import Chart from 'chart.js/auto';

function initMaritimeCharts() {
    document.querySelectorAll('canvas[data-maritime-chart]').forEach((canvas) => {
        if (canvas.dataset.chartInitialized === 'true') {
            return;
        }

        const rawConfig = canvas.dataset.chartConfig;
        if (!rawConfig) {
            return;
        }

        try {
            const config = JSON.parse(rawConfig);
            const ctx = canvas.getContext('2d');
            if (!ctx) {
                return;
            }
            new Chart(ctx, config);
            canvas.dataset.chartInitialized = 'true';
        } catch {
            // Keep UI interactive if chart config cannot be rendered.
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMaritimeCharts, { once: true });
} else {
    initMaritimeCharts();
}
