<script setup lang="ts">
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BookMarked,
    BookOpen,
    ClipboardList,
    Library,
    Receipt,
    RotateCcw,
    Users,
} from 'lucide-vue-next';

interface Props {
    stats: {
        totalBorrowers: number;
        totalBooks: number;
        availableCopies: number;
        currentlyBorrowed: number;
        pendingBorrowRequests: number;
        pendingReturnRequests: number;
        overdueBorrowings: number;
        outstandingFines: number;
    };
    recentTransactions: Array<{
        id: number;
        status: string;
        return_status: string;
        requested_at: string;
        due_date: string | null;
        user: { id: number; name: string; email: string };
        book: { id: number; title: string; isbn: string };
    }>;
    recentBorrowers: Array<{
        id: number;
        name: string;
        email: string;
        created_at: string;
    }>;
    popularBooks: Array<{
        id: number;
        title: string;
        author: string;
        isbn: string;
        available_copies: number;
        total_copies: number;
        borrowings_count: number;
    }>;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin' },
    { title: 'Dashboard', href: route('admin.dashboard') },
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
    <Head title="Admin Dashboard" />

    <ShelfFlowLayout title="Admin Dashboard" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Statistic Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Borrowers</p>
                        <Users class="h-4 w-4 text-[#2563EB]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.totalBorrowers }}</p>
                    <p class="mt-1 text-xs text-slate-500">Registered borrower accounts</p>
                </div>

                <Link :href="route('admin.books.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Books</p>
                        <BookOpen class="h-4 w-4 text-[#2563EB]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.totalBooks }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ stats.availableCopies }} available copies</p>
                </Link>

                <Link :href="route('admin.borrowings.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Currently Borrowed</p>
                        <BookMarked class="h-4 w-4 text-[#2563EB]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-[#0F172A]">{{ stats.currentlyBorrowed }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ stats.pendingBorrowRequests }} pending requests</p>
                </Link>

                <Link :href="route('admin.returns.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Returns</p>
                        <RotateCcw class="h-4 w-4 text-[#2563EB]" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-[#2563EB]">{{ stats.pendingReturnRequests }}</p>
                    <p class="mt-1 text-xs text-slate-500">Awaiting physical confirmation</p>
                </Link>

                <Link :href="route('admin.books.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Available Copies</p>
                        <Library class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ stats.availableCopies }}</p>
                    <p class="mt-1 text-xs text-slate-500">Ready for borrowing</p>
                </Link>

                <Link :href="route('admin.borrowings.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Borrow Requests</p>
                        <ClipboardList class="h-4 w-4 text-amber-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ stats.pendingBorrowRequests }}</p>
                    <p class="mt-1 text-xs text-slate-500">Pending admin approval</p>
                </Link>

                <Link :href="route('admin.returns.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Overdue Borrowings</p>
                        <AlertTriangle class="h-4 w-4 text-red-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ stats.overdueBorrowings }}</p>
                    <p class="mt-1 text-xs text-slate-500">Past 3-working-day due date</p>
                </Link>

                <Link :href="route('admin.fines.index')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Outstanding Fines</p>
                        <Receipt class="h-4 w-4 text-red-600" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ formatCurrency(stats.outstandingFines) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Unpaid overdue fines</p>
                </Link>
            </div>

            <!-- Activity & Popular Books -->
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Recent Borrowing Transactions -->
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-[#0F172A]">Recent Borrowing Transactions</h2>
                        <Link :href="route('admin.borrowings.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                            View all
                        </Link>
                    </div>

                    <p v-if="recentTransactions.length === 0" class="py-8 text-center text-sm text-slate-500">
                        No borrowing transactions yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="tx in recentTransactions" :key="tx.id" class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-[#0F172A]">{{ tx.book.title }}</p>
                                <p class="truncate text-xs text-slate-500">{{ tx.user.name }} • {{ formatDate(tx.requested_at) }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                                {{ tx.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Popular Books -->
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-[#0F172A]">Popular Books</h2>
                        <Link :href="route('admin.books.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                            Catalog
                        </Link>
                    </div>

                    <p v-if="popularBooks.length === 0" class="py-8 text-center text-sm text-slate-500">
                        No books in catalog yet.
                    </p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="book in popularBooks" :key="book.id" class="flex items-center justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-[#0F172A]">{{ book.title }}</p>
                                <p class="truncate text-xs text-slate-500">{{ book.author }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-[#2563EB]/10 px-2.5 py-0.5 text-xs font-semibold text-[#2563EB]">
                                {{ book.borrowings_count }} borrows
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Borrower Registrations -->
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-[#0F172A]">Recent Borrower Registrations</h2>
                    <Link :href="route('admin.categories.index')" class="text-xs font-medium text-[#2563EB] hover:underline">
                        Manage Categories
                    </Link>
                </div>

                <p v-if="recentBorrowers.length === 0" class="py-6 text-center text-sm text-slate-500">
                    No borrowers registered yet.
                </p>
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="borrower in recentBorrowers" :key="borrower.id" class="flex items-center justify-between py-3 text-sm">
                        <div>
                            <p class="font-medium text-[#0F172A]">{{ borrower.name }}</p>
                            <p class="text-xs text-slate-500">{{ borrower.email }}</p>
                        </div>
                        <span class="text-xs text-slate-500">Joined {{ formatDate(borrower.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
