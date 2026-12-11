<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="min-h-dvh bg-[#F1F5F9] text-[#0F172A] lg:grid lg:grid-cols-2">
        <!-- Left Panel (Desktop) -->
        <div class="relative hidden flex-col justify-between overflow-hidden bg-[#0F172A] p-12 text-white lg:flex">
            <div class="relative z-10">
                <Link :href="route('home')" class="inline-flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#2563EB] text-white shadow-sm">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            <path d="M8 7h8" />
                            <path d="M8 11h6" />
                        </svg>
                    </div>
                    <span class="text-xl font-bold tracking-tight">ShelfFlow</span>
                </Link>
            </div>

            <!-- Minimalist Book SVG Illustration -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-8">
                <svg class="h-64 w-64 text-[#60A5FA]" viewBox="0 0 240 240" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="24" y="44" width="192" height="152" rx="16" fill="#1E293B" stroke="#334155" stroke-width="2" />
                    <path d="M120 68V172" stroke="#60A5FA" stroke-width="2.5" stroke-linecap="round" />
                    <path d="M48 64C72 64 96 68 120 76C144 68 168 64 192 64V164C168 164 144 168 120 176C96 168 72 164 48 164V64Z" fill="#0F172A" stroke="#60A5FA" stroke-width="2.5" stroke-linejoin="round" />
                    <path d="M66 90H102" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                    <path d="M66 108H96" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                    <path d="M66 126H102" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                    <path d="M138 90H174" stroke="#60A5FA" stroke-width="3" stroke-linecap="round" />
                    <path d="M138 108H168" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                    <path d="M138 126H174" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                    <circle cx="182" cy="54" r="14" fill="#2563EB" />
                    <path d="M177 54L180.5 57.5L187.5 50.5" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <div class="mt-8 text-center">
                    <h2 class="text-2xl font-semibold tracking-tight text-white">Borrow smarter. Read more.</h2>
                    <p class="mt-2 max-w-sm text-sm text-slate-300">
                        Manage your library borrowing, track due dates, and discover your next read in one place.
                    </p>
                </div>
            </div>

            <div class="relative z-10 text-xs text-slate-400">
                ShelfFlow Library Management System
            </div>
        </div>

        <!-- Right Panel (Form Surface) -->
        <div class="flex min-h-dvh flex-col justify-center bg-[#FFFFFF] px-6 py-10 sm:px-10 lg:px-16">
            <!-- Mobile Brand Header -->
            <div class="mb-8 flex items-center justify-between rounded-xl bg-[#0F172A] px-4 py-3 text-white lg:hidden">
                <Link :href="route('home')" class="inline-flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#2563EB] text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span class="text-base font-bold tracking-tight">ShelfFlow</span>
                </Link>
                <span class="text-xs text-[#60A5FA]">Borrow smarter. Read more.</span>
            </div>

            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 space-y-2">
                    <h1 class="text-2xl font-bold tracking-tight text-[#0F172A]">{{ title }}</h1>
                    <p v-if="description" class="text-sm text-slate-600">{{ description }}</p>
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>
