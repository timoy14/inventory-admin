<script setup>
import { Link } from '@inertiajs/vue3';
import { Package, Pencil, ShoppingBag, Wallet } from '@lucide/vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatCard from '@/components/admin/StatCard.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import UserHeaderCard from '@/components/admin/UserHeaderCard.vue';
import UserStatusToggle from '@/components/admin/UserStatusToggle.vue';
import { Button } from '@/components/ui/button';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    user: { type: Object, required: true },
    products: { type: Object, required: true },
    revenue: { type: String, required: true },
    units_sold: { type: Number, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'name', label: 'Product' },
    { key: 'category', label: 'Category' },
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'stock', label: 'Stock', align: 'right' },
    { key: 'status', label: 'Status' },
];
</script>

<template>
    <AdminLayout title="Seller">
        <PageHeader title="Seller" subtitle="Profile, sales and listings." />

        <div class="space-y-6">
            <UserHeaderCard v-bind="user">
                <template #actions>
                    <Button as-child variant="outline">
                        <Link :href="`/admin/sellers/${user.id}/edit`">
                            <Pencil aria-hidden="true" /> Edit
                        </Link>
                    </Button>
                    <UserStatusToggle
                        :url="`/admin/sellers/${user.id}/status`"
                        :name="user.name"
                        :status="user.status"
                        noun="seller"
                    />
                </template>
            </UserHeaderCard>

            <div class="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label="Revenue"
                    :value="formatCurrency(revenue)"
                    hint="Paid and completed orders"
                    :icon="Wallet"
                />
                <StatCard
                    label="Units sold"
                    :value="units_sold"
                    :icon="ShoppingBag"
                    tone="fuchsia"
                />
                <StatCard
                    label="Products"
                    :value="products.total"
                    :icon="Package"
                    tone="sky"
                />
            </div>

            <section>
                <h2 class="mb-3 text-base font-semibold text-foreground">
                    Products
                </h2>
                <DataTable
                    :columns="columns"
                    :rows="products.data"
                    empty-title="No products yet"
                    empty-hint="Products listed by this seller will appear here."
                >
                    <template #cell-name="{ row }">
                        <Link
                            :href="`/admin/products/${row.id}/edit`"
                            class="block min-w-0 focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                        >
                            <p
                                class="truncate font-medium hover:text-violet-700"
                            >
                                {{ row.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ row.sku }}
                            </p>
                        </Link>
                    </template>
                    <template #cell-category="{ row }">
                        <span class="text-muted-foreground">{{
                            row.category ?? '-'
                        }}</span>
                    </template>
                    <template #cell-price="{ row }">
                        {{ formatCurrency(row.price) }}
                    </template>
                    <template #cell-status="{ row }">
                        <StatusBadge :status="row.status" />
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
            </section>
        </div>
    </AdminLayout>
</template>
