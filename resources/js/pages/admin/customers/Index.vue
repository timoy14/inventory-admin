<script setup>
import { selectClass } from '@/lib/adminClasses';
import { Link, router } from '@inertiajs/vue3';
import { Eye, Pencil } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import SearchInput from '@/components/admin/SearchInput.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import UserStatusToggle from '@/components/admin/UserStatusToggle.vue';
import { Button } from '@/components/ui/button';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

const props = defineProps({
    customers: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'name', label: 'Customer' },
    { key: 'phone', label: 'Phone' },
    { key: 'orders_count', label: 'Orders', align: 'right' },
    { key: 'total_spent', label: 'Total spent', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: '', align: 'right' },
];

const search = ref(props.filters.search ?? '');
const hasFilters = computed(() =>
    Boolean(props.filters.search || props.filters.status),
);

function onStatus(event) {
    const status = event.target.value;
    const query = {};

    if (props.filters.search) {
        query.search = props.filters.search;
    }

    if (status) {
        query.status = status;
    }

    router.get('/admin/customers', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetFilters() {
    search.value = '';
    router.get('/admin/customers', {}, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Customers">
        <PageHeader
            title="Customers"
            subtitle="People who have signed up to buy from the marketplace."
        />

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <SearchInput v-model="search" placeholder="Search name or email" />
            <select
                :class="selectClass"
                aria-label="Filter by status"
                :value="filters.status ?? ''"
                @change="onStatus"
            >
                <option value="">Any status</option>
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
            </select>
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
            :rows="customers.data"
            empty-title="No customers found"
            empty-hint="Try adjusting your search or filters."
        >
            <template #cell-name="{ row }">
                <Link
                    :href="`/admin/customers/${row.id}`"
                    class="block min-w-0 rounded focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                >
                    <p class="truncate font-medium hover:text-violet-700">
                        {{ row.name }}
                    </p>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ row.email }}
                    </p>
                </Link>
            </template>
            <template #cell-phone="{ row }">
                <span class="text-muted-foreground">{{
                    row.phone ?? '-'
                }}</span>
            </template>
            <template #cell-total_spent="{ row }">
                {{ formatCurrency(row.total_spent) }}
            </template>
            <template #cell-status="{ row }">
                <StatusBadge :status="row.status" />
            </template>
            <template #cell-actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <Button
                        as-child
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`View ${row.name}`"
                    >
                        <Link :href="`/admin/customers/${row.id}`"
                            ><Eye
                        /></Link>
                    </Button>
                    <Button
                        as-child
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Edit ${row.name}`"
                    >
                        <Link :href="`/admin/customers/${row.id}/edit`"
                            ><Pencil
                        /></Link>
                    </Button>
                    <UserStatusToggle
                        :url="`/admin/customers/${row.id}/status`"
                        :name="row.name"
                        :status="row.status"
                        noun="customer"
                        size="sm"
                    />
                </div>
            </template>
        </DataTable>

        <div class="mt-4">
            <Pagination
                :links="customers.links"
                :from="customers.from"
                :to="customers.to"
                :total="customers.total"
            />
        </div>
    </AdminLayout>
</template>
