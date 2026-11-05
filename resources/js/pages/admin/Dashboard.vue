<script setup>
import { formatDate } from '@/composables/useFormat';
import { Link } from '@inertiajs/vue3';
import {
    BanknoteArrowUp,
    CalendarDays,
    Coins,
    Receipt,
    ShoppingCart,
    Store,
    UserPlus,
} from '@lucide/vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import RevenueChart from '@/components/admin/RevenueChart.vue';
import StatCard from '@/components/admin/StatCard.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { useCurrency } from '@/composables/useCurrency';
import AdminLayout from '@/layouts/AdminLayout.vue';

defineProps({
    metrics: { type: Object, required: true },
});

const { formatCurrency } = useCurrency();
</script>

<template>
    <AdminLayout title="Dashboard">
        <PageHeader
            title="Dashboard"
            subtitle="A quick look at how your store is doing."
        />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Revenue today"
                :value="formatCurrency(metrics.revenue_today)"
                :icon="BanknoteArrowUp"
            />
            <StatCard
                label="Revenue this month"
                :value="formatCurrency(metrics.revenue_month)"
                :icon="CalendarDays"
                tone="fuchsia"
            />
            <StatCard
                label="Total revenue"
                :value="formatCurrency(metrics.revenue_total)"
                hint="Paid and completed orders"
                :icon="Coins"
                tone="emerald"
            />
            <StatCard
                label="Orders"
                :value="metrics.orders_count"
                hint="Paid and completed"
                :icon="ShoppingCart"
                tone="sky"
            />
            <StatCard
                label="Avg order value"
                :value="formatCurrency(metrics.average_order_value)"
                :icon="Receipt"
                tone="amber"
            />
            <StatCard
                label="New customers"
                :value="metrics.new_customers_month"
                hint="This month"
                :icon="UserPlus"
            />
            <StatCard
                label="New sellers"
                :value="metrics.new_sellers_month"
                hint="This month"
                :icon="Store"
                tone="fuchsia"
            />
        </div>

        <section
            class="mt-6 rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
        >
            <h2 class="text-base font-semibold text-foreground">
                Revenue, last 30 days
            </h2>
            <p class="mb-4 text-sm text-muted-foreground">
                Paid and completed orders per day.
            </p>
            <RevenueChart :points="metrics.revenue_chart" />
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section
                class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
            >
                <h2 class="mb-4 text-base font-semibold text-foreground">
                    Top products
                </h2>
                <p
                    v-if="!metrics.top_products.length"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No sales yet.
                </p>
                <ul
                    v-else
                    class="divide-y divide-gray-100 dark:divide-white/10"
                >
                    <li
                        v-for="p in metrics.top_products"
                        :key="p.product_id"
                        class="flex items-center justify-between gap-4 py-3 text-sm"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium text-foreground">
                                {{ p.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ p.quantity }} sold
                            </p>
                        </div>
                        <span class="font-medium tabular-nums">{{
                            formatCurrency(p.revenue)
                        }}</span>
                    </li>
                </ul>
            </section>

            <section
                class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
            >
                <h2 class="mb-4 text-base font-semibold text-foreground">
                    Top sellers
                </h2>
                <p
                    v-if="!metrics.top_sellers.length"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No seller sales yet.
                </p>
                <ul
                    v-else
                    class="divide-y divide-gray-100 dark:divide-white/10"
                >
                    <li
                        v-for="s in metrics.top_sellers"
                        :key="s.seller_id"
                        class="flex items-center justify-between gap-4 py-3 text-sm"
                    >
                        <p class="min-w-0 truncate font-medium text-foreground">
                            {{ s.name }}
                        </p>
                        <span class="font-medium tabular-nums">{{
                            formatCurrency(s.revenue)
                        }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section
                class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
            >
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <h2 class="mr-auto text-base font-semibold text-foreground">
                        Low and out of stock
                    </h2>
                    <Link
                        href="/admin/products?stock=low"
                        class="flex items-center gap-1.5 text-xs hover:underline"
                    >
                        <StatusBadge status="low" />
                        <span class="tabular-nums">{{
                            metrics.low_stock_count
                        }}</span>
                    </Link>
                    <Link
                        href="/admin/products?stock=out"
                        class="flex items-center gap-1.5 text-xs hover:underline"
                    >
                        <StatusBadge status="out" />
                        <span class="tabular-nums">{{
                            metrics.out_of_stock_count
                        }}</span>
                    </Link>
                </div>
                <p
                    v-if="!metrics.low_stock.length"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No products are low or out of stock.
                </p>
                <ul
                    v-else
                    class="divide-y divide-gray-100 dark:divide-white/10"
                >
                    <li
                        v-for="p in metrics.low_stock"
                        :key="p.id"
                        class="flex items-center justify-between gap-4 py-3 text-sm"
                    >
                        <p class="min-w-0 truncate font-medium text-foreground">
                            {{ p.name }}
                        </p>
                        <span
                            :class="
                                p.stock === 0
                                    ? 'text-red-700 tabular-nums'
                                    : 'text-amber-700 tabular-nums'
                            "
                            >{{
                                p.stock === 0
                                    ? 'Out of stock'
                                    : `${p.stock} left`
                            }}</span
                        >
                    </li>
                </ul>
            </section>

            <section
                class="rounded-xl bg-card p-5 shadow-sm ring-1 ring-violet-100 dark:ring-white/10"
            >
                <h2 class="mb-4 text-base font-semibold text-foreground">
                    Latest orders
                </h2>
                <p
                    v-if="!metrics.latest_orders.length"
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No orders yet.
                </p>
                <ul
                    v-else
                    class="divide-y divide-gray-100 dark:divide-white/10"
                >
                    <li
                        v-for="o in metrics.latest_orders"
                        :key="o.id"
                        class="flex items-center justify-between gap-4 py-3 text-sm"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="`/admin/orders/${o.id}`"
                                class="font-medium text-violet-700 hover:underline"
                            >
                                {{ o.number }}
                            </Link>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ o.customer_name }} ·
                                {{ formatDate(o.created_at, undefined, '') }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <StatusBadge :status="o.status" />
                            <span
                                class="w-20 text-right font-medium tabular-nums"
                                >{{ formatCurrency(o.total) }}</span
                            >
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
