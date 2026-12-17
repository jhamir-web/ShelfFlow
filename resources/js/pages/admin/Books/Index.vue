<script setup lang="ts">
import BookCoverPreviewModal from '@/components/BookCoverPreviewModal.vue';
import BookCoverThumbnail from '@/components/BookCoverThumbnail.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookMarked, BookOpen, ImagePlus, LayoutGrid, List, LoaderCircle, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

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
    category_id: number;
    category?: CategoryOption;
    description: string | null;
    cover_image: string | null;
    cover_url: string | null;
    total_copies: number;
    available_copies: number;
    archived_at: string | null;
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
    inventory: {
        total_titles: number;
        available_copies: number;
        borrowed_copies: number;
        out_of_stock_titles: number;
    };
    categories: CategoryOption[];
    filters: {
        search: string;
        category_id: string;
        availability: string;
        archived: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Books Management' }];

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const availability = ref(props.filters.availability ?? '');
const archived = ref(props.filters.archived ?? 'active');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const viewMode = ref<'grid' | 'list'>('grid');

const showFormModal = ref(false);
const editingBook = ref<Book | null>(null);
const deletingBook = ref<Book | null>(null);
const coverPreview = ref<string | null>(null);
const coverInput = ref<HTMLInputElement | null>(null);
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

const form = useForm({
    _method: 'POST',
    title: '',
    isbn: '',
    author: '',
    publisher: '',
    publication_year: '',
    category_id: '',
    description: '',
    total_copies: 1,
    available_copies: 1,
    cover_image: null as File | null,
    remove_cover_image: false as boolean,
});

const deleteForm = useForm({});

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.books.index'),
                {
                    search: search.value || undefined,
                    category_id: categoryId.value || undefined,
                    availability: availability.value || undefined,
                    archived: archived.value,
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
    availability.value = '';
    archived.value = 'active';
    applyFilters();
};

const openCreateModal = () => {
    editingBook.value = null;
    coverPreview.value = null;
    form.reset();
    form._method = 'POST';
    form.total_copies = 1;
    form.available_copies = 1;
    form.remove_cover_image = false;
    if (coverInput.value) coverInput.value.value = '';
    form.clearErrors();
    showFormModal.value = true;
};

const openEditModal = (book: Book) => {
    editingBook.value = book;
    coverPreview.value = book.cover_url;
    form._method = 'PUT';
    form.title = book.title;
    form.isbn = book.isbn;
    form.author = book.author;
    form.publisher = book.publisher ?? '';
    form.publication_year = book.publication_year ? String(book.publication_year) : '';
    form.category_id = String(book.category_id);
    form.description = book.description ?? '';
    form.total_copies = book.total_copies;
    form.available_copies = book.available_copies;
    form.cover_image = null;
    form.remove_cover_image = false;
    form.clearErrors();
    if (coverInput.value) coverInput.value.value = '';
    showFormModal.value = true;
};

const closeFormModal = () => {
    showFormModal.value = false;
    editingBook.value = null;
    coverPreview.value = null;
    if (coverInput.value) coverInput.value.value = '';
    form.reset();
    form.clearErrors();
};

const handleCoverChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    form.cover_image = file;
    form.remove_cover_image = false;
    coverPreview.value = file ? URL.createObjectURL(file) : (editingBook.value?.cover_url ?? null);
};

const removeCover = () => {
    form.cover_image = null;
    form.remove_cover_image = true;
    coverPreview.value = null;
    if (coverInput.value) coverInput.value.value = '';
};

