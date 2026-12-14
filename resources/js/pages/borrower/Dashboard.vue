<script setup lang="ts">
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, BookMarked, Clock, Receipt } from 'lucide-vue-next';

interface BookSummary {
    id: number;
    title: string;
    author: string;
    isbn: string;
}

interface Props {
    stats: {
        currentlyBorrowed: number;
        pendingRequests: number;
        overdueBooks: number;
        outstandingFines: number;
        totalReturned: number;
    };
    activeBorrowings: Array<{
        id: number;
        book: BookSummary;
        return_status: string;
        due_date: string | null;
        is_overdue: boolean;
    }>;
    pendingBorrowings: Array<{
        id: number;
        book: BookSummary;
        status: string;
        requested_at: string;
    }>;
    recentActivity: Array<{
        id: number;
        book: BookSummary;
        status: string;
        requested_at: string;
    }>;
    recentlyReturned: Array<{
        id: number;
        book: BookSummary;
        returned_at: string | null;
    }>;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Borrower' },
    { title: 'Dashboard', href: route('borrower.dashboard') },
];

const formatCurrency = (amount: number) => `₱${amount.toFixed(2)}`;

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
    <Head title="Borrower Dashboard" />

    <ShelfFlowLayout title="Borrower Dashboard" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div
                v-if="stats.outstandingFines > 0"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
            >
                You have {{ formatCurrency(stats.outstandingFines) }} in unpaid fines. New borrowing requests are blocked until settled.
            </div>

            <!-- Statistic Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link :href="route('borrower.borrowings.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Currently Borrowed</p>
                        <BookMarked class="h-4 w-4 text-[#2563EB]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.currentlyBorrowed }} / 3</p>
                    <p class="mt-1 text-xs text-slate-500">{{ stats.totalReturned }} returned total</p>
                </Link>

                <Link :href="route('borrower.borrowings.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Requests</p>
                        <Clock class="h-4 w-4 text-amber-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ stats.pendingRequests }}</p>
                    <p class="mt-1 text-xs text-slate-500">Awaiting admin approval</p>
                </Link>

                <Link :href="route('borrower.borrowings.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Overdue Books</p>
                        <AlertTriangle class="h-4 w-4 text-red-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ stats.overdueBooks }}</p>
                    <p class="mt-1 text-xs text-slate-500">₱5 / working day fine</p>
                </Link>

                <Link :href="route('borrower.fines.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Unpaid Fines</p>
                        <Receipt class="h-4 w-4 text-red-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ formatCurrency(stats.outstandingFines) }}</p>
                    <p class="mt-1 text-xs text-slate-500">View fine details</p>
                </Link>
            </div>

            <!-- Currently Borrowed & Pending Requests -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-[#0F172A]">Currently Borrowed Books</h2>
                        <Link :href="route('borrower.borrowings.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                            Manage
                        </Link>
                    </div>

                    <p v-if="activeBorrowings.length === 0" class="py-8 text-center text-sm text-slate-500">
                        You have no currently borrowed books.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="item in activeBorrowings" :key="item.id" class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                <p class="truncate text-xs text-slate-500">Due: {{ formatDate(item.due_date) }}</p>
                            </div>
                            <span
                                :class="[
                                    'shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    item.is_overdue ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700',
                                ]"
                            >
                                {{ item.is_overdue ? 'Overdue' : 'On Time' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-[#0F172A]">Pending Borrowing Requests</h2>
                        <Link :href="route('borrower.books.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                            Browse Books
                        </Link>
                    </div>

                    <p v-if="pendingBorrowings.length === 0" class="py-8 text-center text-sm text-slate-500">
                        No pending borrowing requests.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="req in pendingBorrowings" :key="req.id" class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-[#0F172A]">{{ req.book.title }}</p>
                                <p class="truncate text-xs text-slate-500">Requested {{ formatDate(req.requested_at) }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                Pending
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity & Recently Returned -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="mb-4 text-base font-semibold text-[#0F172A]">Recent Borrowing Activity</h2>
                    <p v-if="recentActivity.length === 0" class="py-6 text-center text-sm text-slate-500">
                        No borrowing activity yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="act in recentActivity" :key="act.id" class="flex items-center justify-between py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-[#0F172A]">{{ act.book.title }}</p>
                                <p class="text-xs text-slate-500">{{ formatDate(act.requested_at) }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                                {{ act.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="mb-4 text-base font-semibold text-[#0F172A]">Recently Returned Books</h2>
                    <p v-if="recentlyReturned.length === 0" class="py-6 text-center text-sm text-slate-500">
                        No returned books yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="ret in recentlyReturned" :key="ret.id" class="flex items-center justify-between py-3 text-sm">
                            <p class="truncate font-medium text-[#0F172A]">{{ ret.book.title }}</p>
                            <span class="shrink-0 text-xs text-slate-500">Returned {{ formatDate(ret.returned_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
