import { computed, ref } from 'vue';

type Appearance = 'light' | 'dark' | 'system';

const appearance = ref<Appearance>('light');
const resolvedAppearance = ref<'light' | 'dark'>('light');
let systemMediaQuery: MediaQueryList | null = null;

function applyTheme(value: Appearance) {
    const prefersDark = typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = value === 'dark' || (value === 'system' && prefersDark);

    resolvedAppearance.value = isDark ? 'dark' : 'light';

    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', isDark);
    }
}

function handleSystemThemeChange() {
    if (appearance.value === 'system') {
        applyTheme('system');
    }
}

export function updateTheme(value: Appearance) {
    appearance.value = value;
    applyTheme(value);
}

export function initializeTheme() {
    if (typeof window === 'undefined') {
        return;
    }

    const savedAppearance = localStorage.getItem('appearance');
    appearance.value = savedAppearance === 'light' || savedAppearance === 'dark' || savedAppearance === 'system'
        ? savedAppearance
        : 'light';
    applyTheme(appearance.value);

    if (!systemMediaQuery) {
        systemMediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        systemMediaQuery.addEventListener('change', handleSystemThemeChange);
    }
}

export function useAppearance() {
    function updateAppearance(value: Appearance) {
        localStorage.setItem('appearance', value);
        updateTheme(value);
    }

    return {
        appearance,
        isDark: computed(() => resolvedAppearance.value === 'dark'),
        updateAppearance,
    };
}
