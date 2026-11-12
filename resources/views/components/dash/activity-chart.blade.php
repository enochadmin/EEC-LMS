@props(['id', 'series', 'height' => 'h-[300px]'])

@php
    $primaryTotal = array_sum($series['primary']);
    $secondaryTotal = array_sum($series['secondary']);
@endphp

<div class="custom-scrollbar mt-6 max-w-full overflow-x-auto">
    <div class="{{ $height }} w-full">
        <canvas id="{{ $id }}" role="img" aria-label="{{ $series['primary_label'] }} {{ __('and') }} {{ $series['secondary_label'] }} {{ __('per month') }}"></canvas>
    </div>
</div>

<div class="mt-5 grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2 sm:gap-6">
    <div>
        <p class="flex items-center gap-2 text-theme-xs text-gray-500">
            <span class="inline-block h-2.5 w-2.5 rounded-full bg-brand-600"></span>
            {{ $series['primary_label'] }}
        </p>
        <p class="mt-1 text-base font-semibold text-gray-800">{{ number_format($primaryTotal) }}</p>
    </div>
    <div>
        <p class="flex items-center gap-2 text-theme-xs text-gray-500">
            <span class="inline-block h-2.5 w-2.5 rounded-full bg-brand-300"></span>
            {{ $series['secondary_label'] }}
        </p>
        <p class="mt-1 text-base font-semibold text-gray-800">{{ number_format($secondaryTotal) }}</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var series = @json($series);
        var canvas = document.getElementById('{{ $id }}');
        var fullRange = series.labels.length;

        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        Chart.defaults.font.family = "'Figtree', ui-sans-serif, system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#667085';

        var isDark = document.documentElement.classList.contains('dark');
        var gridColor = isDark ? '#1f2937' : '#f2f4f7';

        function gradient(ctx, area, from, to) {
            var fill = ctx.createLinearGradient(0, area.top, 0, area.bottom);
            fill.addColorStop(0, from);
            fill.addColorStop(1, to);

            return fill;
        }

        function area(colorFrom, colorTo, line) {
            return function (context) {
                var chartArea = context.chart.chartArea;

                if (!chartArea) {
                    return colorFrom;
                }

                return gradient(context.chart.ctx, chartArea, colorFrom, colorTo);
            };
        }

        var chart = new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: series.labels.slice(-fullRange),
                datasets: [
                    {
                        label: series.primary_label,
                        data: series.primary.slice(-fullRange),
                        borderColor: '#087c86',
                        backgroundColor: area('rgba(8, 124, 134, 0.28)', 'rgba(8, 124, 134, 0)', '#087c86'),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        pointHoverBackgroundColor: '#ffffff',
                        pointHoverBorderColor: '#087c86',
                        pointHoverBorderWidth: 2
                    },
                    {
                        label: series.secondary_label,
                        data: series.secondary.slice(-fullRange),
                        borderColor: '#75c4ca',
                        backgroundColor: area('rgba(117, 196, 202, 0.26)', 'rgba(117, 196, 202, 0)', '#75c4ca'),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        pointHoverBackgroundColor: '#ffffff',
                        pointHoverBorderColor: '#75c4ca',
                        pointHoverBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { right: 10, top: 4 } },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#101828',
                        padding: 12,
                        cornerRadius: 8,
                        boxPadding: 4,
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 12 },
                        callbacks: {
                            title: function (items) {
                                return (items[0].chart.$periods || [])[items[0].dataIndex] || items[0].label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#667085' }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: gridColor, drawTicks: false },
                        ticks: { precision: 0, maxTicksLimit: 5, color: '#667085', padding: 8 }
                    }
                }
            }
        });

        chart.$periods = series.periods.slice(-fullRange);
        window['chart_{{ $id }}'] = chart;

        window['range_{{ $id }}'] = function (range) {
            var active = window['chart_{{ $id }}'];

            if (!active) {
                return;
            }

            active.data.labels = series.labels.slice(-range);
            active.data.datasets[0].data = series.primary.slice(-range);
            active.data.datasets[1].data = series.secondary.slice(-range);
            active.$periods = series.periods.slice(-range);
            active.update();
        };
    });
</script>