<script setup lang="ts">
import PaymentReceiptDialog from '@/components/PaymentReceiptDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Receipt } from 'lucide-vue-next';
import { ref } from 'vue';

interface FineItem {
    id: number;
    overdue_days: number;
    amount: string;
    status: 'unpaid' | 'paid';
    paid_at: string | null;
    borrowing: {
        id: number;
        due_date: string | null;
        returned_at: string | null;
        book: {
            id: number;
            title: string;
            author: string;
            isbn: string;
        };
    };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    fines: {
        data: FineItem[];
        links: PaginationLink[];
    };
    outstandingBalance: number;
    filters: {
        status: string;
    };
}

const props = defineProps<Props>();
useBorrowingRealtime(['fines', 'outstandingBalance'], ['return_processed', 'fine_paid']);

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Borrower', href: route('borrower.dashboard') }, { title: 'My Fines' }];

const statusFilter = ref(props.filters.status ?? '');
const receiptOpen = ref(false);
const receiptUrl = ref<string | null>(null);

const applyFilter = () => {
    router.get(route('borrower.fines.index'), { status: statusFilter.value || undefined }, { preserveState: true, replace: true });
};

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const openReceipt = (fine: FineItem) => {
    receiptUrl.value = route('borrower.fines.receipt', { fine: fine.id });
    receiptOpen.value = true;
};
</script>

<template>
    <Head title="My Fines" />

    <ShelfFlowLayout title="My Fines" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-surface flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Balance</p>
                    <p class="mt-1 text-2xl font-bold text-[#0F172A]">₱{{ outstandingBalance.toFixed(2) }}</p>
                    <p v-if="outstandingBalance > 0" class="mt-1 text-xs text-amber-700">
                        New borrowing requests are blocked until all unpaid fines are settled at the library.
                    </p>
                </div>

                <select
                    v-model="statusFilter"
                    @change="applyFilter"
                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                >
                    <option value="">All Fines</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="paid">Paid</option>
                </select>
            </div>

            <div class="shelf-table-shell">
                <div v-if="fines.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Receipt class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No fines found</h3>
                    <p class="mt-1 text-sm text-slate-500">You have no overdue fine records.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Overdue Days</th>
                                <th class="px-6 py-3.5">Amount</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Paid Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="fine in fines.data" :key="fine.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ fine.borrowing.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ fine.borrowing.book.isbn }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-700">
                                    {{ fine.overdue_days }} working {{ fine.overdue_days === 1 ? 'day' : 'days' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#0F172A]">₱{{ fine.amount }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :status="fine.status" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(fine.paid_at) }}
                                    <button
                                        v-if="fine.status === 'paid' && fine.paid_at"
                                        type="button"
                                        class="mt-1 block text-xs font-medium text-[#2563EB] hover:underline"
                                        @click="openReceipt(fine)"
                                    >
                                        View receipt
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="fines.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in fines.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-medium',
                                link.active ? 'bg-[#2563EB] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                            ]"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-400" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>

        <PaymentReceiptDialog v-model:open="receiptOpen" :receipt-url="receiptUrl" />
    </ShelfFlowLayout>
</template>
