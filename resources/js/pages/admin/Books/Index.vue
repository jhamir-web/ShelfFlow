<script setup lang="ts">
import BookCoverPreviewModal from '@/components/BookCoverPreviewModal.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { BookOpen, ImagePlus, LoaderCircle, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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
        availability: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'Books Management' },
];

const page = usePage();
const flashSuccess = computed(() => (page.props.flash as any)?.success as string | undefined);
const deleteError = computed(() => (page.props.errors as any)?.delete as string | undefined);

const search = ref(props.filters.search ?? '');
const categoryId = ref(props.filters.category_id ?? '');
const availability = ref(props.filters.availability ?? '');

const showFormModal = ref(false);
const editingBook = ref<Book | null>(null);
const deletingBook = ref<Book | null>(null);
const coverPreview = ref<string | null>(null);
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
});

const deleteForm = useForm({});

const applyFilters = () => {
    router.get(
        route('admin.books.index'),
        {
            search: search.value || undefined,
            category_id: categoryId.value || undefined,
            availability: availability.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const clearFilters = () => {
    search.value = '';
    categoryId.value = '';
    availability.value = '';
    applyFilters();
};

const openCreateModal = () => {
    editingBook.value = null;
    coverPreview.value = null;
    form.reset();
    form._method = 'POST';
    form.total_copies = 1;
    form.available_copies = 1;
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
    form.clearErrors();
    showFormModal.value = true;
};

const closeFormModal = () => {
    showFormModal.value = false;
    editingBook.value = null;
    coverPreview.value = null;
    form.reset();
    form.clearErrors();
};

const handleCoverChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    form.cover_image = file;
    coverPreview.value = file ? URL.createObjectURL(file) : editingBook.value?.cover_url ?? null;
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
};

const closeDeleteModal = () => {
    deletingBook.value = null;
};

const submitDelete = () => {
    if (!deletingBook.value) return;

    deleteForm.delete(route('admin.books.destroy', deletingBook.value.id), {
        preserveScroll: true,
        onFinish: () => closeDeleteModal(),
    });
};
</script>

<template>
    <Head title="Books Management" />

    <ShelfFlowLayout title="Books Management" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Flash / Error Banners -->
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
            >
                {{ flashSuccess }}
            </div>
            <div
                v-if="deleteError"
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ deleteError }}
            </div>

            <!-- Toolbar -->
            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-[#FFFFFF] p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
                <form @submit.prevent="applyFilters" class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[220px] flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search title, author, or ISBN..."
                            class="h-10 rounded-lg border-slate-300 pl-9 text-sm focus-visible:ring-[#2563EB]"
                        />
                    </div>

                    <select
                        v-model="categoryId"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                        <option value="">All Categories</option>
                        <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                            {{ cat.name }}
                        </option>
                    </select>

                    <select
                        v-model="availability"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                        <option value="">All Availability</option>
                        <option value="available">Available</option>
                        <option value="unavailable">Out of Stock</option>
                    </select>

                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700">
                        Filter
                    </Button>
                    <Button
                        v-if="filters.search || filters.category_id || filters.availability"
                        type="button"
                        variant="ghost"
                        @click="clearFilters"
                        class="h-10 rounded-lg text-slate-500"
                    >
                        Reset
                    </Button>
                </form>

                <Button
                    type="button"
                    @click="openCreateModal"
                    class="h-10 shrink-0 rounded-lg bg-[#2563EB] px-4 font-medium text-white shadow-xs hover:bg-[#1D4ED8]"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Book
                </Button>
            </div>

            <!-- Table Card -->
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-[#FFFFFF] shadow-xs">
                <div v-if="books.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <BookOpen class="h-6 w-6" />
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No books found</h3>
                    <p class="mt-1 max-w-sm text-sm text-slate-500">
                        {{ filters.search || filters.category_id || filters.availability ? 'Try adjusting your search or filters.' : 'Start building your library catalog by adding a book.' }}
                    </p>
                    <Button
                        v-if="!filters.search && !filters.category_id && !filters.availability"
                        type="button"
                        @click="openCreateModal"
                        class="mt-5 h-10 rounded-lg bg-[#2563EB] px-4 text-white hover:bg-[#1D4ED8]"
                    >
                        <Plus class="mr-2 h-4 w-4" />
                        Add Book
                    </Button>
                </div>

                <div v-else class="overflow-x-auto">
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
                                            <img
                                                :src="book.cover_url"
                                                :alt="`${book.title} cover`"
                                                class="h-full w-full object-cover"
                                            />
                                        </button>
                                        <div v-else class="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-100">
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
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            book.available_copies > 0
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-amber-700',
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
                                            type="button"
                                            @click="confirmDelete(book)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="books.links.length > 3"
                    class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5 sm:flex-row"
                >
                    <p class="text-xs text-slate-500">
                        Showing <span class="font-medium text-slate-700">{{ books.from }}</span> to
                        <span class="font-medium text-slate-700">{{ books.to }}</span> of
                        <span class="font-medium text-slate-700">{{ books.total }}</span> books
                    </p>
                    <div class="flex flex-wrap items-center gap-1">
                        <template v-for="link in books.links" :key="link.label">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                :class="[
                                    'rounded-lg px-3 py-1.5 text-xs font-medium transition-colors',
                                    link.active
                                        ? 'bg-[#2563EB] text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                                ]"
                            >
                                <span v-html="link.label" />
                            </Link>
                            <span
                                v-else
                                class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs text-slate-400"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Modal -->
        <div
            v-if="showFormModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="my-8 w-full max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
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
                            <Input id="book-title" v-model="form.title" type="text" required placeholder="Book title" class="h-10 rounded-lg border-slate-300" />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="book-isbn">ISBN</Label>
                            <Input id="book-isbn" v-model="form.isbn" type="text" required placeholder="978-0-00-000000-0" class="h-10 rounded-lg border-slate-300" />
                            <InputError :message="form.errors.isbn" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="book-author">Author</Label>
                            <Input id="book-author" v-model="form.author" type="text" required placeholder="Author name" class="h-10 rounded-lg border-slate-300" />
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
                            <Input id="book-publisher" v-model="form.publisher" type="text" placeholder="Publisher" class="h-10 rounded-lg border-slate-300" />
                            <InputError :message="form.errors.publisher" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="book-year">Publication Year <span class="text-xs font-normal text-slate-400">(optional)</span></Label>
                            <Input id="book-year" v-model="form.publication_year" type="number" min="1000" max="2030" placeholder="2024" class="h-10 rounded-lg border-slate-300" />
                            <InputError :message="form.errors.publication_year" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="book-total">Total Copies</Label>
                                <Input id="book-total" v-model.number="form.total_copies" type="number" min="1" required class="h-10 rounded-lg border-slate-300" />
                                <InputError :message="form.errors.total_copies" />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="book-available">Available</Label>
                                <Input id="book-available" v-model.number="form.available_copies" type="number" min="0" :max="form.total_copies" required class="h-10 rounded-lg border-slate-300" />
                                <InputError :message="form.errors.available_copies" />
                            </div>
                        </div>

                        <div class="grid gap-1.5 sm:col-span-2">
                            <Label for="book-cover">Cover Image <span class="text-xs font-normal text-slate-400">(JPG, PNG, WEBP, max 5MB)</span></Label>
                            <div class="flex items-center gap-4">
                                <div class="flex h-16 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img v-if="coverPreview" :src="coverPreview" alt="Cover preview" class="h-full w-full object-cover" />
                                    <ImagePlus v-else class="h-5 w-5 text-slate-400" />
                                </div>
                                <input
                                    id="book-cover"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="handleCoverChange"
                                    class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                                />
                            </div>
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

                    <div class="flex justify-end gap-2 pt-2">
                        <Button type="button" variant="outline" @click="closeFormModal" class="rounded-lg border-slate-300">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                            <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ editingBook ? 'Save Changes' : 'Add Book' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div
            v-if="deletingBook"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-[#0F172A]">Delete Book</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to delete <span class="font-semibold text-[#0F172A]">{{ deletingBook.title }}</span>? This action cannot be undone.
                </p>

                <div class="mt-6 flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="closeDeleteModal" class="rounded-lg border-slate-300">
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        @click="submitDelete"
                        :disabled="deleteForm.processing"
                        class="rounded-lg bg-red-600 text-white hover:bg-red-700"
                    >
                        <LoaderCircle v-if="deleteForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Delete
                    </Button>
                </div>
            </div>
        </div>

        <BookCoverPreviewModal
            :open="previewModal.open"
            :src="previewModal.src"
            :alt="previewModal.alt"
            @close="previewModal.open = false"
        />
    </ShelfFlowLayout>
</template>
