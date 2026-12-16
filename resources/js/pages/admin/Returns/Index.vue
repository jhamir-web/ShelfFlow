<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useBorrowingRealtime } from '@/composables/useBorrowingRealtime';
import { useDebouncedInertiaSearch } from '@/composables/useDebouncedInertiaSearch';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, LoaderCircle, RotateCcw, Search, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

interface ReturnItem {
    id: number;
    status: string;
    return_status: 'none' | 'requested' | 'confirmed';
    due_date: string | null;
    returned_at: string | null;
    inspection_image_urls?: string[];
    borrower_name: string | null;
    borrower_email: string | null;
    user: {
        id: number;
        name: string;
        email: string;
    } | null;
    book: {
        id: number;
        title: string;
        isbn: string;
        available_copies: number;
        total_copies: number;
    };
    fine?: {
        id: number;
        overdue_days: number;
        amount: string;
        status: 'unpaid' | 'paid';
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    borrowings: {
        data: ReturnItem[];
        links: PaginationLink[];
    };
    filters: {
        filter: string;
        search: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: route('admin.dashboard') }, { title: 'Return Management' }];

const filter = ref(props.filters.filter ?? 'requested');
const search = ref(props.filters.search ?? '');
const { isLoading: isSearching, hasError: searchFailed, visit: scheduleSearch } = useDebouncedInertiaSearch();
const inspectingItem = ref<ReturnItem | null>(null);
const selectedInspectionImage = ref<string | null>(null);
const photoPreviews = ref<{ file: File; url: string }[]>([]);
const photoSelectionError = ref('');

useBorrowingRealtime(['borrowings']);

const confirmForm = useForm({
    condition: 'good' as 'good' | 'damaged' | 'lost',
    penalty_amount: '',
    reason: '',
    inspection_notes: '',
    photos: [] as File[],
});

const clearPhotoPreviews = () => {
    photoPreviews.value.forEach(({ url }) => URL.revokeObjectURL(url));
    photoPreviews.value = [];
    confirmForm.photos = [];
    photoSelectionError.value = '';
};

const handlePhotoSelect = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';

    if (photoPreviews.value.length + files.length > 5) {
        photoSelectionError.value = 'You can attach up to five photos.';
        return;
    }

    photoSelectionError.value = '';
    photoPreviews.value.push(...files.map((file) => ({ file, url: URL.createObjectURL(file) })));
    confirmForm.photos = photoPreviews.value.map(({ file }) => file);
};

const removePhoto = (index: number) => {
    const [removed] = photoPreviews.value.splice(index, 1);
    URL.revokeObjectURL(removed.url);
    confirmForm.photos = photoPreviews.value.map(({ file }) => file);
};

