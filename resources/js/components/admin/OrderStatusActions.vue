<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = defineProps({
    // Status route, e.g. /admin/orders/3/status
    url: { type: String, required: true },
    number: { type: String, required: true },
    transitions: { type: Array, required: true },
    // Current order status, used to word the cancel confirmation.
    status: { type: String, required: true },
});

const target = ref(null);
const open = ref(false);
const processing = ref(false);

const label = (s) =>
    ({ completed: 'Mark completed', cancelled: 'Cancel order' })[s] ?? s;

const description = (s) =>
    s === 'cancelled'
        ? props.status === 'paid'
            ? `Cancel order ${props.number}? Stock will be restored and the payment will be voided. This cannot be undone.`
            : `Cancel order ${props.number}? No payment has been taken and no stock was reserved. This cannot be undone.`
        : `Mark order ${props.number} as ${s}? This is a final status.`;

function start(status) {
    target.value = status;
    open.value = true;
}

function confirm() {
    if (!target.value) {
        return;
    }

    processing.value = true;
    router.patch(
        props.url,
        { status: target.value },
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                open.value = false;
            },
        },
    );
}
</script>

<template>
    <p v-if="transitions.length === 0" class="text-sm text-muted-foreground">
        This order has reached a final status and can no longer be changed.
    </p>
    <div v-else class="flex flex-wrap gap-2">
        <Button
            v-for="s in transitions"
            :key="s"
            :variant="s === 'cancelled' ? 'outline' : 'default'"
            :class="
                s === 'cancelled'
                    ? 'text-red-600 hover:text-red-700'
                    : undefined
            "
            @click="start(s)"
        >
            {{ label(s) }}
        </Button>
    </div>

    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ target ? label(target) : '' }}</DialogTitle>
                <DialogDescription>
                    {{ target ? description(target) : '' }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="open = false">Back</Button>
                <Button
                    :variant="
                        target === 'cancelled' ? 'destructive' : 'default'
                    "
                    :disabled="processing"
                    @click="confirm"
                >
                    Confirm
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
