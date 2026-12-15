<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TextLink from '@/components/TextLink.vue';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock, Mail } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

defineProps<{ status?: string }>();

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const clearPassword = () => {
    form.reset('password');
    showPassword.value = false;
};

onMounted(() => {
    clearPassword();
    window.addEventListener('pageshow', clearPassword);
});

onBeforeUnmount(() => {
    window.removeEventListener('pageshow', clearPassword);
});

watch(
    () => form.password,
    (password) => {
        if (password.length === 0) showPassword.value = false;
    },
);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
            showPassword.value = false;
        },
    });
};

const togglePasswordVisibility = () => {
    if (form.password.length === 0) {
        showPassword.value = false;
        return;
    }

    showPassword.value = !showPassword.value;
};
</script>

<template>
    <AuthBase title="Log in to your account" description="Enter your email and password below to log in">
        <Head title="Log in" />

        <div v-if="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-700">
            {{ status }}
        </div>

        <form autocomplete="off" @submit.prevent="submit" class="flex flex-col gap-5">
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-medium text-[#0F172A]">Email address</Label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="email"
                            type="email"
                            required
                            autofocus
                            tabindex="1"
                            autocomplete="email"
                            v-model="form.email"
                            placeholder="email@example.com"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                    </div>
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="text-sm font-medium text-[#0F172A]">Password</Label>
                    </div>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            tabindex="2"
                            autocomplete="new-password"
                            v-model="form.password"
                            placeholder="Password"
                            class="h-11 rounded-lg border-slate-300 bg-white pl-10 pr-10 text-[#0F172A] shadow-xs transition-all duration-150 focus-visible:border-[#2563EB] focus-visible:ring-2 focus-visible:ring-[#2563EB]/20"
                        />
                        <button
                            type="button"
                            :disabled="form.password.length === 0"
                            @click="togglePasswordVisibility"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-600 disabled:cursor-not-allowed disabled:opacity-50"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex cursor-pointer items-center space-x-2.5 text-sm text-slate-600">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-11 w-full rounded-lg bg-[#2563EB] font-medium text-white shadow-sm shadow-[#2563EB]/25 transition-all duration-150 hover:bg-[#1D4ED8] hover:shadow-md active:scale-[0.99]"
                    tabindex="4"
                    :disabled="form.processing"
                >
                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Log in
                </Button>
            </div>

            <div class="text-center text-sm text-slate-600">
                Don't have an account?
                <TextLink :href="route('register')" class="font-medium text-[#2563EB] transition-colors hover:text-[#1D4ED8]" :tabindex="5">
                    Sign up
                </TextLink>
            </div>
        </form>
    </AuthBase>
</template>
