<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { FileBarChart } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    summary: {
        totalRequests: number;
        approved: number;
        returned: number;
        rejected: number;
        pending: number;
        overdueActive: number;
        damagedReturns: number;
        lostReturns: number;
        finesCollected: number;
        finesUnpaid: number;
        chargesCollected: number;
        chargesUnpaid: number;
        totalCollected: number;
        totalOutstanding: number;
        totalBooks: number;
        totalCopies: number;
        availableCopies: number;
    };
    transactions: Array<{
        id: number;
        status: string;
        condition: string | null;
        requested_at: string;
        due_date: string | null;
        returned_at: string | null;
        user: { name: string; email: string };
        book: { title: string; isbn: string };
    }>;
    filters: {
        start_date: string;
        end_date: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'Reports' },
];

const startDate = ref(props.filters.start_date ?? '');
const endDate = ref(props.filters.end_date ?? '');

const applyFilters = () => {
    router.get(
        route('admin.reports.index'),
        {
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    startDate.value = '';
    endDate.value = '';
    applyFilters();
};

const formatCurrency = (val: number) => `₱${val.toFixed(2)}`;

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Reports" />

    <ShelfFlowLayout title="Reports" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Date Range Filter -->
            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:flex-row sm:items-end sm:justify-between">
                <form @submit.prevent="applyFilters" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Start Date</label>
                        <Input v-model="startDate" type="date" class="h-10 rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">End Date</label>
                        <Input v-model="endDate" type="date" class="h-10 rounded-lg border-slate-300" />
                    </div>
                    <Button type="submit" class="h-10 rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                        Apply Range
                    </Button>
                    <Button
                        v-if="filters.start_date || filters.end_date"
                        type="button"
                        variant="outline"
                        @click="resetFilters"
                        class="h-10 rounded-lg border-slate-300"
                    >
                        Reset
                    </Button>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Borrowing Volume</p>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ summary.totalRequests }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ summary.approved }} active • {{ summary.returned }} returned • {{ summary.pending }} pending
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Collected</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ formatCurrency(summary.totalCollected) }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Fines {{ formatCurrency(summary.finesCollected) }} • Charges {{ formatCurrency(summary.chargesCollected) }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Outstanding</p>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ formatCurrency(summary.totalOutstanding) }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Fines {{ formatCurrency(summary.finesUnpaid) }} • Charges {{ formatCurrency(summary.chargesUnpaid) }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Inventory & Condition</p>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ summary.availableCopies }} / {{ summary.totalCopies }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ summary.damagedReturns }} damaged • {{ summary.lostReturns }} lost
                    </p>
                </div>
            </div>

            <!-- Transactions Table -->
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-semibold text-[#0F172A]">Borrowing Transactions</h2>
                </div>

                <div v-if="transactions.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <FileBarChart class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No transactions in range</h3>
                    <p class="mt-1 text-sm text-slate-500">Try clearing or adjusting the date filters.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5">Condition</th>
                                <th class="px-6 py-3.5">Requested</th>
                                <th class="px-6 py-3.5">Returned</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ tx.user.name }}</p>
                                    <p class="text-xs text-slate-500">{{ tx.user.email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ tx.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ tx.book.isbn }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 capitalize text-slate-700">{{ tx.status }}</td>
                                <td class="whitespace-nowrap px-6 py-4 capitalize text-slate-600">{{ tx.condition ?? '—' }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(tx.requested_at) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(tx.returned_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
