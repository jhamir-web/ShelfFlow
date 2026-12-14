<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="min-h-dvh bg-background text-foreground lg:grid lg:grid-cols-2">
        <!-- Left Panel (Desktop) -->
        <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#393D3F] via-[#546A7B] to-[#393D3F] p-12 text-white dark:from-[#546A7B] dark:via-[#393D3F] dark:to-[#393D3F] lg:flex">
            <!-- Subtle ambient glow & particles -->
            <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-[#62929E]/15 blur-3xl animate-glow-slow" />
            <div class="pointer-events-none absolute -bottom-32 -right-20 h-[28rem] w-[28rem] rounded-full bg-[#C6C5B9]/10 blur-3xl animate-glow-delayed" />
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgba(198,197,185,0.06)_1px,transparent_1px)] [background-size:28px_28px]" />

            <div class="relative z-10 animate-fade-in-up">
                <Link :href="route('home')" class="group inline-flex items-center gap-3">
                    <div class="shelf-brand-mark flex h-11 w-11 items-center justify-center rounded-xl shadow-md transition-transform duration-200 group-hover:scale-105">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            <path d="M8 7h8" />
                            <path d="M8 11h6" />
                        </svg>
                    </div>
                    <span class="text-xl font-bold tracking-tight text-white">ShelfFlow</span>
                </Link>
            </div>

            <!-- Detailed Open Hardcover Book Illustration -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-6 animate-fade-in-up">
                <div class="relative flex items-center justify-center">
                    <div class="absolute h-56 w-72 rounded-full bg-[#62929E]/20 blur-3xl animate-glow-slow" />

                    <!-- Subtle floating particles -->
                    <span class="pointer-events-none absolute -left-4 top-10 h-1.5 w-1.5 rounded-full bg-[#62929E]/60 animate-particle-1" />
                    <span class="pointer-events-none absolute right-2 top-6 h-2 w-2 rounded-full bg-[#C6C5B9]/40 animate-particle-2" />
                    <span class="pointer-events-none absolute bottom-10 left-6 h-1.5 w-1.5 rounded-full bg-[#62929E]/50 animate-particle-2" />

                    <svg
                        class="relative h-72 w-80 drop-shadow-[0_24px_36px_rgba(0,0,0,0.45)] animate-float-gentle"
                        viewBox="0 0 320 260"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient id="coverGrad" x1="20" y1="40" x2="300" y2="220" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#546A7B" />
                                <stop offset="100%" stop-color="#393D3F" />
                            </linearGradient>
                            <linearGradient id="leftPageGrad" x1="42" y1="60" x2="160" y2="195" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#546A7B" />
                                <stop offset="85%" stop-color="#C6C5B9" />
                                <stop offset="100%" stop-color="#393D3F" />
                            </linearGradient>
                            <linearGradient id="rightPageGrad" x1="278" y1="60" x2="160" y2="195" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#546A7B" />
                                <stop offset="85%" stop-color="#C6C5B9" />
                                <stop offset="100%" stop-color="#393D3F" />
                            </linearGradient>
                            <linearGradient id="spineGlow" x1="160" y1="54" x2="160" y2="210" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FDFDFF" stop-opacity="0.9" />
                                <stop offset="100%" stop-color="#62929E" stop-opacity="0.35" />
                            </linearGradient>
                        </defs>

                        <!-- Hardcover Outer Binding -->
                        <rect x="24" y="48" width="272" height="170" rx="14" fill="url(#coverGrad)" stroke="#546A7B" stroke-width="2" />
                        <!-- Outer Cover Edge Highlight -->
                        <rect x="27" y="51" width="266" height="164" rx="12" stroke="#62929E" stroke-opacity="0.35" stroke-width="1" />

                        <!-- Fanned Page Layers (Left) -->
                        <path d="M36 62C74 62 114 66 160 76V204C114 194 74 190 36 190V62Z" fill="#C6C5B9" stroke="#62929E" stroke-width="1" />
                        <path d="M41 59C78 59 116 64 160 74V200C116 190 78 186 41 186V59Z" fill="#546A7B" stroke="#62929E" stroke-width="1" />

                        <!-- Fanned Page Layers (Right) -->
                        <path d="M284 62C246 62 206 66 160 76V204C206 194 246 190 284 190V62Z" fill="#C6C5B9" stroke="#62929E" stroke-width="1" />
                        <path d="M279 59C242 59 204 64 160 74V200C204 190 242 186 279 186V59Z" fill="#546A7B" stroke="#62929E" stroke-width="1" />

                        <!-- Main Open Pages -->
                        <path d="M46 56C82 56 120 62 160 72V196C120 186 82 182 46 182V56Z" fill="url(#leftPageGrad)" stroke="#C6C5B9" stroke-opacity="0.55" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M274 56C238 56 200 62 160 72V196C200 186 238 182 274 182V56Z" fill="url(#rightPageGrad)" stroke="#C6C5B9" stroke-opacity="0.55" stroke-width="1.5" stroke-linejoin="round" />

                        <!-- Defined Center Spine & Gutter Shadow -->
                        <path d="M153 70V195" stroke="#393D3F" stroke-opacity="0.6" stroke-width="4" />
                        <path d="M167 70V195" stroke="#393D3F" stroke-opacity="0.6" stroke-width="4" />
                        <path d="M160 72V198" stroke="url(#spineGlow)" stroke-width="2.5" stroke-linecap="round" />

                        <!-- Bookmark Ribbon -->
                        <path d="M160 196V228L153 221L146 228V192" fill="#62929E" />
                        <path d="M160 196V228L153 221" fill="#FDFDFF" fill-opacity="0.45" />

                        <!-- Left Page Content Lines -->
                        <path d="M68 84H124" stroke="#62929E" stroke-width="3" stroke-linecap="round" />
                        <path d="M68 102H136" stroke="#FDFDFF" stroke-opacity="0.7" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M68 118H128" stroke="#FDFDFF" stroke-opacity="0.7" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M68 134H134" stroke="#FDFDFF" stroke-opacity="0.55" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M68 150H112" stroke="#C6C5B9" stroke-width="2.5" stroke-linecap="round" />

                        <!-- Right Page Content Lines -->
                        <path d="M184 84H248" stroke="#FDFDFF" stroke-width="3" stroke-linecap="round" />
                        <path d="M184 102H252" stroke="#FDFDFF" stroke-opacity="0.7" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M184 118H238" stroke="#FDFDFF" stroke-opacity="0.7" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M184 134H248" stroke="#FDFDFF" stroke-opacity="0.55" stroke-width="2.5" stroke-linecap="round" />
                        <path d="M184 150H224" stroke="#C6C5B9" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                </div>

                <div class="mt-6 text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-white">Borrow smarter. Read more.</h2>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-300">
                        Streamlined library borrowing, real-time availability, and effortless due-date tracking in one modern workspace.
                    </p>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400">
                <span>ShelfFlow Library Management System</span>
                <span class="rounded-full border border-[#62929E] bg-[#546A7B] px-2.5 py-0.5 text-[11px] text-white">
                    v1.0
                </span>
            </div>
        </div>

        <!-- Right Panel (Form Surface) -->
        <div class="flex min-h-dvh flex-col justify-center bg-card px-6 py-10 sm:px-10 lg:px-16">
            <!-- Mobile Brand Header -->
            <div class="mb-8 flex items-center justify-between rounded-2xl bg-gradient-to-r from-[#393D3F] to-[#546A7B] px-4 py-3 text-white shadow-md dark:from-[#546A7B] dark:to-[#393D3F] lg:hidden">
                <Link :href="route('home')" class="inline-flex items-center gap-2.5">
                    <div class="shelf-brand-mark flex h-8 w-8 items-center justify-center rounded-lg shadow-sm">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span class="text-base font-bold tracking-tight">ShelfFlow</span>
                </Link>
                <span class="text-xs font-medium text-[#FDFDFF]">Borrow smarter. Read more.</span>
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

@keyframes glowSlow {
    0%, 100% {
        opacity: 0.7;
        transform: scale(1);
    }
    50% {
        opacity: 1;
        transform: scale(1.06);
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

@keyframes particleFloat {
    0%, 100% {
        opacity: 0.35;
        transform: translateY(0);
    }
    50% {
        opacity: 0.85;
        transform: translateY(-10px);
    }
}

.animate-fade-in-up {
    animation: fadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.animate-glow-slow {
    animation: glowSlow 8s ease-in-out infinite;
}

.animate-glow-delayed {
    animation: glowSlow 10s ease-in-out 2s infinite reverse;
}

.animate-float-gentle {
    animation: floatGentle 6s ease-in-out infinite;
}

.animate-particle-1 {
    animation: particleFloat 5s ease-in-out infinite;
}

.animate-particle-2 {
    animation: particleFloat 7s ease-in-out 1.5s infinite;
}

@media (prefers-reduced-motion: reduce) {
    .animate-fade-in-up,
    .animate-glow-slow,
    .animate-glow-delayed,
    .animate-float-gentle,
    .animate-particle-1,
    .animate-particle-2 {
        animation: none !important;
        transition: none !important;
    }
}
</style>
