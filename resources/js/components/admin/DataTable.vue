<script setup>
import { SearchX } from '@lucide/vue';

defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    rowKey: { type: String, default: 'id' },
    emptyTitle: { type: String, default: 'No results' },
    emptyHint: {
        type: String,
        default: 'Try adjusting your search or filters.',
    },
});
</script>

<template>
    <div
        class="overflow-hidden rounded-xl bg-card shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
    >
        <div class="overflow-x-auto">
            <table
                class="min-w-full divide-y divide-gray-100 text-sm dark:divide-white/10"
            >
                <thead
                    class="bg-violet-50/60 text-xs font-medium tracking-wide text-gray-500 uppercase dark:bg-white/5"
                >
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :class="[
                                'px-4 py-3 whitespace-nowrap',
                                column.align === 'right'
                                    ? 'text-right'
                                    : 'text-left',
                            ]"
                        >
                            {{ column.label }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    <tr
                        v-for="(row, index) in rows"
                        :key="row[rowKey] ?? index"
                        class="hover:bg-violet-50/40 dark:hover:bg-white/5"
                    >
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :class="[
                                'px-4 py-3 text-sm text-foreground',
                                column.align === 'right'
                                    ? 'text-right tabular-nums'
                                    : 'text-left',
                            ]"
                        >
                            <slot
                                :name="`cell-${column.key}`"
                                :row="row"
                                :value="row[column.key]"
                            >
                                {{ row[column.key] }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="rows.length === 0"
            class="flex flex-col items-center justify-center gap-2 px-4 py-14 text-center"
        >
            <div
                class="flex size-12 items-center justify-center rounded-full bg-violet-100 text-violet-600"
            >
                <SearchX class="size-6" aria-hidden="true" />
            </div>
            <p class="text-sm font-medium text-foreground">{{ emptyTitle }}</p>
            <p class="text-sm text-muted-foreground">{{ emptyHint }}</p>
        </div>
    </div>
</template>
