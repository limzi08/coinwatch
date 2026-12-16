import { ref, watch } from 'vue';

// Dibuat di luar fungsi supaya nilainya dibagi ke semua komponen
const currency = ref(localStorage.getItem('currency') ?? 'usd');

watch(currency, (value) => localStorage.setItem('currency', value));

export function useCurrency() {
    const format = (value) => {
        if (value === null || value === undefined) return '-';

        return new Intl.NumberFormat(currency.value === 'idr' ? 'id-ID' : 'en-US', {
            style: 'currency',
            currency: currency.value.toUpperCase(),
            maximumFractionDigits: value < 1 ? 6 : currency.value === 'idr' ? 0 : 2,
        }).format(value);
    };

    return { currency, format };
}