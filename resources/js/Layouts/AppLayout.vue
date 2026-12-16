<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCurrency } from '@/composables/useCurrency';

const user = computed(() => usePage().props.auth.user);
const { currency } = useCurrency();
const choose = (c) => (currency.value = c);
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-900">
        <header class="border-b bg-white">
            <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                <Link :href="route('coins.index')" class="text-lg font-bold text-indigo-600">CoinWatch</Link>

                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <div class="inline-flex overflow-hidden rounded-md border">
                        <button v-for="c in ['usd', 'idr']" :key="c" @click="choose(c)"
                                class="px-3 py-1 uppercase"
                                :class="currency === c ? 'bg-indigo-600 text-white' : 'bg-white'">
                            {{ c }}
                        </button>
                    </div>

                    <template v-if="user">
                        <Link :href="route('watchlist')">Watchlist</Link>
                        <Link :href="route('profile.edit')">{{ user.name }}</Link>
                        <Link :href="route('logout')" method="post" as="button">Keluar</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')">Masuk</Link>
                        <Link :href="route('register')">Daftar</Link>
                    </template>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <slot />
        </main>

        <footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-gray-500">
            Data by
            <a href="https://www.coingecko.com" target="_blank" rel="noopener" class="underline">CoinGecko</a>.
            Aplikasi ini hanya untuk informasi, bukan saran investasi.
        </footer>
    </div>
</template>