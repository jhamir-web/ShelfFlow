<script setup lang="ts">
import BookCoverThumbnail from '@/components/BookCoverThumbnail.vue';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, BookMarked, BookOpen, ClipboardList, Library, Receipt, RotateCcw, Users } from 'lucide-vue-next';

interface Props {
    borrowingPeriodDays: number;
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
        borrower_name: string | null;
        borrower_email: string | null;
        user: { id: number; name: string; email: string } | null;
        book: { id: number; title: string; isbn: string; cover_url: string | null };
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
        cover_url: string | null;
        available_copies: number;
        total_copies: number;
        borrowings_count: number;
    }>;
}

defineProps<Props>();

useBorrowingRealtime(['stats', 'recentTransactions']);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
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
        <div class="space-y-8">
            <section class="space-y-4">
                <div>
                    <p class="shelf-eyebrow">LIBRARY OVERVIEW</p>
                    <h2 class="shelf-section-title mt-1">At a glance</h2>
                    <p class="mt-1 text-sm text-slate-500">A current view of your collection, members, and circulation.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Link
                        :href="route('admin.books.index')"
                        class="shelf-kpi-card bg-gradient-to-br from-[#FDFDFF] to-[#C6C5B9] dark:from-[#546A7B] dark:to-[#393D3F]"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-500">Book titles</p>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB]"
                                ><BookOpen class="h-5 w-5"
                            /></span>
                        </div>
                        <div>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-[#0F172A]">{{ stats.totalBooks }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ stats.availableCopies }} copies available</p>
                        </div>
                    </Link>

                    <Link :href="route('admin.borrowers.index')" class="shelf-kpi-card">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-500">Borrowers</p>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-accent text-accent-foreground"
                                ><Users class="h-5 w-5"
                            /></span>
                        </div>
                        <div>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-[#0F172A]">{{ stats.totalBorrowers }}</p>
                            <p class="mt-1 text-xs text-slate-500">Registered accounts</p>
                        </div>
                    </Link>

                    <Link :href="route('admin.borrowings.active')" class="shelf-kpi-card">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-500">Currently borrowed</p>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-accent text-accent-foreground"
                                ><BookMarked class="h-5 w-5"
                            /></span>
                        </div>
                        <div>
                            <p class="mt-3 text-3xl font-semibold tracking-tight text-[#0F172A]">{{ stats.currentlyBorrowed }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ stats.overdueBorrowings }} overdue</p>
                        </div>
                    </Link>

                    <Link :href="route('admin.fines.index')" class="shelf-kpi-card">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-500">Outstanding fines</p>
                            <span class="shelf-danger-emphasis flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50"
                                ><Receipt class="h-5 w-5"
                            /></span>
                        </div>
                        <div>
                            <p class="shelf-danger-emphasis mt-3 text-2xl font-semibold tracking-tight">
                                {{ formatCurrency(stats.outstandingFines) }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">Unpaid overdue fines</p>
                        </div>
                    </Link>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Link :href="route('admin.books.index')" class="shelf-metric-card flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Available copies</p>
                            <p class="mt-1 text-xl font-semibold text-emerald-600">{{ stats.availableCopies }}</p>
                        </div>
                        <Library class="h-5 w-5 text-emerald-600" />
                    </Link>
                    <Link :href="route('admin.borrowings.index')" class="shelf-metric-card flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Borrow requests</p>
                            <p class="mt-1 text-xl font-semibold text-amber-600">{{ stats.pendingBorrowRequests }}</p>
                        </div>
                        <ClipboardList class="h-5 w-5 text-amber-600" />
                    </Link>
                    <Link :href="route('admin.returns.index')" class="shelf-metric-card flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Pending returns</p>
                            <p class="mt-1 text-xl font-semibold text-[#2563EB]">{{ stats.pendingReturnRequests }}</p>
                        </div>
                        <RotateCcw class="h-5 w-5 text-[#2563EB]" />
                    </Link>
                    <Link :href="route('admin.returns.index')" class="shelf-metric-card flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Overdue borrowings</p>
                            <p class="shelf-danger-emphasis mt-1 text-xl font-semibold">{{ stats.overdueBorrowings }}</p>
                        </div>
                        <AlertTriangle class="shelf-danger-emphasis h-5 w-5" />
                    </Link>
                </div>
            </section>

            <!-- Activity & Popular Books -->
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
                <!-- Recent Borrowing Transactions -->
                <div class="shelf-content-card xl:col-span-2">
                    <div class="mb-5 flex items-center justify-between gap-3">
                        <div>
                            <p class="shelf-eyebrow">CIRCULATION</p>
                            <h2 class="mt-1 text-base font-semibold text-[#0F172A]">Recent borrowing activity</h2>
                        </div>
                        <Link
                            :href="route('admin.borrowings.index')"
                            class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
                        >
                            View all
                        </Link>
                    </div>

                    <p v-if="recentTransactions.length === 0" class="py-8 text-center text-sm text-slate-500">No borrowing transactions yet.</p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="tx in recentTransactions" :key="tx.id" class="shelf-activity-item">
                            <BookCoverThumbnail :src="tx.book.cover_url" :alt="`${tx.book.title} cover`" class="w-11" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-[#0F172A]">{{ tx.book.title }}</p>
                                <p class="mt-0.5 truncate text-xs text-slate-500">
                                    {{ tx.user?.name ?? tx.borrower_name ?? 'Deleted borrower' }} <span aria-hidden="true">·</span>
                                    {{ formatDate(tx.requested_at) }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium capitalize text-slate-700">
                                {{ tx.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Popular Books -->
                <div class="shelf-content-card">
                    <div class="mb-5 flex items-center justify-between gap-3">
                        <div>
                            <p class="shelf-eyebrow">COLLECTION</p>
                            <h2 class="mt-1 text-base font-semibold text-[#0F172A]">Popular books</h2>
                        </div>
                        <Link
                            :href="route('admin.books.index')"
                            class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
                        >
                            Catalog
                        </Link>
                    </div>

                    <p v-if="popularBooks.length === 0" class="py-8 text-center text-sm text-slate-500">No books in catalog yet.</p>
                    <div v-else class="divide-y divide-slate-100">
                        <div v-for="(book, index) in popularBooks" :key="book.id" class="flex items-center gap-3 py-3">
                            <div class="relative shrink-0">
                                <BookCoverThumbnail :src="book.cover_url" :alt="`${book.title} cover`" class="w-12" />
                                <span
                                    class="absolute -left-2 -top-2 z-10 flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground ring-2 ring-card"
                                >
                                    {{ String(index + 1).padStart(2, '0') }}
                                </span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F172A]">{{ book.title }}</p>
                                <p class="truncate text-xs text-slate-500">{{ book.author }}</p>
                            </div>
                            <span class="ml-auto shrink-0 text-right">
                                <strong class="block text-sm font-semibold text-[#0F172A]">{{ book.borrowings_count }}</strong>
                                <span class="text-[11px] text-slate-500">loans</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Borrower Registrations -->
            <div class="shelf-content-card">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <p class="shelf-eyebrow">COMMUNITY</p>
                        <h2 class="mt-1 text-base font-semibold text-[#0F172A]">Recent borrower registrations</h2>
                    </div>
                    <Link
                        :href="route('admin.borrowers.index')"
                        class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-[#2563EB] hover:bg-blue-50"
                    >
                        View borrowers
                    </Link>
                </div>

                <p v-if="recentBorrowers.length === 0" class="py-6 text-center text-sm text-slate-500">No borrowers registered yet.</p>
                <div v-else class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="borrower in recentBorrowers" :key="borrower.id" class="flex min-w-0 items-center gap-3 rounded-xl bg-slate-50 p-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-[#2563EB]"
                        >
                            {{ borrower.name.charAt(0).toUpperCase() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#0F172A]">{{ borrower.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ borrower.email }}</p>
                        </div>
                        <time :datetime="borrower.created_at" class="shrink-0 text-right text-[11px] leading-4 text-slate-500">
                            {{ formatDate(borrower.created_at) }}
                        </time>
                    </div>
                </div>
            </div>
        </div>
    </ShelfFlowLayout>
</template>
