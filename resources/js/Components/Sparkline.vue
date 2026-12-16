<script setup>
import { computed } from 'vue';

const props = defineProps({ points: { type: Array, default: () => [] } });

const W = 100;
const H = 32;

const path = computed(() => {
    const p = props.points;
    if (p.length < 2) return '';

    const min = Math.min(...p);
    const max = Math.max(...p);
    const range = max - min || 1;

    return p
        .map((v, i) => `${((i / (p.length - 1)) * W).toFixed(1)},${(H - ((v - min) / range) * H).toFixed(1)}`)
        .join(' ');
});

const up = computed(() => props.points.length > 1 && props.points.at(-1) >= props.points[0]);
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" class="h-8 w-24" preserveAspectRatio="none">
        <polyline :points="path" fill="none" :stroke="up ? '#16a34a' : '#dc2626'"
                  stroke-width="1.5" vector-effect="non-scaling-stroke" />
    </svg>
</template>