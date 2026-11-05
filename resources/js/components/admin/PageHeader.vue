<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: String,
});
</script>

<template>
    <div
        class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="min-w-0">
            <h1
                class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-white"
            >
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-1 text-sm text-gray-500">
                {{ subtitle }}
            </p>
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 items-center gap-3">
            <slot name="actions" />
        </div>
    </div>
</template>
