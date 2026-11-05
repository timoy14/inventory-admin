<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: String,
    icon: null,
    tone: { type: String, default: 'violet' },
});

const tones = {
    violet: 'bg-violet-100 text-violet-600',
    fuchsia: 'bg-fuchsia-100 text-fuchsia-600',
    sky: 'bg-sky-100 text-sky-600',
    emerald: 'bg-emerald-100 text-emerald-600',
    amber: 'bg-amber-100 text-amber-600',
};

const iconClass = computed(() => tones[props.tone]);
</script>

<template>
    <div
        class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
    >
        <div class="flex items-center gap-3">
            <div
                v-if="icon"
                :class="[
                    'flex size-10 shrink-0 items-center justify-center rounded-lg',
                    iconClass,
                ]"
            >
                <component :is="icon" class="size-5" aria-hidden="true" />
            </div>
            <p class="text-sm text-muted-foreground">{{ label }}</p>
        </div>
        <p
            class="mt-4 text-2xl font-semibold tracking-tight text-foreground tabular-nums"
        >
            {{ value }}
        </p>
        <p v-if="hint" class="mt-1 text-xs text-muted-foreground">
            {{ hint }}
        </p>
        <slot />
    </div>
</template>
