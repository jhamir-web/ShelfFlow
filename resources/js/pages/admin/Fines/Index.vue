<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, LoaderCircle, Receipt, Search } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface FineItem {
    id: number;
    overdue_days: number;
    amount: string;
    status: 'unpaid' | 'paid';
    paid_at: string | null;
    user: {
        id: number;
        name: string;
        email: string;
    } | null;
    borrowing: {
        id: number;
        borrower_name: string | null;
        borrower_email: string | null;
        book: {
            id: number;
            title: string;
            isbn: string;
        };
    };
    recorder?: {
        id: number;
        name: string;
    } | null;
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
    summary: {
        totalUnpaid: number;
        totalPaid: number;
    };
    filters: {
        status: string;
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'Fines' },
];

const status = ref(props.filters.status ?? '');
const search = ref(props.filters.search ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const payForm = useForm({});

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.fines.index'),
                {
                    status: status.value || undefined,
                    search: search.value || undefined,
                },
                {
                    only: ['fines', 'filters'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    ...callbacks,
                },
            ),
        delay,
    );
};

watch(search, () => applyFilters(300), { flush: 'sync' });

const markPaid = (id: number) => {
    payForm.post(route('admin.fines.pay', id), { preserveScroll: true });
};

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Fine Management" />

    <ShelfFlowLayout title="Fine Management" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Unpaid Fines</p>
                    <p class="mt-1 text-2xl font-bold text-red-600">₱{{ summary.totalUnpaid.toFixed(2) }}</p>
                </div>
                <div class="shelf-surface p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Collected</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600">₱{{ summary.totalPaid.toFixed(2) }}</p>
                </div>
            </div>

            <div class="shelf-toolbar sm:flex-row sm:items-center">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search borrower or book..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching fines"
                        />
                    </div>
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700">
                        Filter
                    </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">
                Could not load fines. Please try again.
            </p>

            <div class="shelf-table-shell">
                <div v-if="fines.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <Receipt class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No fines found</h3>
                    <p class="mt-1 text-sm text-slate-500">Generated overdue fines will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Overdue</th>
                                <th class="px-6 py-3.5">Amount</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="fine in fines.data" :key="fine.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ fine.user?.name ?? fine.borrowing.borrower_name ?? 'Deleted borrower' }}</p>
                                    <p class="text-xs text-slate-500">{{ fine.user?.email ?? fine.borrowing.borrower_email ?? 'Account deleted' }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-[#0F172A]">{{ fine.borrowing.book.title }}</p>
                                    <p class="text-xs text-slate-500">{{ fine.borrowing.book.isbn }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ fine.overdue_days }} {{ fine.overdue_days === 1 ? 'day' : 'days' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-[#0F172A]">
                                    ₱{{ fine.amount }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span
                                        :class="[
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                                            fine.status === 'unpaid' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700',
                                        ]"
                                    >
                                        {{ fine.status }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <Button
                                        v-if="fine.status === 'unpaid'"
                                        type="button"
                                        size="sm"
                                        :disabled="payForm.processing"
                                        @click="markPaid(fine.id)"
                                        class="h-8 rounded-lg bg-[#2563EB] px-3 text-xs text-white hover:bg-[#1D4ED8]"
                                    >
                                        <Check class="mr-1.5 h-3.5 w-3.5" />
                                        Record Payment
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">
                                        Paid {{ formatDate(fine.paid_at) }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="fines.links.length > 3" class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5">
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
    </ShelfFlowLayout>
</template>
