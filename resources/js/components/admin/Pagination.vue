<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps({
    links: { type: Array, required: true },
    from: Number,
    to: Number,
    total: Number,
});

// Laravel's first/last links are "Previous"/"Next"; the rest are page numbers or "...".
const previous = computed(() => props.links[0]);
const next = computed(() => props.links[props.links.length - 1]);
const pages = computed(() => props.links.slice(1, -1));
const hasPages = computed(() => props.links.length > 3);

const baseButton =
    'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none';
</script>

<template>
    <nav
        v-if="hasPages"
        aria-label="Pagination"
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p
            v-if="total !== undefined && from != null && to != null"
            class="text-sm text-muted-foreground tabular-nums"
        >
            Showing <span class="font-medium text-foreground">{{ from }}</span
            >&ndash;<span class="font-medium text-foreground">{{ to }}</span> of
            <span class="font-medium text-foreground">{{ total }}</span>
        </p>
        <span v-else />

        <div class="flex items-center gap-1">
            <component
                :is="previous.url ? Link : 'span'"
                :href="previous.url ?? undefined"
                preserve-scroll
                aria-label="Previous page"
                :aria-disabled="!previous.url"
                :class="[
                    baseButton,
                    'bg-white ring-1 ring-gray-300 ring-inset',
                    previous.url
                        ? 'hover:bg-violet-50'
                        : 'cursor-not-allowed opacity-50',
                ]"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
            </component>

            <template v-for="(link, index) in pages" :key="index">
                <component
                    :is="link.url && !link.active ? Link : 'span'"
                    :href="link.url && !link.active ? link.url : undefined"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :class="[
                        baseButton,
                        'hidden tabular-nums sm:inline-flex',
                        link.active
                            ? 'bg-violet-600 text-white shadow-sm'
                            : link.url
                              ? 'text-gray-700 hover:bg-violet-100'
                              : 'text-gray-400',
                        link.active && '!inline-flex',
                    ]"
                    v-html="link.label"
                />
            </template>

            <component
                :is="next.url ? Link : 'span'"
                :href="next.url ?? undefined"
                preserve-scroll
                aria-label="Next page"
                :aria-disabled="!next.url"
                :class="[
                    baseButton,
                    'bg-white ring-1 ring-gray-300 ring-inset',
                    next.url
                        ? 'hover:bg-violet-50'
                        : 'cursor-not-allowed opacity-50',
                ]"
            >
                <ChevronRight class="size-4" aria-hidden="true" />
            </component>
        </div>
    </nav>
</template>
