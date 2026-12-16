<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useCurrency } from '@/composables/useCurrency';
import {
    Chart, LineController, LineElement, PointElement,
    LinearScale, CategoryScale, Tooltip, Filler,
} from 'chart.js';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Filler);

const props = defineProps({ coinId: String });
const { currency, format } = useCurrency();

const coin = ref(null);
const days = ref(7);
const canvas = ref(null);
const loading = ref(true);
const error = ref('');
let chart = null; // sengaja bukan ref: biar Chart.js tidak dibungkus reactivity Vue

const ranges = [
    { label: '1D', value: 1 },
    { label: '7D', value: 7 },
    { label: '30D', value: 30 },
    { label: '1Y', value: 365 },
];

async function loadDetail() {
    try {
        const { data } = await axios.get(`/api/coins/${props.coinId}`, {
            params: { currency: currency.value },
        });
        coin.value = data.data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat data koin.';
    }
}

async function loadChart() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await axios.get(`/api/coins/${props.coinId}/chart`, {
            params: { currency: currency.value, days: days.value },
        });
        draw(data.prices);
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat grafik.';
    } finally {
        loading.value = false;
    }
}

function draw(prices) {
    chart?.destroy();

    const labels = prices.map(([t]) =>
        new Date(t).toLocaleString('id-ID',
            days.value === 1 ? { hour: '2-digit', minute: '2-digit' } : { day: 'numeric', month: 'short' })
    );

    chart = new Chart(canvas.value, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                data: prices.map(([, price]) => price),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                pointRadius: 0,
                borderWidth: 2,
                tension: 0.2,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { ticks: { maxTicksLimit: 6 } } },
        },
    });
}

onMounted(() => {
    loadDetail();
    loadChart();
});

watch(currency, () => {
    loadDetail();
    loadChart();
});
watch(days, loadChart);
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <Head :title="coin?.name ?? 'Detail Koin'" />

    <AppLayout>
        <Link :href="route('coins.index')" class="text-sm text-indigo-600">&larr; Kembali</Link>

        <div v-if="error" class="my-4 rounded-md bg-red-50 p-4 text-sm text-red-700">{{ error }}</div>

        <div v-if="coin" class="mt-4 flex items-center gap-3">
            <img v-if="coin.image" :src="coin.image" :alt="coin.name" class="h-10 w-10" />
            <div>
                <h1 class="text-2xl font-bold">{{ coin.name }} <span class="text-sm text-gray-500">{{ coin.symbol }}</span></h1>
                <p class="text-xl">{{ format(coin.price) }}</p>
            </div>
        </div>

        <div class="mt-4 flex gap-2">
            <button v-for="r in ranges" :key="r.value" @click="days = r.value"
                    class="rounded border px-3 py-1 text-sm"
                    :class="days === r.value ? 'bg-indigo-600 text-white' : 'bg-white'">
                {{ r.label }}
            </button>
        </div>

        <div class="relative mt-4 h-72 rounded-lg bg-white p-3 shadow">
            <canvas ref="canvas"></canvas>
            <div v-if="loading" class="absolute inset-0 animate-pulse rounded-lg bg-gray-200/70"></div>
        </div>

        <div v-if="coin" class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div class="rounded bg-white p-3 shadow"><p class="text-gray-500">Tertinggi 24j</p>{{ format(coin.high_24h) }}</div>
            <div class="rounded bg-white p-3 shadow"><p class="text-gray-500">Terendah 24j</p>{{ format(coin.low_24h) }}</div>
            <div class="rounded bg-white p-3 shadow"><p class="text-gray-500">Market cap</p>{{ format(coin.market_cap) }}</div>
            <div class="rounded bg-white p-3 shadow"><p class="text-gray-500">Rekor tertinggi</p>{{ format(coin.ath) }}</div>
        </div>

        <p v-if="coin?.description" class="mt-4 line-clamp-6 text-sm text-gray-700">{{ coin.description }}</p>
    </AppLayout>
</template>