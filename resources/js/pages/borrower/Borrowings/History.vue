<script setup lang="ts">
import BookCoverThumbnail from '@/components/BookCoverThumbnail.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { History, LoaderCircle, Search, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface HistoryItem {
    id: number;
    status: 'pending' | 'approved' | 'rejected' | 'returned';
    return_status: string;
    requested_at: string | null;
    borrowed_at: string | null;
    due_date: string | null;
    returned_at: string | null;
    condition: 'good' | 'damaged' | 'lost' | null;
    inspection_notes: string | null;
    inspection_image_urls: string[];
    rejection_reason: string | null;
    is_overdue: boolean;
    book: {
        id: number;
        title: string;
        author: string;
        isbn: string;
        cover_url: string | null;
    };
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    borrowings: {
        data: HistoryItem[];
        links: PaginationLink[];
    };
    filters: {
        status: string;
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Borrower', href: route('borrower.dashboard') }, { title: 'Borrowing History' }];

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const selectedInspectionImage = ref<string | null>(null);

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('borrower.history.index'),
                {
                    search: search.value || undefined,
                    status: status.value || undefined,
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

const badgeLabel = (item: HistoryItem) => {
    if (item.is_overdue) return 'Overdue (Active)';
    if (item.status === 'approved') return 'Issued (Active)';
    if (item.status === 'returned') return 'Returned (Completed)';
    return item.status;
};
</script>

<template>
    <Head title="Borrowing History" />

    <ShelfFlowLayout title="Borrowing History" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search by book title or ISBN..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching borrowing history"
                        />
                    </div>
                    <select
                        v-model="status"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Active / Issued</option>
                        <option value="overdue">Overdue</option>
                        <option value="returned">Returned</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">Could not load borrowing history. Please try again.</p>

            <div class="shelf-table-shell">
                <div v-if="borrowings.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <History class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No borrowing history</h3>
                    <p class="mt-1 text-sm text-slate-500">Your past and active borrowing records will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Requested</th>
                                <th class="px-6 py-3.5">Issued</th>
                                <th class="px-6 py-3.5">Due Date</th>
                                <th class="px-6 py-3.5">Returned</th>
                                <th class="px-6 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="item in borrowings.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <BookCoverThumbnail :src="item.book.cover_url" :alt="`${item.book.title} cover`" class="h-12 w-9" />
                                        <div>
                                            <p class="font-medium text-[#0F172A]">{{ item.book.title }}</p>
                                            <p class="text-xs text-slate-500">{{ item.book.author }} • {{ item.book.isbn }}</p>
                                            <p v-if="item.condition" class="mt-1 text-xs capitalize text-slate-600">
                                                Return condition: {{ item.condition }}
                                            </p>
                                            <p v-if="item.inspection_notes" class="mt-1 max-w-xs text-xs text-slate-500">
                                                {{ item.inspection_notes }}
                                            </p>
                                            <button
                                                v-for="(image, index) in item.inspection_image_urls"
                                                :key="image"
                                                type="button"
                                                class="mr-2 mt-1 text-xs font-medium text-[#2563EB] hover:underline"
                                                @click="selectedInspectionImage = image"
                                            >
                                                View damage photo {{ index + 1 }}
                                            </button>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.requested_at) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.borrowed_at) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.due_date) }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">{{ formatDate(item.returned_at) }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :status="item.is_overdue ? 'overdue' : item.status" :label="badgeLabel(item)" />
                                    <p v-if="item.rejection_reason" class="mt-1 max-w-xs whitespace-normal text-xs text-slate-600">
                                        Reason: {{ item.rejection_reason }}
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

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

        <Transition name="shelf-modal">
            <div
                v-if="selectedInspectionImage"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4"
                @click.self="selectedInspectionImage = null"
            >
                <button
                    type="button"
                    aria-label="Close image preview"
                    class="absolute right-5 top-5 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                    @click="selectedInspectionImage = null"
                >
                    <X class="h-5 w-5" />
                </button>
                <img :src="selectedInspectionImage" alt="Damage inspection evidence" class="max-h-[90vh] max-w-full rounded-lg object-contain" />
            </div>
        </Transition>
    </ShelfFlowLayout>
</template>
