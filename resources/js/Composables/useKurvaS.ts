import { computed, type Ref } from 'vue';
import {
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
    type ChartData,
    type ChartOptions,
} from 'chart.js';
import type { KurvaSPointItem } from '@/types/sekata';

Chart.register(CategoryScale, LinearScale, PointElement, LineElement, Filler, Tooltip, Legend);

const TARGET_COLOR = '#D97706';
const AKTUAL_COLOR = '#9F1239';

function toNumberOrNull(value: string | null): number | null {
    if (value === null || value === '') {
        return null;
    }

    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : null;
}

export function useKurvaS(
    points: Ref<KurvaSPointItem[] | null | undefined>,
    isDark: Ref<boolean>,
) {
    const chartData = computed<ChartData<'line'>>(() => {
        const rows = points.value ?? [];

        return {
            labels: rows.map((point) => point.label),
            datasets: [
                {
                    label: 'Target RPD Kumulatif',
                    data: rows.map((point) => toNumberOrNull(point.target_rpd)),
                    borderColor: TARGET_COLOR,
                    backgroundColor: 'rgba(217, 119, 6, 0.08)',
                    borderDash: [5, 5],
                    borderWidth: 2,
                    pointRadius: 2.5,
                    pointHoverRadius: 4,
                    pointBackgroundColor: TARGET_COLOR,
                    tension: 0.25,
                    fill: false,
                    spanGaps: false,
                },
                {
                    label: 'Realisasi Aktual SP2D',
                    data: rows.map((point) => toNumberOrNull(point.aktual_serapan)),
                    borderColor: AKTUAL_COLOR,
                    backgroundColor: 'rgba(159, 18, 57, 0.10)',
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: AKTUAL_COLOR,
                    tension: 0.25,
                    fill: true,
                    spanGaps: false,
                },
            ],
        };
    });

    const chartOptions = computed<ChartOptions<'line'>>(() => {
        const dark = isDark.value;
        const gridColor = dark ? '#1E293B' : '#E2E8F0';
        const tickColor = dark ? '#94A3B8' : '#475569';
        const labelColor = dark ? '#E2E8F0' : '#334155';

        return {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            animation: {
                duration: 350,
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: labelColor,
                        boxWidth: 14,
                        boxHeight: 2,
                        usePointStyle: true,
                        pointStyle: 'line',
                        font: {
                            family: "'IBM Plex Sans', sans-serif",
                            size: 11,
                        },
                    },
                },
                tooltip: {
                    backgroundColor: dark ? '#0F172A' : '#0F172A',
                    titleFont: {
                        family: "'IBM Plex Sans', sans-serif",
                    },
                    bodyFont: {
                        family: "'IBM Plex Mono', monospace",
                    },
                    callbacks: {
                        label: (context) => {
                            const value = context.parsed.y;

                            if (value === null || Number.isNaN(value)) {
                                return `${context.dataset.label}: belum tersedia`;
                            }

                            return `${context.dataset.label}: ${value.toFixed(2)}%`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        color: gridColor,
                        drawTicks: false,
                    },
                    border: {
                        color: gridColor,
                    },
                    ticks: {
                        color: tickColor,
                        font: {
                            family: "'IBM Plex Sans', sans-serif",
                            size: 11,
                        },
                    },
                },
                y: {
                    min: 0,
                    max: 100,
                    grid: {
                        color: gridColor,
                    },
                    border: {
                        color: gridColor,
                    },
                    ticks: {
                        color: tickColor,
                        stepSize: 20,
                        callback: (value) => `${value}%`,
                        font: {
                            family: "'IBM Plex Mono', monospace",
                            size: 11,
                        },
                    },
                },
            },
        };
    });

    return {
        chartData,
        chartOptions,
    };
}
