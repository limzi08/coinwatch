<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Sparkline from '@/Components/Sparkline.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';
import { useCurrency } from '@/composables/useCurrency';

const { currency, format } = useCurrency();
const isLoggedIn = computed(() => !!usePage().props.auth.user);

const coins = ref([]);
const meta = ref({ page: 1, last_page: 1 });
const updatedAt = ref(null);
const loading = ref(true);
const error = ref('');
const search = ref('');
const pageNumber = ref(1);
const favorites = ref([]);

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await axios.get('/api/coins', {
            params: { currency: currency.value, q: search.value || undefined, page: pageNumber.value },
        });
        coins.value = data.data;
        meta.value = data.meta;
        updatedAt.value = data.updated_at;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Terjadi kesalahan. Coba lagi.';
    } finally {
        loading.value = false;
    }
}

// Search dengan debounce: tunggu 400ms setelah berhenti mengetik
let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => (pageNumber.value !== 1 ? (pageNumber.value = 1) : load()), 400);
});
watch([currency, pageNumber], load);

async function loadFavorites() {
    try {
        const { data } = await axios.get('/api/watchlist');
        favorites.value = data.ids;
    } catch {
        /* abaikan, watchlist hanya fitur tambahan */
    }
}

async function toggleFavorite(coin) {
    const has = favorites.value.includes(coin.id);

    try {
        if (has) {
            await axios.delete(`/api/watchlist/${coin.id}`);
            favorites.value = favorites.value.filter((id) => id !== coin.id);
        } else {
            await axios.post('/api/watchlist', { coin_id: coin.id });
            favorites.value.push(coin.id);
        }
    } catch {
        error.value = 'Gagal memperbarui watchlist.';
    }
}

onMounted(() => {
    load();
    if (isLoggedIn.value) loadFavorites();
});
</script>

<template>
    <Head title="Harga Kripto" />

    <AppLayout>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Harga Kripto Hari Ini</h1>
                <p v-if="updatedAt" class="text-xs text-gray-500">
                    Terakhir diperbarui: {{ new Date(updatedAt).toLocaleString('id-ID') }}
                </p>
            </div>
            <input v-model="search" placeholder="Cari koin (bitcoin, eth...)"
                   class="w-full rounded-md border-gray-300 sm:w-64" />
        </div>

        <div v-if="error" class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
            {{ error }}
            <button class="ml-2 underline" @click="load">Coba lagi</button>
        </div>

        <div class="overflow-x-auto rounded-lg bg-white shadow">
            <table class="w-full text-left text-sm">
                <thead class="border-b text-xs uppercase text-gray-500">
                    <tr>
                        <th class="p-3"></th>
                        <th class="p-3">Koin</th>
                        <th class="p-3 text-right">Harga</th>
                        <th class="p-3 text-right">24 jam</th>
                        <th class="hidden p-3 text-right md:table-cell">Market cap</th>
                        <th class="hidden p-3 sm:table-cell">7 hari</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Skeleton saat loading pertama -->
                    <tr v-if="loading && coins.length === 0" v-for="n in 8" :key="'sk' + n" class="animate-pulse">
                        <td colspan="6" class="p-3"><div class="h-6 rounded bg-gray-200"></div></td>
                    </tr>

                    <tr v-for="coin in coins" :key="coin.id" class="border-b last:border-0 hover:bg-gray-50">
                        <td class="p-3">
                            <button v-if="isLoggedIn" @click="toggleFavorite(coin)"
                                    :title="favorites.includes(coin.id) ? 'Hapus dari watchlist' : 'Tambah ke watchlist'"
                                    class="text-lg">
                                {{ favorites.includes(coin.id) ? '★' : '☆' }}
                            </button>
                        </td>
                        <td class="p-3">
                            <Link :href="route('coins.show', coin.id)" class="flex items-center gap-2 font-medium">
                                <img :src="coin.image" :alt="coin.name" class="h-6 w-6" />
                                {{ coin.name }}
                                <span class="text-xs text-gray-500">{{ coin.symbol }}</span>
                            </Link>
                        </td>
                        <td class="p-3 text-right">{{ format(coin.price) }}</td>
                        <td class="p-3 text-right" :class="coin.change_24h >= 0 ? 'text-green-600' : 'text-red-600'">
                            {{ coin.change_24h?.toFixed(2) ?? '-' }}%
                        </td>
                        <td class="hidden p-3 text-right md:table-cell">{{ format(coin.market_cap) }}</td>
                        <td class="hidden p-3 sm:table-cell"><Sparkline :points="coin.sparkline" /></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-if="!loading && !error && coins.length === 0" class="mt-4 text-gray-500">Koin tidak ditemukan.</p>

        <!-- Pagination -->
        <div class="mt-4 flex items-center justify-between text-sm">
            <button :disabled="meta.page <= 1" @click="pageNumber--"
                    class="rounded border bg-white px-3 py-1 disabled:opacity-40">Sebelumnya</button>
            <span>Halaman {{ meta.page }} dari {{ meta.last_page }}</span>
            <button :disabled="meta.page >= meta.last_page" @click="pageNumber++"
                    class="rounded border bg-white px-3 py-1 disabled:opacity-40">Berikutnya</button>
        </div>
    </AppLayout>
</template>