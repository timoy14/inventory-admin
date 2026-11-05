<script setup>
import { formatDate } from '@/composables/useFormat';
import { Link } from '@inertiajs/vue3';
import { Pencil, ReceiptText, Wallet } from '@lucide/vue';
import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatCard from '@/components/admin/StatCard.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import UserHeaderCard from '@/components/admin/UserHeaderCard.vue';
import UserStatusToggle from '@/components/admin/UserStatusToggle.vue';
import { Button } from '@/components/ui/button';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    user: { type: Object, required: true },
    orders: { type: Array, required: true },
    total_spent: { type: String, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'number', label: 'Order' },
    { key: 'created_at', label: 'Date' },
    { key: 'status', label: 'Status' },
    { key: 'payment_status', label: 'Payment' },
    { key: 'total', label: 'Total', align: 'right' },
];
</script>

<template>
    <AdminLayout title="Customer">
        <PageHeader title="Customer" subtitle="Profile and order history." />

        <div class="space-y-6">
            <UserHeaderCard v-bind="user">
                <template #actions>
                    <Button as-child variant="outline">
                        <Link :href="`/admin/customers/${user.id}/edit`">
                            <Pencil aria-hidden="true" /> Edit
                        </Link>
                    </Button>
                    <UserStatusToggle
                        :url="`/admin/customers/${user.id}/status`"
                        :name="user.name"
                        :status="user.status"
                        noun="customer"
                    />
                </template>
            </UserHeaderCard>

            <div class="grid gap-4 sm:grid-cols-2">
                <StatCard
                    label="Total spent"
                    :value="formatCurrency(total_spent)"
                    hint="Paid and completed orders"
                    :icon="Wallet"
                />
                <StatCard
                    label="Recent orders"
                    :value="orders.length"
                    hint="Latest 20 shown below"
                    :icon="ReceiptText"
                    tone="fuchsia"
                />
            </div>

            <section>
                <h2 class="mb-3 text-base font-semibold text-foreground">
                    Orders
                </h2>
                <DataTable
                    :columns="columns"
                    :rows="orders"
                    empty-title="No orders yet"
                    empty-hint="Orders placed by this customer will appear here."
                >
                    <template #cell-number="{ row }">
                        <Link
                            :href="`/admin/orders/${row.id}`"
                            class="font-medium text-violet-700 hover:underline focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                        >
                            {{ row.number }}
                        </Link>
                    </template>
                    <template #cell-created_at="{ row }">
                        {{ formatDate(row.created_at) }}
                    </template>
                    <template #cell-status="{ row }">
                        <StatusBadge :status="row.status" />
                    </template>
                    <template #cell-payment_status="{ row }">
                        <StatusBadge :status="row.payment_status" />
                    </template>
                    <template #cell-total="{ row }">
                        {{ formatCurrency(row.total) }}
                    </template>
                </DataTable>
            </section>
        </div>
    </AdminLayout>
</template>
