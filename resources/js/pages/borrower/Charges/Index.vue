<script setup lang="ts">
import PaymentReceiptDialog from '@/components/PaymentReceiptDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Receipt } from 'lucide-vue-next';
import { ref } from 'vue';

interface ChargeItem {
    id: number;
    charge_type: 'damage' | 'lost';
    amount: string;
    reason: string;
    status: 'unpaid' | 'paid';
    paid_at: string | null;
    payment: { receipt_number: string; paid_at: string } | null;
    book: { id: number; title: string; author: string; isbn: string };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    charges: {
        data: ChargeItem[];
        links: PaginationLink[];
    };
    outstandingBalance: number;
    filters: {
        status: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Borrower', href: route('borrower.dashboard') }, { title: 'Book Charges' }];

const statusFilter = ref(props.filters.status ?? '');
const receiptOpen = ref(false);
const receiptUrl = ref<string | null>(null);

useBorrowingRealtime(['charges', 'outstandingBalance'], ['book_charge_paid']);

const applyFilter = () => {
    router.get(route('borrower.charges.index'), { status: statusFilter.value || undefined }, { preserveState: true, replace: true });
};

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const openReceipt = (charge: ChargeItem) => {
    receiptUrl.value = route('borrower.charges.receipt', { charge: charge.id });
    receiptOpen.value = true;
};
</script>

<template>
    <Head title="Book Charges" />

    <ShelfFlowLayout title="Damaged & Lost Book Charges" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-surface flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Book Charges</p>
                    <p class="mt-1 text-2xl font-bold text-[#0F172A]">₱{{ outstandingBalance.toFixed(2) }}</p>
                    <p v-if="outstandingBalance > 0" class="mt-1 text-xs text-amber-700">
                        New borrowing requests are blocked until all unpaid charges are settled at the library.
                    </p>
                </div>

                <select
                    v-model="statusFilter"
                    @change="applyFilter"
                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                >
                    <option value="">All Charges</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="paid">Paid</option>
                </select>
            </div>

            <div class="shelf-table-shell">
                <div v-if="charges.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Receipt class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No book charges found</h3>
                    <p class="mt-1 text-sm text-slate-500">You have no damaged or lost book charges.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Type & Reason</th>
                                <th class="px-6 py-3.5">Amount</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Paid Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="charge in charges.data" :key="charge.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ charge.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ charge.book.isbn }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">
                                        {{ charge.charge_type }}
                                    </span>
                                    <p class="mt-1 text-xs text-slate-600">{{ charge.reason }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#0F172A]">₱{{ charge.amount }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :status="charge.status" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(charge.paid_at) }}
                                    <button
                                        v-if="charge.payment"
                                        type="button"
                                        class="mt-1 block text-xs font-medium text-[#2563EB] hover:underline"
                                        @click="openReceipt(charge)"
                                    >
                                        View receipt
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="charges.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in charges.links" :key="link.label">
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
