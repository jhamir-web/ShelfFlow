<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FolderTree, LoaderCircle, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Category {
    id: number;
    name: string;
    description: string | null;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    categories: {
        data: Category[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: route('admin.dashboard') },
    { title: 'Categories' },
];

const search = ref(props.filters.search ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const showFormModal = ref(false);
const editingCategory = ref<Category | null>(null);
const deletingCategory = ref<Category | null>(null);

const form = useForm({
    name: '',
    description: '',
});

const deleteForm = useForm({});

const applySearch = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.categories.index'),
                { search: search.value || undefined },
                {
                    only: ['categories', 'filters'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    ...callbacks,
                },
            ),
        delay,
    );
};

watch(search, () => applySearch(300), { flush: 'sync' });

const clearSearch = () => {
    search.value = '';
    applySearch();
};

const openCreateModal = () => {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
    showFormModal.value = true;
};

const openEditModal = (category: Category) => {
    editingCategory.value = category;
    form.name = category.name;
    form.description = category.description ?? '';
    form.clearErrors();
    showFormModal.value = true;
};

const closeFormModal = () => {
    showFormModal.value = false;
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (editingCategory.value) {
        form.put(route('admin.categories.update', editingCategory.value.id), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        });
    } else {
        form.post(route('admin.categories.store'), {
            preserveScroll: true,
            onSuccess: () => closeFormModal(),
        });
    }
};

const confirmDelete = (category: Category) => {
    deletingCategory.value = category;
};

const closeDeleteModal = () => {
    deletingCategory.value = null;
};

const submitDelete = () => {
    if (!deletingCategory.value) return;

    deleteForm.delete(route('admin.categories.destroy', deletingCategory.value.id), {
        preserveScroll: true,
        onFinish: () => closeDeleteModal(),
    });
};
</script>

<template>
    <Head title="Categories" />

    <ShelfFlowLayout title="Categories" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <!-- Toolbar -->
            <div class="shelf-toolbar sm:flex-row sm:items-center sm:justify-between">
                <form @submit.prevent="applySearch" class="flex w-full max-w-md items-center gap-2">
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            v-model="search"
                            type="text"
                            placeholder="Search categories..."
                            class="h-10 rounded-lg border-slate-300 pl-9 pr-16 text-sm focus-visible:ring-[#2563EB]"
                        />
                        <LoaderCircle
                            v-if="isSearching"
                            class="absolute right-8 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-slate-400"
                            aria-label="Searching categories"
                        />
                        <button
                            v-if="search"
                            type="button"
                            @click="clearSearch"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            aria-label="Clear search"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700">
                        Search
                    </Button>
                </form>
                <Button
                    type="button"
                    @click="openCreateModal"
                    class="h-10 rounded-lg bg-[#2563EB] px-4 font-medium text-white shadow-xs hover:bg-[#1D4ED8]"
                >
                    <Plus class="mr-2 h-4 w-4" />
                    Add Category
                </Button>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">
                Could not load categories. Please try again.
            </p>

            <!-- Table Card -->
            <div class="shelf-table-shell">
                <div v-if="categories.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <FolderTree class="h-6 w-6" />
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No categories found</h3>
                    <p class="mt-1 max-w-sm text-sm text-slate-500">
                        {{ filters.search ? 'Try adjusting your search query.' : 'Get started by creating your first book category.' }}
                    </p>
                    <Button
                        v-if="!filters.search"
                        type="button"
                        @click="openCreateModal"
                        class="mt-5 h-10 rounded-lg bg-[#2563EB] px-4 text-white hover:bg-[#1D4ED8]"
                    >
                        <Plus class="mr-2 h-4 w-4" />
                        Add Category
                    </Button>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Name</th>
                                <th class="px-6 py-3.5">Description</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr v-for="category in categories.data" :key="category.id" class="transition-colors hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-[#0F172A]">
                                    {{ category.name }}
                                </td>
                                <td class="px-6 py-4 text-slate-600">
                                    {{ category.description || '—' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEditModal(category)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            @click="confirmDelete(category)"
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
                    v-if="categories.links.length > 3"
                    class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-6 py-3.5 sm:flex-row"
                >
                    <p class="text-xs text-slate-500">
                        Showing <span class="font-medium text-slate-700">{{ categories.from }}</span> to
                        <span class="font-medium text-slate-700">{{ categories.to }}</span> of
                        <span class="font-medium text-slate-700">{{ categories.total }}</span> categories
                    </p>
                    <div class="flex flex-wrap items-center gap-1">
                        <template v-for="link in categories.links" :key="link.label">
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
        <Transition name="shelf-modal">
            <div
                v-if="showFormModal"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs sm:p-4"
            >
            <div class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-[#0F172A]">
                        {{ editingCategory ? 'Edit Category' : 'Add Category' }}
                    </h2>
                    <button type="button" @click="closeFormModal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="category-name" class="text-sm font-medium text-[#0F172A]">Name</Label>
                        <Input
                            id="category-name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="e.g. Science Fiction"
                            class="h-10 rounded-lg border-slate-300 focus-visible:ring-[#2563EB]"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="category-description" class="text-sm font-medium text-[#0F172A]">
                            Description <span class="text-xs font-normal text-slate-400">(optional)</span>
                        </Label>
                        <textarea
                            id="category-description"
                            v-model="form.description"
                            rows="3"
                            placeholder="Brief description of this category..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="closeFormModal" class="rounded-lg border-slate-300">
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]"
                        >
                            <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ editingCategory ? 'Save Changes' : 'Create Category' }}
                        </Button>
                    </div>
                </form>
            </div>
            </div>
        </Transition>

        <!-- Delete Confirmation Modal -->
        <Transition name="shelf-modal">
            <div
                v-if="deletingCategory"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 backdrop-blur-xs sm:p-4"
            >
            <div class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-sm overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6">
                <h2 class="text-lg font-semibold text-[#0F172A]">Delete Category</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Are you sure you want to delete <span class="font-semibold text-[#0F172A]">{{ deletingCategory.name }}</span>? This action cannot be undone.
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
        </Transition>
    </ShelfFlowLayout>
</template>
