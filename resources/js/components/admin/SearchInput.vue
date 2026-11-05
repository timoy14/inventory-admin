<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { Input } from '@/components/ui/input';

const props = defineProps({
    placeholder: { type: String, default: 'Search...' },
    // Query-string key the value is sent as.
    param: { type: String, default: 'search' },
    // Target URL; defaults to the current page path.
    url: String,
    debounce: { type: Number, default: 300 },
});

const model = defineModel({ type: String, default: '' });

const page = usePage();

const visit = useDebounceFn((value) => {
    const current = new URL(page.url, window.location.origin);
    const query = Object.fromEntries(current.searchParams);

    // A new search always restarts pagination.
    delete query.page;

    if (value === '') {
        delete query[props.param];
    } else {
        query[props.param] = value;
    }

    router.get(props.url ?? current.pathname, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}, props.debounce);

function onInput(value) {
    model.value = String(value);
    visit(model.value);
}
</script>

<template>
    <div class="relative w-full sm:max-w-xs">
        <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-violet-400"
            aria-hidden="true"
        />
        <Input
            type="search"
            :model-value="model"
            :placeholder="placeholder"
            :aria-label="placeholder"
            class="rounded-lg bg-card pl-9"
            @update:model-value="onInput"
        />
    </div>
</template>
