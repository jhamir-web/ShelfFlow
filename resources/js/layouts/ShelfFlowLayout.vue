<script setup lang="ts">
import { type BreadcrumbItem } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    BookMarked,
    BookOpen,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    FileBarChart,
    FolderTree,
    History,
    LayoutDashboard,
    LogOut,
    Menu,
    Receipt,
    RotateCcw,
    Settings,
    User,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    title: string;
    breadcrumbs?: BreadcrumbItem[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

interface NavItem {
    label: string;
    icon: any;
    routeName?: string;
    href?: string;
    active?: boolean;
}

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user ?? null);
const isAdmin = computed(() => user.value?.role === 'admin');

const sidebarCollapsed = ref(false);
const mobileMenuOpen = ref(false);
const profileMenuOpen = ref(false);

const adminNav: NavItem[] = [
    { label: 'Dashboard', icon: LayoutDashboard, routeName: 'admin.dashboard' },
    { label: 'Books Management', icon: BookOpen, routeName: 'admin.books.index' },
    { label: 'Categories', icon: FolderTree, routeName: 'admin.categories.index' },
    { label: 'Borrowers', icon: Users, routeName: 'admin.borrowers.index' },
    { label: 'Borrow Requests', icon: ClipboardList, routeName: 'admin.borrowings.index' },
    { label: 'Active Borrowings', icon: BookMarked, routeName: 'admin.borrowings.active' },
    { label: 'Return Management', icon: RotateCcw, routeName: 'admin.returns.index' },
    { label: 'Fines', icon: Receipt, routeName: 'admin.fines.index' },
    { label: 'Book Charges', icon: Receipt, routeName: 'admin.charges.index' },
    { label: 'Reports', icon: FileBarChart, routeName: 'admin.reports.index' },
    { label: 'Settings', icon: Settings, routeName: 'profile.edit' },
];

const borrowerNav: NavItem[] = [
    { label: 'Dashboard', icon: LayoutDashboard, routeName: 'borrower.dashboard' },
    { label: 'Browse Books', icon: BookOpen, routeName: 'borrower.books.index' },
    { label: 'My Borrowings', icon: BookMarked, routeName: 'borrower.borrowings.index' },
    { label: 'Borrowing History', icon: History, routeName: 'borrower.history.index' },
    { label: 'My Fines', icon: Receipt, routeName: 'borrower.fines.index' },
    { label: 'Book Charges', icon: Receipt, routeName: 'borrower.charges.index' },
    { label: 'Notifications', icon: Bell, routeName: 'borrower.notifications.index' },
    { label: 'My Profile', icon: User, routeName: 'profile.edit' },
];

