<script setup lang="ts">
import { getBorrowingRealtimeProps, type BorrowingLifecyclePayload } from '@/composables/useBorrowingRealtime';
import type { SharedData } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { useConnectionStatus, useEcho } from '@laravel/echo-vue';
import { onBeforeUnmount, watch } from 'vue';

interface FineStatusPayload {
    activity: string;
    fine_id: number;
    status: string;
}

interface BookChargePaymentPayload {
    activity: string;
    charge_id: number;
}

const page = usePage<SharedData>();
const user = page.props?.auth?.user;
const isAdmin = user?.role === 'admin' && user.is_active;

let countsRefreshTimer: ReturnType<typeof setTimeout> | null = null;
const pendingAdminRefreshProps = new Set<string>();

const refreshAdminSidebarCounts = (payload?: { activity?: string }) => {
    pendingAdminRefreshProps.add('adminSidebarCounts');
    if (payload?.activity && payload.activity !== 'charge_paid' && payload.activity !== 'fine_paid') {
        getBorrowingRealtimeProps().forEach((item) => pendingAdminRefreshProps.add(item));
    }

    if (countsRefreshTimer !== null) clearTimeout(countsRefreshTimer);
    countsRefreshTimer = setTimeout(() => {
        countsRefreshTimer = null;
        router.reload({
            only: [...pendingAdminRefreshProps],
        });
        pendingAdminRefreshProps.clear();
    }, 100);
};

if (isAdmin) {
    useEcho<{ activity?: string }>(
        'admin',
        ['.borrowing.lifecycle', '.admin.sidebar.counts.changed'],
        refreshAdminSidebarCounts,
        [],
        'private',
    );

    const connectionStatus = useConnectionStatus();
    watch(connectionStatus, (status, previousStatus) => {
        if (status === 'connected' && previousStatus !== undefined && previousStatus !== 'connected') {
            refreshAdminSidebarCounts();
        }
    });

    onBeforeUnmount(() => {
        if (countsRefreshTimer !== null) clearTimeout(countsRefreshTimer);
    });
} else if (user?.role === 'borrower') {
    useEcho<BorrowingLifecyclePayload | FineStatusPayload | BookChargePaymentPayload>(
        `App.Models.User.${user.id}`,
        ['.borrowing.lifecycle', '.fine.status.changed', '.book.charge.payment.confirmed'],
        (payload) => {
            const only = new Set(getBorrowingRealtimeProps(payload.activity));
            if (payload.activity === 'return_processed' || payload.activity === 'fine_paid') {
                only.add('unpaidFinesCount');
            }
            if (only.size > 0) router.reload({ only: [...only] });
        },
        [],
        'private',
    );
}
</script>

<template>
    <span class="hidden" aria-hidden="true" />
</template>
