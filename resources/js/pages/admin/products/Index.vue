<script setup>
import { selectClass } from '@/lib/adminClasses';
import { Link, router } from '@inertiajs/vue3';
import { ImageOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import SearchInput from '@/components/admin/SearchInput.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
    sellers: { type: Array, required: true },
    low_stock_threshold: { type: Number, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'name', label: 'Product' },
    { key: 'category', label: 'Category' },
    { key: 'seller', label: 'Seller' },
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'stock', label: 'Stock', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: '', align: 'right' },
];

const sortOptions = [
    { value: 'created_at:desc', label: 'Newest first' },
    { value: 'created_at:asc', label: 'Oldest first' },
    { value: 'name:asc', label: 'Name A-Z' },
    { value: 'name:desc', label: 'Name Z-A' },
    { value: 'price:asc', label: 'Price low-high' },
    { value: 'price:desc', label: 'Price high-low' },
    { value: 'stock:asc', label: 'Stock low-high' },
    { value: 'stock:desc', label: 'Stock high-low' },
];

const search = ref(props.filters.search ?? '');

const hasFilters = computed(() =>
    Boolean(
        props.filters.search ||
        props.filters.category_id ||
        props.filters.seller_id ||
        props.filters.status ||
        props.filters.stock,
    ),
);

function visit(extra) {
    const query = { ...cleanFilters(), ...extra };

    // An emptied filter is dropped; any filter change restarts pagination.
    for (const [k, v] of Object.entries(query)) {
        if (v === '') {
            delete query[k];
        }
    }

    router.get('/admin/products', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function applySort(value) {
    const [sort, direction] = value.split(':');
    visit({ sort, direction });
}

function cleanFilters() {
    return Object.fromEntries(
        Object.entries(props.filters)
            .filter(([, v]) => v !== null && v !== '')
            .map(([k, v]) => [k, String(v)]),
    );
}

function onSelect(key, event) {
    visit({ [key]: event.target.value });
}

function resetFilters() {
    search.value = '';
    router.get('/admin/products', {}, { preserveState: true, replace: true });
}

function adjustStock(row, event) {
    const input = event.target;
    const stock = Number.parseInt(input.value, 10);

    if (Number.isNaN(stock) || stock < 0 || stock === row.stock) {
        input.value = String(row.stock);

        return;
    }

    router.patch(
        `/admin/products/${row.id}/stock`,
        { stock },
        {
            preserveScroll: true,
            onError: () => (input.value = String(row.stock)),
        },
    );
}

function stockStatus(row) {
    if (row.stock === 0) {
        return 'out';
    }

    return row.stock <= props.low_stock_threshold ? 'low' : null;
}

const deleting = ref(null);
const deleteOpen = ref(false);

function startDelete(row) {
    deleting.value = row;
    deleteOpen.value = true;
}

function confirmDelete() {
    if (!deleting.value) {
        return;
    }

    router.delete(`/admin/products/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (deleteOpen.value = false),
    });
}
</script>

<template>
    <AdminLayout title="Products">
        <PageHeader
            title="Products"
            subtitle="Manage your catalog, prices and stock levels."
        >
            <template #actions>
                <Button as-child>
                    <Link href="/admin/products/create">
                        <Plus aria-hidden="true" /> New product
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <SearchInput v-model="search" placeholder="Search name or SKU" />
            <select
                :class="selectClass"
                aria-label="Filter by category"
                :value="filters.category_id ?? ''"
                @change="onSelect('category_id', $event)"
            >
                <option value="">All categories</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">
                    {{ c.name }}
                </option>
            </select>
            <select
                :class="selectClass"
                aria-label="Filter by seller"
                :value="filters.seller_id ?? ''"
                @change="onSelect('seller_id', $event)"
            >
                <option value="">All sellers</option>
                <option v-for="s in sellers" :key="s.id" :value="s.id">
                    {{ s.name }}
                </option>
            </select>
            <select
                :class="selectClass"
                aria-label="Filter by status"
                :value="filters.status ?? ''"
                @change="onSelect('status', $event)"
            >
                <option value="">Any status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <select
                :class="selectClass"
                aria-label="Filter by stock"
                :value="filters.stock ?? ''"
                @change="onSelect('stock', $event)"
            >
                <option value="">Any stock</option>
                <option value="low">Low stock</option>
                <option value="out">Out of stock</option>
            </select>
            <select
                :class="selectClass"
                aria-label="Sort products"
                :value="`${filters.sort}:${filters.direction}`"
                @change="applySort($event.target.value)"
            >
                <option
                    v-for="o in sortOptions"
                    :key="o.value"
                    :value="o.value"
                >
                    {{ o.label }}
                </option>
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
            :rows="products.data"
            empty-title="No products found"
            empty-hint="Try adjusting your search or filters, or add a product."
        >
            <template #cell-name="{ row }">
                <div class="flex items-center gap-3">
                    <img
                        v-if="row.image_url"
                        :src="row.image_url"
                        :alt="row.name"
                        class="size-10 shrink-0 rounded-lg object-cover ring-1 ring-violet-100 dark:ring-white/10"
                    />
                    <div
                        v-else
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-300"
                        aria-hidden="true"
                    >
                        <ImageOff class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ row.sku }}
                        </p>
                    </div>
                </div>
            </template>
            <template #cell-category="{ row }">
                <span class="text-muted-foreground">{{
                    row.category ?? '-'
                }}</span>
            </template>
            <template #cell-seller="{ row }">
                <span class="text-muted-foreground">{{
                    row.seller ?? '-'
                }}</span>
            </template>
            <template #cell-price="{ row }">
                {{ formatCurrency(row.price) }}
            </template>
            <template #cell-stock="{ row }">
                <div class="flex items-center justify-end gap-2">
                    <StatusBadge
                        v-if="stockStatus(row)"
                        :status="stockStatus(row)"
                    />
                    <input
                        type="number"
                        min="0"
                        step="1"
                        :value="row.stock"
                        :aria-label="`Stock for ${row.name}`"
                        class="h-8 w-20 rounded-lg border border-input bg-card px-2 text-right text-sm tabular-nums outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @change="adjustStock(row, $event)"
                    />
                </div>
            </template>
            <template #cell-status="{ row }">
                <StatusBadge :status="row.status" />
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-1">
                    <Button
                        as-child
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Edit ${row.name}`"
                    >
                        <Link :href="`/admin/products/${row.id}/edit`">
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="text-red-600 hover:text-red-700"
                        :aria-label="`Delete ${row.name}`"
                        @click="startDelete(row)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </template>
        </DataTable>

        <div class="mt-4">
            <Pagination
                :links="products.links"
                :from="products.from"
                :to="products.to"
                :total="products.total"
            />
        </div>

        <Dialog v-model:open="deleteOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete product</DialogTitle>
                    <DialogDescription>
                        Delete "{{ deleting?.name }}"? It will be removed from
                        the catalog; past orders keep their details.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="deleteOpen = false"
                        >Cancel</Button
                    >
                    <Button variant="destructive" @click="confirmDelete"
                        >Delete</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AdminLayout>
</template>
