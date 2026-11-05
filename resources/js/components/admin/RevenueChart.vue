<script setup>
import { formatDate } from '@/composables/useFormat';
import {
    CategoryScale,
    Chart as ChartJS,
    Filler,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';
import { useAppearance } from '@/composables/useAppearance';
import { useCurrency } from '@/composables/useCurrency';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Filler,
    Tooltip,
);

const props = defineProps({
    points: { type: Array, required: true },
});

const { formatCurrency } = useCurrency();
const { resolvedAppearance } = useAppearance();

const shortDate = (date) =>
    formatDate(`${date}T00:00:00`, { month: 'short', day: 'numeric' });

const data = computed(() => ({
    labels: props.points.map((p) => p.date),
    datasets: [
        {
            label: 'Revenue',
            data: props.points.map((p) => p.total),
            borderColor: '#7c3aed',
            borderWidth: 2,
            tension: 0.35,
            fill: true,
            backgroundColor: (ctx) => {
                const { chart } = ctx;
                const area = chart.chartArea;

                if (!area) {
                    return 'rgba(124, 58, 237, 0.12)';
                }

                const gradient = chart.ctx.createLinearGradient(
                    0,
                    area.top,
                    0,
                    area.bottom,
                );
                gradient.addColorStop(0, 'rgba(124, 58, 237, 0.25)');
                gradient.addColorStop(1, 'rgba(124, 58, 237, 0)');

                return gradient;
            },
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBackgroundColor: '#7c3aed',
            pointHoverBorderColor: '#ffffff',
            pointHoverBorderWidth: 2,
        },
    ],
}));

const options = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                title: (items) =>
                    shortDate(props.points[items[0].dataIndex].date),
                label: (item) => formatCurrency(item.parsed.y ?? 0),
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            border: { display: false },
            ticks: {
                maxTicksLimit: 6,
                maxRotation: 0,
                color: '#6b7280',
                callback: (_value, index) =>
                    shortDate(props.points[index].date),
            },
        },
        y: {
            beginAtZero: true,
            grid: {
                color:
                    resolvedAppearance.value === 'dark'
                        ? 'rgba(255, 255, 255, 0.1)'
                        : '#ede9fe',
            },
            border: { display: false },
            ticks: {
                maxTicksLimit: 5,
                color: '#6b7280',
                callback: (value) =>
                    formatCurrency(Number(value)).replace(/\.00$/, ''),
            },
        },
    },
}));
</script>

<template>
    <div
        class="h-64 w-full"
        role="img"
        aria-label="Revenue over the last 30 days"
    >
        <Line :data="data" :options="options" />
    </div>
</template>