const navItems = computed(() => {
    const items = isAdmin.value ? adminNav : borrowerNav;
    return items.map((item) => {
        const hasRoute = item.routeName && route().has(item.routeName);
        return {
            ...item,
            href: hasRoute ? route(item.routeName!) : undefined,
            active: hasRoute ? route().current(item.routeName!) : false,
        };
    });
});

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex min-h-dvh bg-[#F1F5F9] text-[#0F172A]">
        <!-- Mobile Backdrop -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileMenuOpen"
                @click="mobileMenuOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            />
        </Transition>

        <!-- Sidebar (Desktop + Mobile Drawer) -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-[#0F172A] text-white transition-all duration-200 ease-in-out lg:static lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-20' : 'lg:w-64',
                mobileMenuOpen ? 'w-64 translate-x-0' : 'w-64 -translate-x-full',
            ]"
        >
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-4">
                <Link
                    :href="isAdmin ? route('admin.dashboard') : route('borrower.dashboard')"
                    class="flex items-center gap-3 overflow-hidden"
                >
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#2563EB] text-white shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                        </svg>
                    </div>
                    <span v-show="!sidebarCollapsed" class="truncate text-lg font-bold tracking-tight">ShelfFlow</span>
                </Link>

                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
                    aria-label="Close sidebar"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <template v-for="item in navItems" :key="item.label">
                    <Link
                        v-if="item.href"
                        :href="item.href"
                        @click="mobileMenuOpen = false"
                        :class="[
                            'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150',
                            item.active
                                ? 'bg-[#2563EB] text-white shadow-sm'
                                : 'text-slate-300 hover:bg-slate-800/80 hover:text-white',
                        ]"
                        :title="sidebarCollapsed ? item.label : undefined"
                    >
                        <component
                            :is="item.icon"
                            :class="['h-5 w-5 shrink-0', item.active ? 'text-white' : 'text-slate-400 group-hover:text-[#60A5FA]']"
                        />
                        <span v-show="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                    </Link>

                    <div
                        v-else
                        class="flex cursor-not-allowed items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500"
                        :title="sidebarCollapsed ? `${item.label} (Coming soon)` : 'Coming soon'"
                    >
                        <div class="flex items-center gap-3 overflow-hidden">
                            <component :is="item.icon" class="h-5 w-5 shrink-0 text-slate-600" />
                            <span v-show="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                        </div>
                    </div>
                </template>
            </nav>

            <!-- Collapse Toggle (Desktop) -->
            <div class="hidden border-t border-slate-800 p-3 lg:block">
                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    class="flex w-full items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-400 transition-colors hover:bg-slate-800 hover:text-white"
                >
                    <ChevronRight v-if="sidebarCollapsed" class="h-4 w-4" />
                    <template v-else>
                        <ChevronLeft class="h-4 w-4" />
                        <span>Collapse sidebar</span>
                    </template>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Header -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-[#FFFFFF] px-4 shadow-2xs sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        aria-label="Open sidebar"
                    >
                        <Menu class="h-5 w-5" />
                    </button>

                    <div>
                        <h1 class="text-lg font-semibold tracking-tight text-[#0F172A]">{{ title }}</h1>
                        <nav v-if="breadcrumbs.length" aria-label="Breadcrumb" class="hidden items-center gap-1.5 text-xs text-slate-500 sm:flex">
                            <template v-for="(crumb, index) in breadcrumbs" :key="crumb.title">
                                <span v-if="index > 0" class="text-slate-300">/</span>
                                <Link
                                    v-if="crumb.href"
                                    :href="crumb.href"
                                    class="transition-colors hover:text-[#2563EB]"
                                >
                                    {{ crumb.title }}
                                </Link>
                                <span v-else class="font-medium text-slate-700">{{ crumb.title }}</span>
                            </template>
                        </nav>
                    </div>
                </div>

                <!-- User Profile Menu & Notification Bell -->
                <div class="flex items-center gap-2">
                    <Link
                        v-if="!isAdmin && route().has('borrower.notifications.index')"
                        :href="route('borrower.notifications.index')"
                        class="relative rounded-lg p-2 text-slate-600 transition-colors hover:bg-slate-100 hover:text-[#2563EB]"
                        aria-label="Notifications"
                    >
                        <Bell class="h-5 w-5" />
                        <span
                            v-if="(page.props.unreadNotificationsCount as number) > 0"
                            class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
                        >
                            {{ page.props.unreadNotificationsCount }}
                        </span>
                    </Link>

                    <div class="relative">
                    <button
                        type="button"
                        @click="profileMenuOpen = !profileMenuOpen"
                        class="flex items-center gap-3 rounded-lg px-2.5 py-1.5 text-left transition-colors hover:bg-slate-100"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#0F172A] text-xs font-semibold text-white">
                            {{ user?.name?.charAt(0)?.toUpperCase() ?? 'U' }}
                        </div>
                        <div class="hidden sm:block">
                            <p class="text-sm font-medium leading-none text-[#0F172A]">{{ user?.name }}</p>
                            <p class="mt-1 text-xs capitalize leading-none text-slate-500">{{ user?.role }}</p>
                        </div>
                    </button>

                    <Transition
                        enter-active-class="transition duration-150 ease-out"
                        enter-from-class="scale-95 opacity-0"
                        enter-to-class="scale-100 opacity-100"
                        leave-active-class="transition duration-100 ease-in"
                        leave-from-class="scale-100 opacity-100"
                        leave-to-class="scale-95 opacity-0"
                    >
                        <div
                            v-if="profileMenuOpen"
                            @click.outside="profileMenuOpen = false"
                            class="absolute right-0 mt-2 w-52 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
                        >
                            <div class="border-b border-slate-100 px-3 py-2 sm:hidden">
                                <p class="text-sm font-medium text-[#0F172A]">{{ user?.name }}</p>
                                <p class="text-xs capitalize text-slate-500">{{ user?.role }}</p>
                            </div>
                            <Link
                                :href="route('profile.edit')"
                                @click="profileMenuOpen = false"
                                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-100"
                            >
                                <Settings class="h-4 w-4 text-slate-400" />
                                {{ isAdmin ? 'Settings' : 'My Profile' }}
                            </Link>
                            <button
                                type="button"
                                @click="logout"
                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-red-600 transition-colors hover:bg-red-50"
                            >
                                <LogOut class="h-4 w-4" />
                                Logout
                            </button>
                        </div>
                    </Transition>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
