<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Sparkline from '@/Components/Sparkline.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref, watch } from 'vue';
import { useCurrency } from '@/composables/useCurrency';

const { currency, format } = useCurrency();
const items = ref([]);
const loading = ref(true);
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await axios.get('/api/watchlist', { params: { currency: currency.value } });
        items.value = data.data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Gagal memuat watchlist.';
    } finally {
        loading.value = false;
    }
}

async function remove(coin) {
    await axios.delete(`/api/watchlist/${coin.id}`);
    items.value = items.value.filter((c) => c.id !== coin.id);
}

onMounted(load);
watch(currency, load);
</script>

<template>
    <Head title="Watchlist" />

    <AppLayout>
        <h1 class="mb-4 text-2xl font-bold">Watchlist Saya</h1>

        <div v-if="error" class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">{{ error }}</div>
        <p v-if="!loading && items.length === 0" class="text-gray-500">
            Belum ada koin. Tekan ☆ di halaman utama untuk menambahkan.
        </p>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="coin in items" :key="coin.id" class="rounded-lg bg-white p-4 shadow">
                <div class="flex items-center justify-between">
                    <Link :href="route('coins.show', coin.id)" class="flex items-center gap-2 font-medium">
                        <img :src="coin.image" :alt="coin.name" class="h-6 w-6" />{{ coin.name }}
                    </Link>
                    <button class="text-sm text-red-600" @click="remove(coin)">Hapus</button>
                </div>
                <p class="mt-2 text-lg">{{ format(coin.price) }}</p>
                <Sparkline :points="coin.sparkline" />
            </div>
        </div>
    </AppLayout>
</template>