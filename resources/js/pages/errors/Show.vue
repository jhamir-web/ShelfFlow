<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Home } from 'lucide-vue-next';

const props = defineProps<{
    status: number;
    message: string;
}>();

const title = props.status === 404 ? 'Page not found' : props.status === 403 ? 'Access unavailable' : 'Something went wrong';
</script>

<template>
    <Head :title="title" />

    <main class="flex min-h-screen items-center justify-center bg-background px-5 py-12 text-foreground">
        <section class="w-full max-w-lg rounded-2xl border border-border bg-card p-8 text-center shadow-sm sm:p-10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <BookOpen class="h-7 w-7" aria-hidden="true" />
            </div>
            <p class="mt-6 text-sm font-semibold tracking-widest text-muted-foreground">{{ status }}</p>
            <h1 class="mt-2 text-2xl font-semibold">{{ title }}</h1>
            <p class="mt-3 text-sm leading-6 text-muted-foreground">{{ message }}</p>
            <Link
                href="/"
                class="mt-7 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
            >
                <Home class="h-4 w-4" aria-hidden="true" />
                Return to ShelfFlow
            </Link>
        </section>
    </main>
</template>
