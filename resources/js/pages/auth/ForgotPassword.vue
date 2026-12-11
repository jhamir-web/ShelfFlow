<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout title="Forgot password" description="Enter your email to receive a password reset link">
        <Head title="Forgot password" />

        <div v-if="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-5">
            <div class="grid gap-2">
                <Label for="email" class="text-[#0F172A]">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="off"
                    v-model="form.email"
                    autofocus
                    placeholder="email@example.com"
                    class="h-11 rounded-lg border-slate-300 bg-white text-[#0F172A] focus-visible:ring-[#2563EB]"
                />
                <InputError :message="form.errors.email" />
            </div>

            <Button
                class="h-11 w-full rounded-lg bg-[#2563EB] font-medium text-white hover:bg-[#1D4ED8]"
                :disabled="form.processing"
            >
                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                Email password reset link
            </Button>

            <div class="text-center text-sm text-slate-600">
                Or, return to
                <TextLink :href="route('login')" class="font-medium text-[#2563EB] hover:text-[#1D4ED8]">
                    log in
                </TextLink>
            </div>
        </form>
    </AuthLayout>
</template>
