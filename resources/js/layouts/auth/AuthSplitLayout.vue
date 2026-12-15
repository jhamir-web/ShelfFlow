<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Link } from '@inertiajs/vue3';
import { Moon, Sun } from 'lucide-vue-next';

defineProps<{
    title?: string;
    description?: string;
}>();

const { isDark, updateAppearance } = useAppearance();

const toggleTheme = () => {
    updateAppearance(isDark.value ? 'light' : 'dark');
};
</script>

<template>
    <div class="min-h-dvh bg-background text-foreground lg:grid lg:grid-cols-2">
        <!-- Left Panel (Desktop) -->
        <div
            class="promo-panel relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#393D3F] via-[#546A7B] to-[#393D3F] p-12 text-white dark:from-[#546A7B] dark:via-[#393D3F] dark:to-[#393D3F] lg:flex"
        >
            <svg
                class="pointer-events-none absolute inset-0 z-0 h-full w-full text-white/[0.08]"
                viewBox="0 0 1000 1000"
                preserveAspectRatio="xMidYMid slice"
                fill="none"
                aria-hidden="true"
            >
                <path d="M-90 220C140 60 290 80 440 210S740 370 1090 180" stroke="currentColor" />
                <path d="M-90 250C140 90 290 110 440 240S740 400 1090 210" stroke="currentColor" />
                <path d="M-80 790C130 630 300 650 460 790S790 940 1080 760" stroke="currentColor" />
                <path d="M-80 820C130 660 300 680 460 820S790 970 1080 790" stroke="currentColor" />
                <g transform="translate(82 360) rotate(-13)">
                    <path d="M0 0H120V172H0zM120 0H240V172H120z" stroke="currentColor" stroke-width="2" />
                    <path d="M18 26H102M18 44H96M138 26H222M138 44H210" stroke="currentColor" stroke-width="2" />
                </g>
                <g transform="translate(770 635) rotate(12)">
                    <path
                        d="M0 0C48 0 84 8 120 18V142C84 132 48 124 0 124V0ZM240 0C192 0 156 8 120 18V142C156 132 192 124 240 124V0Z"
                        stroke="currentColor"
                        stroke-width="2"
                    />
                    <path d="M18 28H82M18 46H90M158 28H222M150 46H222" stroke="currentColor" stroke-width="2" />
                </g>
                <circle cx="182" cy="170" r="3" fill="currentColor" />
                <circle cx="812" cy="270" r="4" fill="currentColor" />
                <circle cx="720" cy="500" r="2" fill="currentColor" />
                <circle cx="282" cy="850" r="3" fill="currentColor" />
            </svg>
            <div class="pointer-events-none absolute -left-24 -top-24 z-0 h-96 w-96 rounded-full bg-[#62929E]/15 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-32 -right-20 z-0 h-[28rem] w-[28rem] rounded-full bg-[#C6C5B9]/10 blur-3xl" />
            <div
                class="pointer-events-none absolute inset-0 z-0 bg-[radial-gradient(rgba(198,197,185,0.06)_1px,transparent_1px)] [background-size:28px_28px]"
            />

            <div class="relative z-10">
                <Link :href="route('home')" class="inline-flex items-center">
                    <img src="/magellan-logo-white.png" alt="Magellan Solutions" class="h-14 w-auto object-contain" />
                </Link>
            </div>

            <!-- Detailed Open Hardcover Book Illustration -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-6">
                <div class="relative flex items-center justify-center">
                    <div class="absolute h-56 w-72 rounded-full bg-[#62929E]/20 blur-3xl" />

                    <span class="pointer-events-none absolute -left-4 top-10 h-1.5 w-1.5 rounded-full bg-[#62929E]/80" />
                    <span class="pointer-events-none absolute right-2 top-6 h-2 w-2 rounded-full bg-[#C6C5B9]/70" />
                    <span class="pointer-events-none absolute bottom-10 left-6 h-1.5 w-1.5 rounded-full bg-[#62929E]/75" />
                    <span class="pointer-events-none absolute -right-8 bottom-16 h-1 w-1 rounded-full bg-white/70" />

                    <svg
                        class="relative h-72 w-80 drop-shadow-[0_24px_36px_rgba(0,0,0,0.45)]"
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
                        <path
                            d="M46 56C82 56 120 62 160 72V196C120 186 82 182 46 182V56Z"
                            fill="url(#leftPageGrad)"
                            stroke="#C6C5B9"
                            stroke-opacity="0.55"
                            stroke-width="1.5"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M274 56C238 56 200 62 160 72V196C200 186 238 182 274 182V56Z"
                            fill="url(#rightPageGrad)"
                            stroke="#C6C5B9"
                            stroke-opacity="0.55"
                            stroke-width="1.5"
                            stroke-linejoin="round"
                        />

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
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-white/85">
                        Streamlined library borrowing, real-time availability, and effortless due-date tracking in one modern workspace.
                    </p>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between text-xs text-white/80">
                <span><span class="font-semibold">ShelfFlow</span> Library Management System</span>
                <span class="rounded-full border border-[#62929E] bg-[#546A7B] px-2.5 py-0.5 text-[11px] text-white"> v1.0 </span>
            </div>
        </div>

        <!-- Right Panel (Form Surface) -->
        <div class="flex min-h-dvh flex-col justify-center bg-card px-6 py-10 sm:px-10 lg:px-16">
            <!-- Mobile Brand Header -->
            <div
                class="mb-8 flex items-center justify-between rounded-2xl bg-gradient-to-r from-[#393D3F] to-[#546A7B] px-4 py-3 text-white shadow-md dark:from-[#546A7B] dark:to-[#393D3F] lg:hidden"
            >
                <Link :href="route('home')" class="inline-flex items-center gap-2.5">
                    <div class="shelf-brand-mark flex h-8 w-8 items-center justify-center rounded-lg shadow-sm">
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span class="text-base font-bold tracking-tight">ShelfFlow</span>
                </Link>
                <span class="text-xs font-medium text-[#FDFDFF]">Borrow smarter. Read more.</span>
            </div>

            <div class="animate-fade-in-up mx-auto w-full max-w-md">
                <div class="mb-8 flex items-start justify-between gap-4">
                    <div class="space-y-2">
                        <h1 class="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-3xl">{{ title }}</h1>
                        <p v-if="description" class="text-sm leading-relaxed text-slate-500">{{ description }}</p>
                    </div>
                    <button
                        type="button"
                        @click="toggleTheme"
                        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                        :aria-pressed="isDark"
                        :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                        class="shrink-0 rounded-xl p-2 text-muted-foreground hover:bg-accent hover:text-primary"
                    >
                        <Sun v-if="isDark" class="h-5 w-5" />
                        <Moon v-else class="h-5 w-5" />
                    </button>
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>

<style scoped>
.promo-panel::before {
    position: absolute;
    z-index: 0;
    inset: 0;
    content: '';
    pointer-events: none;
    background:
        radial-gradient(ellipse at 50% 48%, color-mix(in srgb, var(--sf-primary) 32%, transparent), transparent 43%),
        radial-gradient(ellipse at 8% 8%, color-mix(in srgb, var(--sf-primary) 22%, transparent), transparent 35%),
        radial-gradient(ellipse at 92% 92%, color-mix(in srgb, var(--sf-primary) 20%, transparent), transparent 38%);
}

.promo-panel::after {
    position: absolute;
    z-index: 0;
    inset: 8% -18%;
    content: '';
    pointer-events: none;
    border: 1px solid color-mix(in srgb, var(--sf-primary) 24%, transparent);
    border-radius: 50%;
    transform: rotate(-14deg);
}

::selection {
    color: #fdfdff;
    background: #546a7b;
}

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

.animate-fade-in-up {
    animation: fadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}

@media (prefers-reduced-motion: reduce) {
    .animate-fade-in-up {
        animation: none !important;
        transition: none !important;
    }
}
</style>
