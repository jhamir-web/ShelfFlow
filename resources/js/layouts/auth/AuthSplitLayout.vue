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
        <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0F172A] via-[#131F38] to-[#0B1120] p-12 text-white lg:flex">
            <!-- Decorative ambient orbs & subtle grid -->
            <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-[#2563EB]/20 blur-3xl animate-float-slow" />
            <div class="pointer-events-none absolute -bottom-32 -right-20 h-[28rem] w-[28rem] rounded-full bg-[#60A5FA]/15 blur-3xl animate-float-delayed" />
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgba(96,165,250,0.08)_1px,transparent_1px)] [background-size:24px_24px]" />

            <div class="relative z-10 animate-fade-in-up">
                <Link :href="route('home')" class="group inline-flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-[#2563EB] to-[#1D4ED8] text-white shadow-lg shadow-[#2563EB]/30 transition-transform duration-200 group-hover:scale-105">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            <path d="M8 7h8" />
                            <path d="M8 11h6" />
                        </svg>
                    </div>
                    <span class="text-xl font-bold tracking-tight text-white">ShelfFlow</span>
                </Link>
            </div>

            <!-- Refined Book SVG Illustration -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-8 animate-fade-in-up">
                <div class="relative">
                    <div class="absolute inset-0 rounded-full bg-[#2563EB]/20 blur-2xl" />
                    <svg class="relative h-64 w-64 drop-shadow-2xl animate-float-gentle" viewBox="0 0 240 240" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="20" y="40" width="200" height="160" rx="20" fill="#1E293B" fill-opacity="0.85" stroke="#334155" stroke-width="1.5" />
                        <path d="M120 68V174" stroke="#60A5FA" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M46 62C72 62 96 66 120 75C144 66 168 62 194 62V165C168 165 144 169 120 178C96 169 72 165 46 165V62Z" fill="#0F172A" stroke="#60A5FA" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M64 89H102" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                        <path d="M64 107H96" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                        <path d="M64 125H102" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                        <path d="M64 143H88" stroke="#475569" stroke-width="3" stroke-linecap="round" />
                        <path d="M138 89H176" stroke="#60A5FA" stroke-width="3" stroke-linecap="round" />
                        <path d="M138 107H168" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                        <path d="M138 125H176" stroke="#94A3B8" stroke-width="3" stroke-linecap="round" />
                        <path d="M138 143H160" stroke="#475569" stroke-width="3" stroke-linecap="round" />
                        <circle cx="186" cy="52" r="15" fill="#2563EB" />
                        <path d="M180 52L184 56L192 48" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <div class="mt-8 text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-white">Borrow smarter. Read more.</h2>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-300">
                        Streamlined library borrowing, real-time availability, and effortless due-date tracking in one modern workspace.
                    </p>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400">
                <span>ShelfFlow Library Management System</span>
                <span class="rounded-full border border-slate-700/80 bg-slate-800/60 px-2.5 py-0.5 text-[11px] text-[#60A5FA]">
                    v1.0
                </span>
            </div>
        </div>

        <!-- Right Panel (Form Surface) -->
        <div class="flex min-h-dvh flex-col justify-center bg-[#FFFFFF] px-6 py-10 sm:px-10 lg:px-16">
            <!-- Mobile Brand Header -->
            <div class="mb-8 flex items-center justify-between rounded-xl bg-gradient-to-r from-[#0F172A] to-[#1E293B] px-4 py-3 text-white shadow-md lg:hidden">
                <Link :href="route('home')" class="inline-flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#2563EB] text-white shadow-sm">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span class="text-base font-bold tracking-tight">ShelfFlow</span>
                </Link>
                <span class="text-xs font-medium text-[#60A5FA]">Borrow smarter. Read more.</span>
            </div>

            <div class="mx-auto w-full max-w-md animate-fade-in-up">
                <div class="mb-8 space-y-2">
                    <h1 class="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">{{ title }}</h1>
                    <p v-if="description" class="text-sm leading-relaxed text-slate-500">{{ description }}</p>
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes floatSlow {
    0%, 100% {
        transform: translate(0, 0);
    }
    50% {
        transform: translate(12px, -16px);
    }
}

@keyframes floatGentle {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-6px);
    }
}

.animate-fade-in-up {
    animation: fadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.animate-float-slow {
    animation: floatSlow 9s ease-in-out infinite;
}

.animate-float-delayed {
    animation: floatSlow 11s ease-in-out 2s infinite reverse;
}

.animate-float-gentle {
    animation: floatGentle 6s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
    .animate-fade-in-up,
    .animate-float-slow,
    .animate-float-delayed,
    .animate-float-gentle {
        animation: none !important;
        transition: none !important;
    }
}
</style>
