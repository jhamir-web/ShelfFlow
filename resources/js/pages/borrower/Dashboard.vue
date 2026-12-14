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
    fineRatePerWorkingDay: number;
    maxActiveBorrowings: number;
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
    { title: 'Borrower', href: route('borrower.dashboard') },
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
        <div class="space-y-8">
            <div
                v-if="stats.outstandingFines > 0"
                class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 sm:items-center"
            >
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 sm:mt-0" />
                <p>You have <strong>{{ formatCurrency(stats.outstandingFines) }}</strong> in unpaid fines. New borrowing requests are blocked until settled.</p>
            </div>

            <section class="space-y-4">
                <div>
                    <p class="shelf-eyebrow">YOUR LIBRARY</p>
                    <h2 class="shelf-section-title mt-1">Welcome back</h2>
                    <p class="mt-1 text-sm text-slate-500">A quick view of your reading and borrowing activity.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Link :href="route('borrower.borrowings.index')" class="shelf-kpi-card">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Currently borrowed</p>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB]"><BookMarked class="h-5 w-5" /></span>
                    </div>
                    <div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-[#0F172A]">{{ stats.currentlyBorrowed }} <span class="text-lg font-medium text-slate-400">/ {{ maxActiveBorrowings }}</span></p>
                        <p class="mt-1 text-xs text-slate-500">{{ stats.totalReturned }} returned in total</p>
                    </div>
                </Link>

                <Link :href="route('borrower.borrowings.index')" class="shelf-kpi-card">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Pending requests</p>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600"><Clock class="h-5 w-5" /></span>
                    </div>
                    <div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-amber-600">{{ stats.pendingRequests }}</p>
                        <p class="mt-1 text-xs text-slate-500">Awaiting admin approval</p>
                    </div>
                </Link>

                <Link :href="route('borrower.borrowings.index')" class="shelf-kpi-card">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Overdue books</p>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-red-600"><AlertTriangle class="h-5 w-5" /></span>
                    </div>
                    <div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-red-600">{{ stats.overdueBooks }}</p>
                        <p class="mt-1 text-xs text-slate-500">₱{{ fineRatePerWorkingDay.toFixed(2) }} per working day</p>
                    </div>
                </Link>

                <Link :href="route('borrower.fines.index')" class="shelf-kpi-card">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Unpaid fines</p>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600"><Receipt class="h-5 w-5" /></span>
                    </div>
                    <div>
                        <p class="mt-3 text-2xl font-semibold tracking-tight text-rose-600">{{ formatCurrency(stats.outstandingFines) }}</p>
                        <p class="mt-1 text-xs text-slate-500">View fine details</p>
                    </div>
                </Link>
                </div>
            </section>

            <!-- Currently Borrowed & Pending Requests -->
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="shelf-content-card">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-[#0F172A]">Currently borrowed books</h2>
                        <Link :href="route('borrower.borrowings.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                            Manage
                        </Link>
                    </div>

                    <p v-if="activeBorrowings.length === 0" class="py-8 text-center text-sm text-slate-500">
                        You have no currently borrowed books.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="item in activeBorrowings" :key="item.id" class="shelf-activity-item">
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

                <div class="shelf-content-card">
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
                        <div v-for="req in pendingBorrowings" :key="req.id" class="shelf-activity-item">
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
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="shelf-content-card">
                    <h2 class="mb-4 text-base font-semibold text-[#0F172A]">Recent Borrowing Activity</h2>
                    <p v-if="recentActivity.length === 0" class="py-6 text-center text-sm text-slate-500">
                        No borrowing activity yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="act in recentActivity" :key="act.id" class="shelf-activity-item">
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

                <div class="shelf-content-card">
                    <h2 class="mb-4 text-base font-semibold text-[#0F172A]">Recently Returned Books</h2>
                    <p v-if="recentlyReturned.length === 0" class="py-6 text-center text-sm text-slate-500">
                        No returned books yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="ret in recentlyReturned" :key="ret.id" class="shelf-activity-item">
                            <p class="truncate font-medium text-[#0F172A]">{{ ret.book.title }}</p>
                            <span class="shrink-0 text-xs text-slate-500">Returned {{ formatDate(ret.returned_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
