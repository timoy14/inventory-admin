<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
});

const tones = {
    green: {
        badge: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        dot: 'bg-emerald-500',
    },
    amber: {
        badge: 'bg-amber-50 text-amber-700 ring-amber-600/20',
        dot: 'bg-amber-500',
    },
    gray: {
        badge: 'bg-gray-50 text-gray-600 ring-gray-500/20',
        dot: 'bg-gray-400',
    },
    red: {
        badge: 'bg-red-50 text-red-700 ring-red-600/20',
        dot: 'bg-red-500',
    },
};

const toneByStatus = {
    active: 'green',
    paid: 'green',
    completed: 'green',
    pending: 'amber',
    low: 'amber',
    inactive: 'gray',
    suspended: 'red',
    cancelled: 'red',
    out: 'red',
};

const tone = computed(
    () => tones[toneByStatus[props.status.toLowerCase()] ?? 'gray'],
);

const label = computed(() =>
    props.status === 'out' ? 'Out of stock' : props.status.replace(/_/g, ' '),
);
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium capitalize ring-1 ring-inset',
            tone.badge,
        ]"
    >
        <span :class="['size-1.5 rounded-full', tone.dot]" aria-hidden="true" />
        {{ label }}
    </span>
</template>
