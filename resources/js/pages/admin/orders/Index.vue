<script setup>
import { selectClass } from '@/lib/adminClasses';
import { formatDate } from '@/composables/useFormat';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import SearchInput from '@/components/admin/SearchInput.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'number', label: 'Order' },
    { key: 'customer_name', label: 'Customer' },
    { key: 'created_at', label: 'Date' },
    { key: 'items_count', label: 'Items', align: 'right' },
    { key: 'total', label: 'Total', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'payment_status', label: 'Payment' },
];

const statuses = ['pending', 'paid', 'completed', 'cancelled'];

const search = ref(props.filters.search ?? '');

const hasFilters = computed(() =>
    Boolean(
        props.filters.search ||
        props.filters.status ||
        props.filters.from ||
        props.filters.to,
    ),
);

function visit(extra) {
    const query = {
        ...Object.fromEntries(
            Object.entries(props.filters).filter((e) => Boolean(e[1])),
        ),
        ...extra,
    };

    for (const [k, v] of Object.entries(query)) {
        if (v === '') {
            delete query[k];
        }
    }

    router.get('/admin/orders', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onChange(key, event) {
    visit({ [key]: event.target.value });
}

function resetFilters() {
    search.value = '';
    router.get('/admin/orders', {}, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Orders">
        <PageHeader
            title="Orders"
            subtitle="Review orders, payments and fulfilment status."
        />

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <SearchInput
                v-model="search"
                placeholder="Search order or customer"
            />
            <select
                :class="selectClass"
                aria-label="Filter by status"
                :value="filters.status ?? ''"
                @change="onChange('status', $event)"
            >
                <option value="">Any status</option>
                <option v-for="s in statuses" :key="s" :value="s">
                    {{ s.charAt(0).toUpperCase() + s.slice(1) }}
                </option>
            </select>
            <label
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                From
                <input
                    type="date"
                    :class="selectClass"
                    :value="filters.from ?? ''"
                    :max="filters.to ?? undefined"
                    @change="onChange('from', $event)"
                />
            </label>
            <label
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                To
                <input
                    type="date"
                    :class="selectClass"
                    :value="filters.to ?? ''"
                    :min="filters.from ?? undefined"
                    @change="onChange('to', $event)"
                />
            </label>
            <button
                v-if="hasFilters"
                type="button"
                class="text-sm font-medium text-violet-700 hover:underline focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                @click="resetFilters"
            >
                Reset
            </button>
        </div>

        <DataTable
            :columns="columns"
            :rows="orders.data"
            empty-title="No orders found"
            empty-hint="Try adjusting your search or filters."
        >
            <template #cell-number="{ row }">
                <Link
                    :href="`/admin/orders/${row.id}`"
                    class="font-medium text-violet-700 hover:underline focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                >
                    {{ row.number }}
                </Link>
            </template>
            <template #cell-customer_name="{ row }">
                {{ row.customer_name ?? '-' }}
            </template>
            <template #cell-created_at="{ row }">
                {{ formatDate(row.created_at) }}
            </template>
            <template #cell-total="{ row }">
                {{ formatCurrency(row.total) }}
            </template>
            <template #cell-status="{ row }">
                <StatusBadge :status="row.status" />
            </template>
            <template #cell-payment_status="{ row }">
                <StatusBadge :status="row.payment_status" />
            </template>
        </DataTable>

        <div class="mt-4">
            <Pagination
                :links="orders.links"
                :from="orders.from"
                :to="orders.to"
                :total="orders.total"
            />
        </div>
    </AdminLayout>
</template>
