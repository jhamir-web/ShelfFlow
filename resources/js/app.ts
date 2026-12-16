import '../css/app.css';

import { createInertiaApp, usePage } from '@inertiajs/vue3';
import { configureEcho } from '@laravel/echo-vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, defineComponent, Fragment, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import GlobalRealtime from './components/GlobalRealtime.vue';
import GlobalNotifications from './components/GlobalNotifications.vue';
import IdleSessionMonitor from './components/IdleSessionMonitor.vue';
import { initializeTheme } from './composables/useAppearance';
import type { SharedData } from './types';

configureEcho({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost:
        import.meta.env.VITE_REVERB_HOST && import.meta.env.VITE_REVERB_HOST !== 'localhost'
            ? import.meta.env.VITE_REVERB_HOST
            : window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
});

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

initializeTheme();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const Root = defineComponent({
            setup() {
                const page = usePage<SharedData>();

                return () => {
                    const user = page.props?.auth?.user;
                    const realtimeKey = user ? `${user.id}:${user.role}:${user.is_active ? 'active' : 'inactive'}` : 'guest';

                    return h(Fragment, null, [
                        h(App, props),
                        h(GlobalNotifications),
                        h(GlobalRealtime, { key: realtimeKey }),
                        h(IdleSessionMonitor),
                    ]);
                };
            },
        });

        createApp(Root)
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#546A7B',
    },
});
