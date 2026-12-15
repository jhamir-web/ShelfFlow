<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ShelfFlowLayout from '@/layouts/ShelfFlowLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
    className?: string;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: '/settings/profile',
    },
];

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user as User);
const avatarInput = ref<HTMLInputElement | null>(null);
const selectedAvatarPreview = ref<string | null>(null);
let objectUrl: string | null = null;

const form = useForm({
    _method: 'PATCH',
    name: user.value.name,
    email: user.value.email,
    avatar: null as File | null,
    remove_avatar: false,
});

const avatarPreview = computed(() => {
    if (form.remove_avatar) return null;
    return selectedAvatarPreview.value ?? user.value.avatar ?? null;
});

const initials = computed(
    () =>
        form.name
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .map((part) => part.charAt(0))
            .slice(0, 2)
            .join('')
            .toUpperCase() || 'U',
);

const releasePreview = () => {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null;
};

const handleAvatarChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.avatar = target.files?.[0] ?? null;
    form.remove_avatar = false;
    releasePreview();
    objectUrl = form.avatar ? URL.createObjectURL(form.avatar) : null;
    selectedAvatarPreview.value = objectUrl;
};

const removeAvatar = () => {
    form.avatar = null;
    form.remove_avatar = true;
    selectedAvatarPreview.value = null;
    releasePreview();
    if (avatarInput.value) avatarInput.value.value = '';
};

const submit = () => {
    form.post(route('profile.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;
            selectedAvatarPreview.value = null;
            releasePreview();
            if (avatarInput.value) avatarInput.value.value = '';
        },
    });
};

onBeforeUnmount(releasePreview);
</script>

<template>
    <ShelfFlowLayout title="Profile settings" :breadcrumbs="breadcrumbs">
        <Head title="Profile settings" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Profile information" description="Update your name, email address, and profile photo" />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="avatar">Profile picture</Label>
                        <div class="flex flex-wrap items-center gap-4">
                            <div
                                class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-xl font-semibold text-muted-foreground"
                            >
                                <img v-if="avatarPreview" :src="avatarPreview" :alt="`${form.name} profile picture`" class="h-full w-full object-cover" />
                                <span v-else>{{ initials }}</span>
                            </div>
                            <div class="min-w-0 space-y-2">
                                <input
                                    id="avatar"
                                    ref="avatarInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="handleAvatarChange"
                                    class="block w-full max-w-sm text-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium file:text-foreground hover:file:bg-accent"
                                />
                                <p class="text-xs text-muted-foreground">JPG, PNG, or WebP. Maximum file size: 2 MB.</p>
                                <Button v-if="user.avatar || form.avatar" type="button" variant="outline" size="sm" @click="removeAvatar">
                                    Remove picture
                                </Button>
                            </div>
                        </div>
                        <InputError class="mt-1" :message="form.errors.avatar" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="Full name" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autocomplete="username"
                            placeholder="Email address"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="mt-2 text-sm text-neutral-800">
                            Your email address is unverified.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="focus:outline-hidden rounded-md text-sm text-neutral-600 underline hover:text-neutral-900 focus:ring-2 focus:ring-offset-2"
                            >
                                Click here to re-send the verification email.
                            </Link>
                        </p>

                        <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            A new verification link has been sent to your email address.
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing">Save</Button>
                    </div>
                </form>
            </div>

            <DeleteUser v-if="user.role === 'borrower'" />
        </SettingsLayout>
    </ShelfFlowLayout>
</template>