const submitForm = () => {
    if (editingBook.value) {
        form.post(route('admin.books.update', editingBook.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        });
    } else {
        form.post(route('admin.books.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        });
    }
};

const confirmDelete = (book: Book) => {
    deletingBook.value = book;
    deleteForm.clearErrors();
};

const closeDeleteModal = () => {
    deletingBook.value = null;
};

const submitDelete = () => {
    if (!deletingBook.value) return;

    deleteForm.delete(route('admin.books.destroy', deletingBook.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeleteModal(),
    });
};

const restoreBook = (book: Book) => {
    router.post(route('admin.books.restore', { book: book.id }), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Books Management" />

    <ShelfFlowLayout title="Books Management" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <section aria-labelledby="inventory-overview-title" class="space-y-4">
                <div>
                    <p class="shelf-eyebrow">COLLECTION</p>
                    <h2 id="inventory-overview-title" class="shelf-section-title mt-1">Inventory overview</h2>
                    <p class="mt-1 text-sm text-slate-500">Current totals across your library catalog.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="shelf-kpi-card min-h-0 flex-row items-center p-4 sm:p-5">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Book titles</p>
                            <p class="mt-1 text-2xl font-semibold text-[#0F172A]">{{ inventory.total_titles }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB]">
                            <BookOpen class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="shelf-kpi-card min-h-0 flex-row items-center p-4 sm:p-5">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Available copies</p>
                            <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ inventory.available_copies }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                            <BookOpen class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="shelf-kpi-card min-h-0 flex-row items-center p-4 sm:p-5">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Borrowed copies</p>
                            <p class="mt-1 text-2xl font-semibold text-[#2563EB]">{{ inventory.borrowed_copies }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#2563EB]">
                            <BookMarked class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="shelf-kpi-card min-h-0 flex-row items-center p-4 sm:p-5">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Out of stock</p>
                            <p class="mt-1 text-2xl font-semibold text-amber-700">{{ inventory.out_of_stock_titles }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-700">
                            <BookOpen class="h-5 w-5" />
                        </span>
                    </div>
                </div>
            </section>

            <div class="shelf-surface p-4 sm:p-5 lg:p-6">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <form
                        @submit.prevent="applyFilters"
                        class="grid min-w-0 flex-1 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1.3fr)_minmax(140px,0.8fr)_minmax(140px,0.8fr)_minmax(140px,0.8fr)_auto]"
                    >
                        <div class="relative min-w-0 sm:col-span-2 xl:col-span-1">
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                v-model="search"
                                type="search"
                                aria-label="Search book title, author, or ISBN"
                                placeholder="Search books by title, author, or ISBN..."
                                class="h-11 rounded-lg border-slate-300 pl-9 pr-9 text-sm focus-visible:ring-[#2563EB]"
                            />
                            <LoaderCircle
                                v-if="isSearching"
                                class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                                aria-label="Searching books"
                            />
                        </div>

                        <select
                            v-model="categoryId"
                            aria-label="Filter by category"
                            @change="applyFilters"
                            class="h-11 min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                        >
                            <option value="">All Categories</option>
                            <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                                {{ cat.name }}
                            </option>
                        </select>

                        <select
                            v-model="availability"
                            aria-label="Filter by availability"
                            @change="applyFilters"
                            class="h-11 min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                        >
                            <option value="">All Availability</option>
                            <option value="available">Available</option>
                            <option value="unavailable">Out of Stock</option>
                        </select>

                        <select
                            v-model="archived"
                            aria-label="Filter by archive status"
                            @change="applyFilters"
                            class="h-11 min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                        >
                            <option value="active">Active Catalog</option>
                            <option value="archived">Archived</option>
                        </select>

                        <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-1">
                            <Button type="submit" variant="outline" class="h-11 rounded-lg border-slate-300 px-4 text-slate-700"> Filter </Button>
                            <Button
                                v-if="filters.search || filters.category_id || filters.availability || filters.archived === 'archived'"
                                type="button"
                                variant="ghost"
                                @click="clearFilters"
                                class="h-11 rounded-lg px-3 text-slate-500"
                            >
                                <X class="mr-1.5 h-4 w-4" />
                                Clear filters
                            </Button>
                        </div>
                    </form>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center xl:shrink-0">
                        <div
                            role="group"
                            aria-label="Book inventory view"
                            class="inline-flex w-fit items-center rounded-lg border border-slate-200 bg-slate-50 p-1"
                        >
                            <button
                                type="button"
                                :aria-pressed="viewMode === 'grid'"
                                @click="viewMode = 'grid'"
                                :class="[
                                    'inline-flex h-9 items-center gap-2 rounded-md px-3 text-sm font-medium',
                                    viewMode === 'grid' ? 'bg-white text-[#2563EB] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]',
                                ]"
                            >
                                <LayoutGrid class="h-4 w-4" />
                                Grid
                            </button>
                            <button
                                type="button"
                                :aria-pressed="viewMode === 'list'"
                                @click="viewMode = 'list'"
                                :class="[
                                    'inline-flex h-9 items-center gap-2 rounded-md px-3 text-sm font-medium',
                                    viewMode === 'list' ? 'bg-white text-[#2563EB] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]',
                                ]"
                            >
                                <List class="h-4 w-4" />
                                List
                            </button>
                        </div>
                        <Button
                            v-if="filters.archived === 'active'"
                            type="button"
                            @click="openCreateModal"
                            class="h-11 rounded-lg bg-[#2563EB] px-4 font-medium text-white shadow-xs hover:bg-[#1D4ED8]"
                        >
                            <Plus class="mr-2 h-4 w-4" />
                            Add Book
                        </Button>
                    </div>
                </div>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">
                Could not load books. Please try again.
            </p>

            <div v-if="books.data.length === 0" class="shelf-surface flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <BookOpen class="h-6 w-6" />
                </div>
                <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No books found</h3>
                <p class="mt-1 max-w-sm text-sm text-slate-500">
                    {{
                        filters.search || filters.category_id || filters.availability || filters.archived === 'archived'
                            ? 'Try adjusting your search or filters.'
                            : 'Start building your library catalog by adding a book.'
                    }}
                </p>
                <Button
                    v-if="!filters.search && !filters.category_id && !filters.availability && filters.archived === 'active'"
                    type="button"
                    @click="openCreateModal"
                    class="mt-5 h-10 rounded-lg bg-[#2563EB] px-4 text-white hover:bg-[#1D4ED8]"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Book
                </Button>
            </div>

            <div v-else-if="viewMode === 'grid'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                <article
                    v-for="book in books.data"
                    :key="book.id"
                    class="shelf-surface group flex min-w-0 flex-col overflow-hidden transition-[border-color,box-shadow,transform] duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-sm"
                >
                    <button
                        v-if="book.cover_url"
                        type="button"
                        @click="openCoverPreview(book.cover_url, book.title)"
                        :aria-label="`Preview cover for ${book.title}`"
                        class="shelf-book-cover-frame h-[200px] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#2563EB] md:h-[240px]"
                    >
                        <BookCoverThumbnail :src="book.cover_url" :alt="`${book.title} cover`" class="h-full w-full" />
                    </button>
                    <div v-else class="shelf-book-cover-frame h-[200px] bg-[#F1F5F9] md:h-[240px]">
                        <BookOpen class="h-12 w-12 text-slate-300" />
                    </div>

                    <div class="flex flex-1 flex-col gap-4 p-5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="max-w-[60%] truncate rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                {{ book.category?.name ?? 'Uncategorized' }}
                            </span>
                            <span v-if="book.archived_at" class="shrink-0 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700">
                                Archived
                            </span>
                            <span
                                v-else
                                :class="[
                                    'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                                    book.available_copies > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                ]"
                            >
                                {{ book.available_copies > 0 ? 'Available' : 'Out of stock' }}
                            </span>
                        </div>

                        <div class="min-w-0">
                            <h3 class="line-clamp-2 min-h-12 font-semibold leading-6 text-[#0F172A]">{{ book.title }}</h3>
                            <p class="mt-1 truncate text-sm text-slate-600">{{ book.author }}</p>
                        </div>

                        <p class="truncate font-mono text-xs text-slate-500" :title="`ISBN ${book.isbn}`">ISBN {{ book.isbn }}</p>

                        <dl class="grid grid-cols-2 gap-2">
                            <div class="rounded-lg bg-slate-50 p-2.5">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Available</dt>
                                <dd class="mt-0.5 text-base font-semibold text-[#0F172A]">{{ book.available_copies }}</dd>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-2.5">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Total copies</dt>
                                <dd class="mt-0.5 text-base font-semibold text-[#0F172A]">{{ book.total_copies }}</dd>
                            </div>
                        </dl>

                        <div class="mt-auto grid grid-cols-2 gap-2 pt-1">
                            <button
                                type="button"
                                @click="openEditModal(book)"
                                :aria-label="`Edit ${book.title}`"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border border-slate-200 px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#2563EB]/30"
                            >
                                <Pencil class="h-4 w-4" />
                                Edit
                            </button>
                            <button
                                v-if="book.archived_at"
                                type="button"
                                @click="restoreBook(book)"
                                :aria-label="`Restore ${book.title} to catalog`"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border border-emerald-200 px-3 text-sm font-medium text-emerald-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-300"
                            >
                                Restore
                            </button>
                            <button
                                v-else
                                type="button"
                                @click="confirmDelete(book)"
                                :aria-label="`Remove ${book.title} from catalog`"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300"
                            >
                                <Trash2 class="h-4 w-4" />
                                Remove
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="shelf-table-shell overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Book</th>
                            <th class="px-6 py-3.5">ISBN</th>
                            <th class="px-6 py-3.5">Category</th>
                            <th class="px-6 py-3.5">Copies</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="book in books.data" :key="book.id" class="transition-colors hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3.5">
                                    <button
                                        v-if="book.cover_url"
                                        type="button"
                                        @click="openCoverPreview(book.cover_url, book.title)"
                                        :aria-label="`Preview cover for ${book.title}`"
                                        class="flex h-12 w-9 shrink-0 cursor-zoom-in items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-100 transition-transform hover:scale-105 focus:outline-none focus:ring-2 focus:ring-[#2563EB]"
                                    >
                                        <BookCoverThumbnail :src="book.cover_url" :alt="`${book.title} cover`" class="h-12 w-9" />
                                    </button>
                                    <div
                                        v-else
                                        class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-100"
                                    >
                                        <BookOpen class="h-4 w-4 text-slate-400" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-[#0F172A]">{{ book.title }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ book.author }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-slate-600">
                                {{ book.isbn }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ book.category?.name ?? '—' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-slate-700">
                                <span class="font-semibold text-[#0F172A]">{{ book.available_copies }}</span>
                                <span class="text-slate-400"> / {{ book.total_copies }}</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span v-if="book.archived_at" class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    Archived
                                </span>
                                <span
                                    v-else
                                    :class="[
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                        book.available_copies > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                                    ]"
                                >
                                    {{ book.available_copies > 0 ? 'Available' : 'Out of Stock' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(book)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <button
                                        v-if="book.archived_at"
                                        type="button"
                                        @click="restoreBook(book)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 px-2.5 py-1.5 text-xs font-medium text-emerald-700 transition-colors hover:bg-emerald-50"
                                    >
                                        Restore
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        @click="confirmDelete(book)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        Remove
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="books.links.length > 3" class="shelf-surface flex flex-col items-center justify-between gap-3 p-4 sm:flex-row sm:px-6">
                <p class="text-xs text-slate-500">
                    Showing <span class="font-medium text-slate-700">{{ books.from }}</span> to
                    <span class="font-medium text-slate-700">{{ books.to }}</span> of
                    <span class="font-medium text-slate-700">{{ books.total }}</span> books
                </p>
                <div class="flex flex-wrap items-center justify-center gap-1">
                    <template v-for="link in books.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-medium transition-colors',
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

        <!-- Create / Edit Modal -->
        <Transition name="shelf-modal">
            <div
                v-if="showFormModal"
                class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 sm:p-4"
            >
                <div
                    class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:my-8 sm:p-6"
                >
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-[#0F172A]">
                            {{ editingBook ? 'Edit Book' : 'Add Book' }}
                        </h2>
                        <button type="button" @click="closeFormModal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-1.5 sm:col-span-2">
                                <Label for="book-title">Title</Label>
                                <Input
                                    id="book-title"
                                    v-model="form.title"
                                    type="text"
                                    required
                                    placeholder="Book title"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="form.errors.title" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="book-isbn">ISBN</Label>
                                <Input
                                    id="book-isbn"
                                    v-model="form.isbn"
                                    type="text"
                                    required
                                    placeholder="978-0-00-000000-0"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="form.errors.isbn" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="book-author">Author</Label>
                                <Input
                                    id="book-author"
                                    v-model="form.author"
                                    type="text"
                                    required
                                    placeholder="Author name"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="form.errors.author" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="book-category">Category</Label>
                                <select
                                    id="book-category"
                                    v-model="form.category_id"
                                    required
                                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                                >
                                    <option value="" disabled>Select category</option>
                                    <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                                        {{ cat.name }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.category_id" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="book-publisher">Publisher <span class="text-xs font-normal text-slate-400">(optional)</span></Label>
                                <Input
                                    id="book-publisher"
                                    v-model="form.publisher"
                                    type="text"
                                    placeholder="Publisher"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="form.errors.publisher" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="book-year">Publication Year <span class="text-xs font-normal text-slate-400">(optional)</span></Label>
                                <Input
                                    id="book-year"
                                    v-model="form.publication_year"
                                    type="number"
                                    min="1000"
                                    max="2030"
                                    placeholder="2024"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="form.errors.publication_year" />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="grid gap-1.5">
                                    <Label for="book-total">Total Copies</Label>
                                    <Input
                                        id="book-total"
                                        v-model.number="form.total_copies"
                                        type="number"
                                        min="1"
                                        required
                                        class="h-10 rounded-lg border-slate-300"
                                    />
                                    <InputError :message="form.errors.total_copies" />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="book-available">Available</Label>
                                    <Input
                                        id="book-available"
                                        v-model.number="form.available_copies"
                                        type="number"
                                        min="0"
                                        :max="form.total_copies"
                                        required
                                        class="h-10 rounded-lg border-slate-300"
                                    />
                                    <InputError :message="form.errors.available_copies" />
                                </div>
                            </div>

                            <div class="grid gap-1.5 sm:col-span-2">
                                <Label for="book-cover"
                                    >Cover Image <span class="text-xs font-normal text-slate-400">(JPG, PNG, WEBP, max 5MB)</span></Label
                                >
                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex h-16 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                                    >
                                        <img v-if="coverPreview" :src="coverPreview" alt="Cover preview" class="h-full w-full object-cover" />
                                        <ImagePlus v-else class="h-5 w-5 text-slate-400" />
                                    </div>
                                    <input
                                        ref="coverInput"
                                        id="book-cover"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        @change="handleCoverChange"
                                        class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                                    />
                                </div>
                                <Button
                                    v-if="editingBook?.cover_url && !form.remove_cover_image && !form.cover_image"
                                    type="button"
                                    variant="outline"
                                    class="w-fit rounded-lg border-slate-300"
                                    @click="removeCover"
                                >
                                    <X class="mr-2 h-4 w-4" />
                                    Remove current cover
                                </Button>
                                <p v-else-if="form.remove_cover_image" class="text-xs text-slate-500">The cover will be removed when changes are saved.</p>
                                <InputError :message="form.errors.cover_image" />
                            </div>

                            <div class="grid gap-1.5 sm:col-span-2">
                                <Label for="book-description">Description <span class="text-xs font-normal text-slate-400">(optional)</span></Label>
                                <textarea
                                    id="book-description"
                                    v-model="form.description"
                                    rows="3"
                                    placeholder="Brief synopsis..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                                />
                                <InputError :message="form.errors.description" />
                            </div>
                        </div>

                        <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                            <Button type="button" variant="outline" @click="closeFormModal" class="rounded-lg border-slate-300"> Cancel </Button>
                            <Button type="submit" :disabled="form.processing" class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                {{ editingBook ? 'Save Changes' : 'Add Book' }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <!-- Delete Confirmation Modal -->
        <Transition name="shelf-modal">
            <div
                v-if="deletingBook"
                class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 sm:p-4"
            >
                <div
                    class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-sm overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6"
                >
                    <h2 class="text-lg font-semibold text-[#0F172A]">Remove Book from Catalog</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Remove <span class="font-semibold text-[#0F172A]">{{ deletingBook.title }}</span> from the active catalog?
                        Books with borrowing records will be archived so borrower and payment history is preserved.
                    </p>

                    <InputError :message="deleteForm.errors.delete" class="mt-3" />

                    <div class="mt-6 flex justify-end gap-2">
                        <Button type="button" variant="outline" @click="closeDeleteModal" class="rounded-lg border-slate-300"> Cancel </Button>
                        <Button
                            type="button"
                            @click="submitDelete"
                            :disabled="deleteForm.processing"
                            class="rounded-lg bg-red-600 text-white hover:bg-red-700"
                        >
                            <LoaderCircle v-if="deleteForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Remove
                        </Button>
                    </div>
                </div>
            </div>
        </Transition>

        <BookCoverPreviewModal :open="previewModal.open" :src="previewModal.src" :alt="previewModal.alt" @close="previewModal.open = false" />
    </ShelfFlowLayout>
</template>
