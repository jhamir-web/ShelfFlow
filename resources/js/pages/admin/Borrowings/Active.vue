<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { BookMarked, LoaderCircle, RotateCcw, Search } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';

interface ActiveBorrowing {
    id: number;
    status: string;
    return_status: string;
    borrowed_at: string | null;
    due_date: string | null;
    is_overdue: boolean;
    borrower_name: string | null;
    borrower_email: string | null;
    user: { id: number; name: string; email: string } | null;
    book: { id: number; title: string; author: string; isbn: string };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    borrowings: {
        data: ActiveBorrowing[];
        links: PaginationLink[];
    };
    filters: {
        search: string;
        filter: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Active Borrowings' }];

const search = ref(props.filters.search ?? '');
const filter = ref(props.filters.filter ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.borrowings.active'),
                {
                    search: search.value || undefined,
                    filter: filter.value || undefined,
                },
                {
                    only: ['borrowings', 'filters'],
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
    <Head title="Active Borrowings" />

    <ShelfFlowLayout title="Active Borrowings" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center sm:justify-between">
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
                            aria-label="Searching active borrowings"
                        />
                    </div>
                    <select
                        v-model="filter"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Active</option>
                        <option value="overdue">Overdue Only</option>
                        <option value="on_time">On Time Only</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>

                <Link
                    :href="route('admin.returns.index')"
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-[#2563EB] px-4 text-sm font-medium text-white hover:bg-[#1D4ED8]"
                >
                    <RotateCcw class="h-4 w-4" />
                    Return Management
                </Link>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">
                Could not load active borrowings. Please try again.
            </p>

            <div class="shelf-table-shell">
                <div v-if="borrowings.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <BookMarked class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No active borrowings</h3>
                    <p class="mt-1 text-sm text-slate-500">Currently issued and unreturned books will appear here.</p>
                </div>

                <template v-else>
                    <TransitionGroup appear name="borrowing-card" tag="div" class="space-y-4 p-4 lg:hidden">
                        <article
                            v-for="item in borrowings.data"
                            :key="item.id"
                            class="shelf-surface space-y-4 p-4 transition-[opacity,transform,box-shadow] duration-200 hover:shadow-sm"
                        >
                            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Borrower</p>
                                    <p class="mt-1 break-words text-sm font-medium text-[#0F172A]">{{ item.user?.name ?? item.borrower_name ?? 'Deleted borrower' }}</p>
                                    <p class="break-all text-xs text-slate-500">{{ item.user?.email ?? item.borrower_email ?? 'Account deleted' }}</p>
                                </div>

                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Book</p>
                                    <p class="mt-1 break-words text-sm font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                    <p class="mt-1 break-words text-sm text-slate-700">{{ item.book.author }}</p>
                                    <p class="break-all text-xs text-slate-500">ISBN {{ item.book.isbn }}</p>
                                </div>

                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Issued</p>
                                    <p class="mt-1 text-sm text-slate-700">{{ formatDate(item.borrowed_at) }}</p>
                                </div>

                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Due date</p>
                                    <p class="mt-1 text-sm text-slate-700">{{ formatDate(item.due_date) }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-end justify-between gap-3 border-t border-slate-100 pt-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Borrowing status</p>
                                    <p class="mt-1 text-sm font-medium capitalize text-[#0F172A]">
                                        {{ item.status === 'approved' ? 'Active' : item.status }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Due status</p>
                                    <span
                                        :class="[
                                            'mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                            item.is_overdue ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700',
                                        ]"
                                    >
                                        {{ item.is_overdue ? 'Overdue' : 'On Time' }}
                                    </span>
                                </div>
                            </div>
                        </article>
                    </TransitionGroup>

                    <div class="hidden overflow-x-auto lg:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-3.5">Borrower</th>
                                    <th class="px-6 py-3.5">Book</th>
                                    <th class="px-6 py-3.5">Issued</th>
                                    <th class="px-6 py-3.5">Due Date</th>
                                    <th class="px-6 py-3.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr v-for="item in borrowings.data" :key="item.id" class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-[#0F172A]">{{ item.user?.name ?? item.borrower_name ?? 'Deleted borrower' }}</p>
                                        <p class="text-xs text-slate-500">{{ item.user?.email ?? item.borrower_email ?? 'Account deleted' }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                        <p class="text-xs text-slate-500">{{ item.book.isbn }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.borrowed_at) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.due_date) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span
                                            :class="[
                                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                item.is_overdue ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700',
                                            ]"
                                        >
                                            {{ item.is_overdue ? 'Overdue' : 'On Time' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <div
                    v-if="borrowings.links.length > 3"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5"
                >
                    <template v-for="link in borrowings.links" :key="link.label">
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