const applyFilters = (delay = 0) => {
    scheduleSearch(
        (callbacks) =>
            router.get(
                route('admin.returns.index'),
                {
                    filter: filter.value || undefined,
                    search: search.value || undefined,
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

const openInspectModal = (item: ReturnItem) => {
    clearPhotoPreviews();
    inspectingItem.value = item;
    confirmForm.reset();
    confirmForm.condition = 'good';
    confirmForm.clearErrors();
};

watch(
    () => confirmForm.condition,
    (condition) => {
        if (condition !== 'damaged') clearPhotoPreviews();
    },
);

const submitConfirmReturn = () => {
    if (!inspectingItem.value) return;

    confirmForm.post(route('admin.returns.confirm', inspectingItem.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            inspectingItem.value = null;
        },
    });
};

const formatDate = (value: string | null) => {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

onBeforeUnmount(clearPhotoPreviews);
</script>

<template>
    <Head title="Return Management" />

    <ShelfFlowLayout title="Return Management" :breadcrumbs="breadcrumbs">
        <div class="space-y-6">
            <div class="shelf-toolbar sm:flex-row sm:items-center">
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
                            aria-label="Searching return records"
                        />
                    </div>
                    <select
                        v-model="filter"
                        @change="applyFilters"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                    >
                        <option value="requested">Pending Return Requests</option>
                        <option value="overdue">Overdue Borrowings</option>
                        <option value="confirmed">Confirmed Returns</option>
                        <option value="all">All Active & Returned</option>
                    </select>
                    <Button type="submit" variant="outline" class="h-10 rounded-lg border-slate-300 text-slate-700"> Filter </Button>
                </form>
            </div>
            <p v-if="searchFailed" role="alert" class="text-sm text-red-600">Could not load return records. Please try again.</p>

            <div class="shelf-table-shell">
                <div v-if="borrowings.data.length === 0" class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <RotateCcw class="h-10 w-10 text-slate-300" />
                    <h3 class="mt-4 text-base font-semibold text-[#0F172A]">No return records found</h3>
                    <p class="mt-1 text-sm text-slate-500">Pending return requests and overdue books will appear here.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3.5">Borrower</th>
                                <th class="px-6 py-3.5">Book</th>
                                <th class="px-6 py-3.5">Due Date</th>
                                <th class="px-6 py-3.5">Return Status</th>
                                <th class="px-6 py-3.5">Fine</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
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
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ formatDate(item.due_date) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge
                                        :status="
                                            item.return_status === 'confirmed'
                                                ? 'returned'
                                                : item.return_status === 'requested'
                                                  ? 'pending'
                                                  : 'active'
                                        "
                                        :label="
                                            item.return_status === 'none'
                                                ? 'Borrowed'
                                                : item.return_status === 'requested'
                                                  ? 'Return requested'
                                                  : 'Returned'
                                        "
                                    />
                                    <button
                                        v-for="(image, index) in item.inspection_image_urls"
                                        :key="image"
                                        type="button"
                                        class="mr-2 mt-1 text-xs font-medium text-[#2563EB] hover:underline"
                                        @click="selectedInspectionImage = image"
                                    >
                                        View damage photo {{ index + 1 }}
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-700">
                                    <div v-if="item.fine" class="flex items-center justify-end gap-2">
                                        <span class="font-medium text-red-600">₱{{ item.fine.amount }}</span>
                                        <StatusBadge :status="item.fine.status" />
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <Button
                                        v-if="item.status === 'approved'"
                                        type="button"
                                        size="sm"
                                        @click="openInspectModal(item)"
                                        class="h-8 rounded-lg bg-[#2563EB] px-3 text-xs text-white hover:bg-[#1D4ED8]"
                                    >
                                        <CheckCircle2 class="mr-1.5 h-3.5 w-3.5" />
                                        Inspect & Confirm
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">Returned {{ formatDate(item.returned_at) }}</span>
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

        <!-- Return Inspection Modal -->
        <Transition name="shelf-modal">
            <div
                v-if="inspectingItem"
                class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-3 sm:p-4"
            >
                <div
                    class="shelf-modal-panel my-4 max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:p-6"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-[#0F172A]">Inspect & Confirm Return</h2>
                            <p class="text-xs text-slate-500">
                                {{ inspectingItem.book.title }} •
                                {{ inspectingItem.user?.name ?? inspectingItem.borrower_name ?? 'Deleted borrower' }}
                            </p>
                        </div>
                        <button type="button" @click="inspectingItem = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <form @submit.prevent="submitConfirmReturn" class="space-y-4">
                        <div class="grid gap-1.5">
                            <Label for="return-condition">Book Condition</Label>
                            <select
                                id="return-condition"
                                v-model="confirmForm.condition"
                                class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                            >
                                <option value="good">Good (Restore 1 available copy)</option>
                                <option value="damaged">Damaged (Do not restore copy)</option>
                                <option value="lost">Lost (Do not restore copy)</option>
                            </select>
                            <InputError :message="confirmForm.errors.condition" />
                        </div>

                        <template v-if="confirmForm.condition !== 'good'">
                            <div class="grid gap-1.5">
                                <Label for="penalty-amount">Penalty Amount (₱)</Label>
                                <Input
                                    id="penalty-amount"
                                    v-model="confirmForm.penalty_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    placeholder="e.g. 250.00"
                                    class="h-10 rounded-lg border-slate-300"
                                />
                                <InputError :message="confirmForm.errors.penalty_amount" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="charge-reason">Reason / Description</Label>
                                <textarea
                                    id="charge-reason"
                                    v-model="confirmForm.reason"
                                    rows="2"
                                    required
                                    placeholder="Describe the damage or loss..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                                />
                                <InputError :message="confirmForm.errors.reason" />
                            </div>
                        </template>

                        <div v-if="confirmForm.condition === 'damaged'" class="grid gap-1.5">
                            <Label for="return-photos">Damage photos <span class="text-red-600">*</span></Label>
                            <Input
                                id="return-photos"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                class="h-auto cursor-pointer rounded-lg border-slate-300 py-2"
                                @change="handlePhotoSelect"
                            />
                            <p class="text-xs text-slate-500">Attach 1–5 photos, up to 5 MB each. JPG, PNG, or WebP.</p>
                            <InputError :message="confirmForm.errors.photos" />
                            <p v-if="photoSelectionError" role="alert" class="text-sm text-red-600">{{ photoSelectionError }}</p>
                            <div v-if="photoPreviews.length" class="grid grid-cols-3 gap-2">
                                <div v-for="(photo, index) in photoPreviews" :key="photo.url" class="relative">
                                    <img :src="photo.url" alt="Damage photo preview" class="h-24 w-full rounded-md object-cover" />
                                    <button
                                        type="button"
                                        :aria-label="`Remove damage photo ${index + 1}`"
                                        class="absolute right-1 top-1 rounded-full bg-slate-900/75 p-1 text-white hover:bg-slate-900"
                                        @click="removePhoto(index)"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="inspection-notes">Inspection Notes <span class="text-xs font-normal text-slate-400">(optional)</span></Label>
                            <textarea
                                id="inspection-notes"
                                v-model="confirmForm.inspection_notes"
                                rows="2"
                                placeholder="Optional notes..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                            />
                            <InputError :message="confirmForm.errors.inspection_notes" />
                        </div>

                        <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                            <Button type="button" variant="outline" @click="inspectingItem = null" class="rounded-lg border-slate-300">
                                Cancel
                            </Button>
                            <Button type="submit" :disabled="confirmForm.processing" class="rounded-lg bg-[#2563EB] text-white hover:bg-[#1D4ED8]">
                                <LoaderCircle v-if="confirmForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Confirm Return
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>

        <Transition name="shelf-modal">
            <div
                v-if="selectedInspectionImage"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/80 p-4"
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
