<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, MailCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    email: string;
    resendAvailableAt: number;
}>();

const currentTime = ref(Math.floor(Date.now() / 1000));
let countdownTimer: ReturnType<typeof setInterval> | undefined;

const form = useForm({ otp: '' });
const resendForm = useForm({});
const secondsRemaining = computed(() => Math.max(0, props.resendAvailableAt - currentTime.value));
const countdown = computed(() => {
    const minutes = Math.floor(secondsRemaining.value / 60);
    const seconds = secondsRemaining.value % 60;

    return `${minutes}:${seconds.toString().padStart(2, '0')}`;
});

const updateOtp = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.otp = target.value.replace(/\D/g, '').slice(0, 6);

    if (form.otp.length === 6 && !form.processing) {
        submit();
    }
};

const submit = () => {
    form.post(route('registration.verify'));
};

const resend = () => {
    resendForm.post(route('registration.verify.resend'));
};

onMounted(() => {
    countdownTimer = setInterval(() => {
        currentTime.value = Math.floor(Date.now() / 1000);
    }, 1000);
});

onBeforeUnmount(() => {
    if (countdownTimer) clearInterval(countdownTimer);
});
</script>

<template>
    <AuthLayout title="Verify your email" description="Enter the code we sent to finish creating your borrower account.">
        <Head title="Verify your email" />

        <div class="space-y-6">
            <div class="text-center">
                <div
                    class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-[#DDD7EF] text-[#705FA5] dark:bg-[#4C485E] dark:text-[#B9ACEA]"
                >
                    <MailCheck class="h-6 w-6" aria-hidden="true" />
                </div>
                <h2 class="text-lg font-semibold text-foreground">Check your inbox</h2>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">
                    We sent a six-digit verification code to
                    <span class="font-medium text-foreground">{{ email }}</span
                    >. The code expires in 5 minutes.
                </p>
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="otp" class="text-sm font-medium">Verification code</Label>
                    <Input
                        id="otp"
                        :value="form.otp"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required
                        autofocus
                        placeholder="000000"
                        class="h-12 text-center text-xl font-semibold tracking-[0.5em]"
                        :aria-invalid="Boolean(form.errors.otp)"
                        @input="updateOtp"
                    />
                    <InputError :message="form.errors.otp" />
                </div>

                <Button type="submit" class="h-11 w-full" :disabled="form.processing || form.otp.length !== 6">
                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Verify email
                </Button>
            </form>

            <div class="space-y-3 text-center text-sm text-muted-foreground">
                <p>Didn't receive the email?</p>
                <Button v-if="secondsRemaining === 0" type="button" variant="secondary" :disabled="resendForm.processing" @click="resend">
                    <LoaderCircle v-if="resendForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Resend code
                </Button>
                <p v-else aria-live="polite">You can request another code in {{ countdown }}.</p>
                <InputError :message="resendForm.errors.otp" />
                <TextLink
                    :href="route('registration.verify.cancel')"
                    method="post"
                    as="button"
                    class="mx-auto block text-sm font-medium text-[#705FA5] transition-colors hover:text-[#8170B5] dark:text-[#B9ACEA]"
                >
                    Return to registration
                </TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
