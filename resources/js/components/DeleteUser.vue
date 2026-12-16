<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

// Components
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const isDeleteDialogOpen = ref(false);
const lastAccountError = ref<string | null>(null);

const form = useForm({
    password: '',
});

const notifyDeletionError = (message: string) => {
    window.dispatchEvent(
        new CustomEvent('shelfflow:notification', {
            detail: { variant: 'error', message },
        }),
    );
};

const deleteUser = (e: Event) => {
    e.preventDefault();

    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: (errors) => {
            const passwordField = document.getElementById('password');
            if (passwordField instanceof HTMLInputElement) passwordField.focus();
            lastAccountError.value = typeof errors.account === 'string' ? errors.account : null;
            const errorMessage =
                errors.password ??
                errors.account ??
                Object.values(errors).find(
                    (message): message is string => typeof message === 'string' && message.trim() !== '',
            );
            if (errorMessage) notifyDeletionError(errorMessage);
        },
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    form.clearErrors();
    form.reset();
};

watch(isDeleteDialogOpen, (isOpen) => {
    form.clearErrors();
    form.reset();
    if (isOpen && lastAccountError.value) {
        notifyDeletionError(lastAccountError.value);
    }
});
</script>

<template>
    <div class="space-y-6">
        <HeadingSmall title="Delete account" description="Delete your account and all of its resources" />
        <div class="delete-account-warning space-y-4 rounded-lg border p-4">
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Warning</p>
                <p class="text-sm">Account deletion is permanent. Your borrowing and financial history will be retained.</p>
            </div>
            <Dialog v-model:open="isDeleteDialogOpen">
                <DialogTrigger as-child>
                    <Button variant="destructive">Delete account</Button>
                </DialogTrigger>
                <DialogContent>
                    <form class="space-y-6" autocomplete="off" @submit="deleteUser">
                        <DialogHeader class="space-y-3">
                            <DialogTitle>Are you sure you want to delete your account?</DialogTitle>
                            <DialogDescription>
                                Please enter your current password to confirm. All currently borrowed books must first be returned or resolved
                                with the library. Pending borrowing requests will be closed, and historical borrowing and financial records will be retained.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only">Password</Label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Password"
                            />
                            <InputError :message="form.errors.password" />
                            <InputError :message="form.errors.account" />
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button type="button" variant="secondary" @click="closeModal"> Cancel </Button>
                            </DialogClose>

                            <Button type="submit" variant="destructive" :disabled="form.processing">
                                Delete account
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
