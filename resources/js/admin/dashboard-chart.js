/**
 * chart.js is only ever dynamically imported when #admin-sales-chart
 * actually exists on the page - same reasoning as media.js's FilePond
 * import (CLAUDE.md §13's GSAP/Lenis dynamic-import rule). It must be
 * imported from inside a bundled JS module, not a raw inline
 * <script type="module"> in Blade - the bare specifier 'chart.js/auto'
 * only resolves through Vite's dependency graph; the browser parses an
 * inline module tag directly with no bundler involved, so it throws
 * "Failed to resolve module specifier" there.
 */
function init() {
    const canvas = document.getElementById('admin-sales-chart');
    if (!canvas) return;

    import('chart.js/auto').then(({ default: Chart }) => {
        // Canvas 2D can't resolve CSS custom properties itself
        // (var(--color-primary) means nothing to strokeStyle) - the
        // computed value has to be read out as a real color string first.
        const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();

        // Chart data is real piasters straight from the database
        // (DashboardController::salesChart(), Batch 3.6-B) - never a
        // float in PHP (CLAUDE.md §3). moneyLabels is the one place
        // that IS money() output, rendered server-side per data point -
        // used verbatim for the tooltip below, not reimplemented here.
        const moneyLabels = JSON.parse(canvas.dataset.chartMoneyLabels);

        // Chart.js generates its own round-number y-axis ticks that
        // don't line up with the 7 known data points, so money() can't
        // pre-format these - this mirrors Money::format()'s Arabic
        // branch (intdiv + zero-padded remainder, no float) for
        // display only, never fed back into any stored/computed value.
        const formatMinorAsEgp = (minor) => {
            const major = Math.trunc(minor / 100);
            const fraction = String(Math.abs(minor) % 100).padStart(2, '0');

            return `${major}.${fraction} ج.م`;
        };

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: JSON.parse(canvas.dataset.chartLabels),
                datasets: [{
                    data: JSON.parse(canvas.dataset.chartValues),
                    borderColor: primaryColor,
                    tension: 0.35,
                    fill: false,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => moneyLabels[context.dataIndex],
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: formatMinorAsEgp,
                        },
                    },
                },
            },
        });
    });
}

export default { init };
