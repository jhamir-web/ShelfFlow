<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const isAdmin = computed(() => (page.props.auth as any)?.user?.role === 'admin');

const sidebarNavItems = computed<NavItem[]>(() => [
    ...(isAdmin.value ? [{ title: 'System Settings', href: '/admin/settings' }] : []),
    {
        title: 'Profile',
        href: '/settings/profile',
    },
    {
        title: 'Password',
        href: '/settings/password',
    },
    {
        title: 'Appearance',
        href: '/settings/appearance',
    },
]);

const currentPath = computed(() => page.url.split('?')[0]);
</script>

<template>
    <div class="min-w-0 px-1 py-4 sm:px-4 sm:py-6">
        <Heading title="Settings" description="Manage your profile and account settings" />

        <div class="flex min-w-0 flex-col gap-6 lg:flex-row lg:gap-12">
            <aside class="w-full lg:w-48 lg:shrink-0">
                <nav class="flex flex-row flex-wrap gap-1 lg:flex-col">
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-auto justify-start lg:w-full', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <div class="min-w-0 flex-1 lg:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
