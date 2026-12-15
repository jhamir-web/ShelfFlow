<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock, Mail, User } from 'lucide-vue-next';
import { onBeforeUnmount, ref } from 'vue';

const showPassword = ref(false);
const showConfirmPassword = ref(false);
const avatarInput = ref<HTMLInputElement | null>(null);
const avatarPreview = ref<string | null>(null);
let objectUrl: string | null = null;

const form = useForm({
    name: '',
    email: '',
    avatar: null as File | null,
    password: '',
    password_confirmation: '',
});

const handleAvatarChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.avatar = target.files?.[0] ?? null;

    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = form.avatar ? URL.createObjectURL(form.avatar) : null;
    avatarPreview.value = objectUrl;
};

const submit = () => {
    form.post(route('register'), {
        forceFormData: true,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

onBeforeUnmount(() => {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
});
</script>

<template>
    <AuthBase title="Create an account" description="Enter your details below to create your borrower account">
        <Head title="Register" />

        <form @submit.prevent="submit" class="flex flex-col gap-5">
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="name" class="text-sm font-medium text-[#0F172A]">Name</Label>
                    <div class="relative">
                        <User class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="name"
                            type="text"
                            required
                            autofocus
                            tabindex="1"
                            autocomplete="name"
                            v-model="form.name"
                            placeholder="Full name"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                    </div>
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-medium text-[#0F172A]">Email address</Label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="email"
                            type="email"
                            required
                            tabindex="2"
                            autocomplete="email"
                            v-model="form.email"
                            placeholder="email@example.com"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                    </div>
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="avatar" class="text-sm font-medium text-[#0F172A]">Profile picture (optional)</Label>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 text-sm font-semibold text-slate-500">
                            <img v-if="avatarPreview" :src="avatarPreview" alt="Profile picture preview" class="h-full w-full object-cover" />
                            <User v-else class="h-6 w-6" />
                        </div>
                        <input
                            id="avatar"
                            ref="avatarInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            tabindex="3"
                            @change="handleAvatarChange"
                            class="block min-w-0 flex-1 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                        />
                    </div>
                    <p class="text-xs text-slate-500">JPG, PNG, or WebP. Maximum file size: 2 MB. You can add one later in profile settings.</p>
                    <InputError :message="form.errors.avatar" />
                </div>

                <div class="grid gap-2">
                    <Label for="password" class="text-sm font-medium text-[#0F172A]">Password</Label>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            tabindex="4"
                            autocomplete="new-password"
                            v-model="form.password"
                            placeholder="Password"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 pr-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-600"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation" class="text-sm font-medium text-[#0F172A]">Confirm password</Label>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="password_confirmation"
                            :type="showConfirmPassword ? 'text' : 'password'"
                            required
                            tabindex="5"
                            autocomplete="new-password"
                            v-model="form.password_confirmation"
                            placeholder="Confirm password"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 pr-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                        <button
                            type="button"
                            @click="showConfirmPassword = !showConfirmPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-600"
                            :aria-label="showConfirmPassword ? 'Hide password' : 'Show password'"
                        >
                            <EyeOff v-if="showConfirmPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-11 w-full rounded-lg bg-[#2563EB] font-medium text-white shadow-sm shadow-[#2563EB]/25 transition-all duration-150 hover:bg-[#1D4ED8] hover:shadow-md active:scale-[0.99]"
                    tabindex="6"
                    :disabled="form.processing"
                >
                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Create account
                </Button>
            </div>

            <div class="text-center text-sm text-slate-600">
                Already have an account?
                <TextLink :href="route('login')" class="font-medium text-[#2563EB] transition-colors hover:text-[#1D4ED8]" :tabindex="7">
                    Log in
                </TextLink>
            </div>
        </form>
    </AuthBase>
</template>
