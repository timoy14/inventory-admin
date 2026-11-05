<script setup>
import { formatDate } from '@/composables/useFormat';
import { Link } from '@inertiajs/vue3';
import { FlaskConical, Mail, Phone } from '@lucide/vue';
import DataTable from '@/components/admin/DataTable.vue';
import OrderStatusActions from '@/components/admin/OrderStatusActions.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    order: { type: Object, required: true },
    customer: { type: [Object, null], required: true },
    payment: { type: [Object, null], required: true },
    allowed_transitions: { type: Array, required: true },
});

const { formatCurrency } = useCurrency();

const columns = [
    { key: 'product_name', label: 'Product' },
    { key: 'unit_price', label: 'Unit price', align: 'right' },
    { key: 'quantity', label: 'Qty', align: 'right' },
    { key: 'line_total', label: 'Line total', align: 'right' },
];

const date = (iso) =>
    formatDate(iso, { dateStyle: 'medium', timeStyle: 'short' });

const cardClass =
    'rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10';
</script>

<template>
    <AdminLayout :title="`Order ${order.number}`">
        <PageHeader
            :title="`Order ${order.number}`"
            :subtitle="`Placed ${date(order.created_at)}`"
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="order.status" />
                    <StatusBadge :status="order.payment_status" />
                </div>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section>
                    <h2 class="mb-3 text-base font-semibold text-foreground">
                        Items
                    </h2>
                    <DataTable
                        :columns="columns"
                        :rows="order.items"
                        empty-title="No items"
                        empty-hint="This order has no line items."
                    >
                        <template #cell-product_name="{ row }">
                            <Link
                                v-if="row.product_url"
                                :href="row.product_url"
                                class="font-medium text-violet-700 hover:underline focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                            >
                                {{ row.product_name }}
                            </Link>
                            <span v-else class="font-medium">{{
                                row.product_name
                            }}</span>
                        </template>
                        <template #cell-unit_price="{ row }">
                            {{ formatCurrency(row.unit_price) }}
                        </template>
                        <template #cell-line_total="{ row }">
                            {{ formatCurrency(row.line_total) }}
                        </template>
                    </DataTable>
                    <dl
                        :class="[
                            cardClass,
                            'mt-3 ml-auto max-w-xs space-y-2 text-sm',
                        ]"
                    >
                        <div class="flex justify-between tabular-nums">
                            <dt class="text-muted-foreground">Subtotal</dt>
                            <dd>{{ formatCurrency(order.subtotal) }}</dd>
                        </div>
                        <div
                            class="flex justify-between border-t border-violet-100 pt-2 font-semibold tabular-nums dark:border-white/10"
                        >
                            <dt>Total</dt>
                            <dd>{{ formatCurrency(order.total) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div class="space-y-6">
                <section :class="cardClass">
                    <h2 class="mb-3 text-base font-semibold text-foreground">
                        Customer
                    </h2>
                    <template v-if="customer">
                        <Link
                            :href="`/admin/customers/${customer.id}`"
                            class="font-medium text-violet-700 hover:underline focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:outline-none"
                        >
                            {{ customer.name }}
                        </Link>
                        <dl
                            class="mt-2 space-y-1 text-sm text-muted-foreground"
                        >
                            <div class="flex items-center gap-1.5">
                                <Mail class="size-4" aria-hidden="true" />
                                <dt class="sr-only">Email</dt>
                                <dd class="break-all">{{ customer.email }}</dd>
                            </div>
                            <div
                                v-if="customer.phone"
                                class="flex items-center gap-1.5"
                            >
                                <Phone class="size-4" aria-hidden="true" />
                                <dt class="sr-only">Phone</dt>
                                <dd>{{ customer.phone }}</dd>
                            </div>
                        </dl>
                    </template>
                    <p v-else class="text-sm text-muted-foreground">
                        Customer no longer available.
                    </p>
                </section>

                <section :class="cardClass">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-foreground">
                            Payment
                        </h2>
                        <span
                            v-if="payment?.method === 'test'"
                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-600/20 ring-inset"
                        >
                            <FlaskConical class="size-3.5" aria-hidden="true" />
                            Test payment
                        </span>
                    </div>
                    <dl v-if="payment" class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted-foreground">Method</dt>
                            <dd class="capitalize">{{ payment.method }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted-foreground">Reference</dt>
                            <dd class="break-all">
                                {{ payment.reference ?? '-' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted-foreground">Status</dt>
                            <dd><StatusBadge :status="payment.status" /></dd>
                        </div>
                        <div class="flex justify-between gap-4 tabular-nums">
                            <dt class="text-muted-foreground">Amount</dt>
                            <dd>{{ formatCurrency(payment.amount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted-foreground">Date</dt>
                            <dd>{{ date(payment.created_at) }}</dd>
                        </div>
                    </dl>
                    <p v-else class="text-sm text-muted-foreground">
                        No payment recorded yet.
                    </p>
                </section>

                <section :class="cardClass">
                    <h2 class="mb-3 text-base font-semibold text-foreground">
                        Update status
                    </h2>
                    <OrderStatusActions
                        :url="`/admin/orders/${order.id}/status`"
                        :number="order.number"
                        :status="order.status"
                        :transitions="allowed_transitions"
                    />
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
