<script setup>
import { formatDate } from '@/composables/useFormat';
import { Calendar, Mail, Phone, Store } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';

const props = defineProps({
    name: { type: String, required: true },
    email: { type: String, required: true },
    phone: { type: [String, null], required: true },
    status: { type: String, required: true },
    created_at: { type: [String, null], required: true },
    shop_name: String,
});

const initials = computed(() =>
    props.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join(''),
);

const joined = computed(() =>
    formatDate(props.created_at, { dateStyle: 'medium' }, null),
);
</script>

<template>
    <div
        class="flex flex-col gap-5 rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 sm:flex-row sm:items-center sm:p-6 dark:ring-white/10"
    >
        <div
            class="flex size-16 shrink-0 items-center justify-center rounded-full bg-violet-100 text-xl font-semibold text-violet-700"
            aria-hidden="true"
        >
            {{ initials }}
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-3">
                <h2
                    class="truncate text-xl font-semibold tracking-tight text-foreground"
                >
                    {{ name }}
                </h2>
                <StatusBadge :status="status" />
            </div>
            <dl
                class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-muted-foreground"
            >
                <div class="flex items-center gap-1.5">
                    <Mail class="size-4" aria-hidden="true" />
                    <dt class="sr-only">Email</dt>
                    <dd class="break-all">{{ email }}</dd>
                </div>
                <div v-if="phone" class="flex items-center gap-1.5">
                    <Phone class="size-4" aria-hidden="true" />
                    <dt class="sr-only">Phone</dt>
                    <dd>{{ phone }}</dd>
                </div>
                <div v-if="shop_name" class="flex items-center gap-1.5">
                    <Store class="size-4" aria-hidden="true" />
                    <dt class="sr-only">Shop</dt>
                    <dd>{{ shop_name }}</dd>
                </div>
                <div v-if="joined" class="flex items-center gap-1.5">
                    <Calendar class="size-4" aria-hidden="true" />
                    <dt class="sr-only">Joined</dt>
                    <dd>Joined {{ joined }}</dd>
                </div>
            </dl>
        </div>
        <div class="flex shrink-0 gap-2"><slot name="actions" /></div>
    </div>
</template>
