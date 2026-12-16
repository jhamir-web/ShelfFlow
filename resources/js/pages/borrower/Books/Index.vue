<script setup lang="ts">
import BookCoverPreviewModal from '@/components/BookCoverPreviewModal.vue';
import BookCoverThumbnail from '@/components/BookCoverThumbnail.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Eye, LoaderCircle, Search, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface CategoryOption {
    id: number;
    name: string;
}

interface Book {
    id: number;
    title: string;
    isbn: string;
    author: string;
    publisher: string | null;
    publication_year: number | null;
    category?: CategoryOption;
    description: string | null;
    cover_url: string | null;
    total_copies: number;
    available_copies: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    books: {
        data: Book[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    categories: CategoryOption[];
    filters: {
        search: string;
        category_id: string;
    };
    borrowingSummary: {
        activeApprovedCount: number;
        maxActiveBorrowings: number;
        hasUnpaidFines: boolean;
        pendingBookIds: number[];
        approvedBookIds: number[];
        approvedBorrowings: Array<{
            book_id: number;
            borrowing_id: number;
            return_status: 'none' | 'requested' | 'confirmed';
        }>;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Borrower', href: route('borrower.dashboard') }, { title: 'Browse Books' }];

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const selectedBook = ref<Book | null>(null);
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const previewModal = ref<{ open: boolean; src: string | null; alt: string }>({
    open: false,
    src: null,
    alt: '',
});

const openCoverPreview = (src: string | null, title: string) => {
    if (!src) return;
    previewModal.value = {
        open: true,
        src,
        alt: `${title} cover`,
    };
};

const borrowForm = useForm({
    book_id: 0,
});
const returnForm = useForm({});
const returnConfirmationOpen = ref(false);
const bookToReturn = ref<Book | null>(null);
const actionProcessing = computed(() => borrowForm.processing || returnForm.processing);

useBorrowingRealtime(['books', 'borrowingSummary']);

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('borrower.books.index'),
                {
                    search: search.value || undefined,
                    category_id: categoryId.value || undefined,
                },
                {
                    only: ['books', 'filters'],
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

const clearFilters = () => {
    search.value = '';
    categoryId.value = '';
    applyFilters();
};

const requestBorrow = (book: Book) => {
    borrowForm.book_id = book.id;
    borrowForm.post(route('borrower.borrowings.store'), {
        preserveScroll: true,
        onSuccess: () => {
            selectedBook.value = null;
        },
    });
};

const submitReturnRequest = (book: Book) => {
    const borrowingId = approvedBorrowingId(book.id);
    if (!borrowingId) return;

    returnForm.post(route('borrower.borrowings.return-request', borrowingId), {
        preserveScroll: true,
        onSuccess: () => {
            selectedBook.value = null;
            bookToReturn.value = null;
            returnConfirmationOpen.value = false;
        },
    });
};

const handleBookAction = (book: Book) => {
    if (isApproved(book.id)) {
        bookToReturn.value = book;
        returnConfirmationOpen.value = true;
    } else {
        requestBorrow(book);
    }
};

const confirmReturnRequest = () => {
    if (bookToReturn.value) submitReturnRequest(bookToReturn.value);
};

const isPending = (bookId: number) => props.borrowingSummary.pendingBookIds.includes(bookId);
const isApproved = (bookId: number) => props.borrowingSummary.approvedBookIds.includes(bookId);
const approvedBorrowingId = (bookId: number) =>
    props.borrowingSummary.approvedBorrowings.find((borrowing) => borrowing.book_id === bookId)?.borrowing_id ?? null;
const isReturnRequested = (bookId: number) =>
    props.borrowingSummary.approvedBorrowings.find((borrowing) => borrowing.book_id === bookId)?.return_status === 'requested';
const cardBorrowLabel = (book: Book) => {
    if (isApproved(book.id)) return isReturnRequested(book.id) ? 'Return Pending' : 'Return Book';
    if (isPending(book.id)) return 'Pending';
    if (book.available_copies < 1) return 'Unavailable';
    return 'Borrow Book';
};
const detailsBorrowLabel = (book: Book) => {
    if (isApproved(book.id)) return isReturnRequested(book.id) ? 'Return Pending' : 'Return Book';
    if (isPending(book.id)) return 'Request Pending';
    if (book.available_copies < 1) return 'Unavailable';
    return 'Borrow Book';
};
const canBorrow = (book: Book) =>
    book.available_copies > 0 &&
    !props.borrowingSummary.hasUnpaidFines &&
    props.borrowingSummary.activeApprovedCount < props.borrowingSummary.maxActiveBorrowings &&
    !isPending(book.id) &&
    !isApproved(book.id);
const canReturn = (book: Book) => isApproved(book.id) && !isReturnRequested(book.id);
const canPerformAction = (book: Book) => canBorrow(book) || canReturn(book);

watch(
    () => props.books.data,
    (books) => {
        if (!selectedBook.value) return;
        selectedBook.value = books.find((book) => book.id === selectedBook.value?.id) ?? selectedBook.value;
    },
);

let availabilityRefresh: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    availabilityRefresh = setInterval(() => {
        if (document.visibilityState !== 'visible' || isSearching.value) return;
        router.reload({
            only: ['books'],
            preserveState: true,
            preserveScroll: true,
        });
    }, 15000);
});

onBeforeUnmount(() => {
    if (availabilityRefresh) clearInterval(availabilityRefresh);
});
</script>

<template>
    <Head title="Browse Books" />

    <ShelfFlowLayout title="Browse Books" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div
                v-if="borrowingSummary.hasUnpaidFines"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
            >
                You have unpaid fines. New borrowing requests are blocked until fines are settled.
            </div>

            <!-- Search & Category Filter -->
            <div class="shelf-toolbar sm:flex-row sm:items-center sm:justify-between">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-0 flex-1 sm:min-w-[220px]">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search by title, author, or ISBN..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching books"
                        />
                    </div>
                    <select
                        v-model="categoryId"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="">All Categories</option>
                        <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                            {{ cat.name }}
                        </option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Search </Button>
                    <Button
                        v-if="filters.search || filters.category_id"
                        type="button"
                        variant="ghost"
                        @click="clearFilters"
                        class="h-10 rounded-lg text-slate-500"
                    >
                        Reset
                    </Button>
                </form>

                <div class="shrink-0 rounded-xl bg-slate-50 px-3 py-2 text-xs font-medium text-slate-500">
                    Active Borrowings:
                    <span class="font-semibold text-[#0F172A]">
                        {{ borrowingSummary.activeApprovedCount }} / {{ borrowingSummary.maxActiveBorrowings }}
                    </span>
                </div>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">Could not load books. Please try again.</p>

            <!-- Book Grid -->
            <div v-if="books.data.length === 0" class="shelf-surface flex flex-col items-center justify-center px-6 py-16 text-center">
                <BookOpen class="h-10 w-10 text-slate-300" />
                <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No books found</h3>
                <p class="mt-1 text-sm text-slate-500">Try adjusting your search or category filter.</p>
            </div>

            <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <div
                    v-for="book in books.data"
                    :key="book.id"
                    class="shelf-surface flex flex-col overflow-hidden transition-[border-color,box-shadow,transform] duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm"
                >
                    <button
                        v-if="book.cover_url"
                        type="button"
                        @click="openCoverPreview(book.cover_url, book.title)"
                        :aria-label="`Preview cover for ${book.title}`"
                        class="shelf-book-cover-frame h-[200px] cursor-zoom-in bg-[#F1F5F9] p-5 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#2563EB] sm:h-[240px]"
                    >
                        <BookCoverThumbnail :src="book.cover_url" :alt="`${book.title} cover`" class="h-full w-full" />
                    </button>
                    <div v-else class="shelf-book-cover-frame h-[200px] bg-[#F1F5F9] sm:h-[240px]">
                        <BookOpen class="h-12 w-12 text-slate-300" />
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                {{ book.category?.name ?? 'General' }}
                            </span>
                            <span
                                :class="[
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    book.available_copies > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                ]"
                            >
                                {{ book.available_copies }} / {{ book.total_copies }} avail
                            </span>
                        </div>
                        <h3 class="mt-4 line-clamp-2 min-h-12 font-semibold leading-6 text-[#0F172A]">{{ book.title }}</h3>
                        <p class="mt-1 line-clamp-1 text-sm text-slate-500">{{ book.author }}</p>

                        <div class="mt-auto flex items-center gap-2 pt-4">
                            <Button
                                type="button"
                                variant="outline"
                                @click="selectedBook = book"
                                class="h-9 flex-1 rounded-lg border-slate-200 text-xs"
                            >
                                <Eye class="mr-1.5 h-3.5 w-3.5" />
                                Details
                            </Button>
                            <Button
                                type="button"
                                :disabled="!canPerformAction(book) || actionProcessing"
                                @click="handleBookAction(book)"
                                class="h-9 flex-1 rounded-lg bg-[#2563EB] text-xs text-white hover:bg-[#1D4ED8] disabled:bg-slate-200 disabled:text-slate-500"
                            >
                                {{ cardBorrowLabel(book) }}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="books.links.length > 3" class="flex flex-wrap items-center justify-center gap-1 pt-2">
                <template v-for="link in books.links" :key="link.label">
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

        <!-- Book Details Modal -->
        <Transition name="shelf-modal">
            <div v-if="selectedBook" class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4">
                <div
                    class="shelf-modal-panel max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                            <button
                                v-if="selectedBook.cover_url"
                                type="button"
                                @click="openCoverPreview(selectedBook.cover_url, selectedBook.title)"
                                :aria-label="`Preview cover for ${selectedBook.title}`"
                                class="flex h-24 w-16 shrink-0 cursor-zoom-in items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100 transition-transform hover:scale-105 focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
                            >
                                <BookCoverThumbnail :src="selectedBook.cover_url" :alt="`${selectedBook.title} cover`" class="h-24 w-16" />
                            </button>
                            <div
                                v-else
                                class="flex h-24 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100"
                            >
                                <BookOpen class="h-6 w-6 text-slate-300" />
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ selectedBook.category?.name ?? 'General' }}
                                </span>
                                <h2 class="mt-2 break-words text-lg font-bold text-[#0F172A] sm:text-xl">{{ selectedBook.title }}</h2>
                                <p class="text-sm text-slate-600">by {{ selectedBook.author }}</p>
                            </div>
                        </div>
                        <button type="button" @click="selectedBook = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-4 space-y-2 text-sm text-slate-600">
                        <p><span class="font-medium text-[#0F172A]">ISBN:</span> {{ selectedBook.isbn }}</p>
                        <p v-if="selectedBook.publisher"><span class="font-medium text-[#0F172A]">Publisher:</span> {{ selectedBook.publisher }}</p>
                        <p v-if="selectedBook.publication_year">
                            <span class="font-medium text-[#0F172A]">Year:</span> {{ selectedBook.publication_year }}
                        </p>
                        <p>
                            <span class="font-medium text-[#0F172A]">Availability:</span> {{ selectedBook.available_copies }} of
                            {{ selectedBook.total_copies }} copies available
                        </p>
                        <p v-if="selectedBook.description" class="pt-2 leading-relaxed">{{ selectedBook.description }}</p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="selectedBook = null" class="rounded-lg border-slate-300"> Close </Button>
                        <Button
                            type="button"
                            :disabled="!canPerformAction(selectedBook) || actionProcessing"
                            @click="handleBookAction(selectedBook)"
                            class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]"
                        >
                            <LoaderCircle v-if="actionProcessing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ detailsBorrowLabel(selectedBook) }}
                        </Button>
                    </div>
                </div>
            </div>
        </Transition>

        <Dialog v-model:open="returnConfirmationOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Request to return this book?</DialogTitle>
                    <DialogDescription>
                        This sends a return request to the library. The book will remain checked out until library staff confirm its return.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline" :disabled="returnForm.processing">Cancel</Button>
                    </DialogClose>
                    <Button type="button" :disabled="returnForm.processing" @click="confirmReturnRequest">
                        <LoaderCircle v-if="returnForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Confirm return request
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <BookCoverPreviewModal :open="previewModal.open" :src="previewModal.src" :alt="previewModal.alt" @close="previewModal.open = false" />
    </ShelfFlowLayout>
</template>
