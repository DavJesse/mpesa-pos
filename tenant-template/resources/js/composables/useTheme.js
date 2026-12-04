import { ref, computed } from 'vue';

const STORAGE_KEY = 'pesacounter_theme';
const theme = ref(localStorage.getItem(STORAGE_KEY) || 'dark');

function applyTheme(value) {
    if (typeof document !== 'undefined') {
        document.documentElement.setAttribute('data-theme', value);
    }
}

applyTheme(theme.value);

export function useTheme() {
    const isDark = computed(() => theme.value === 'dark');
    const themeLabel = computed(() => (isDark.value ? 'Alabaster' : 'Obsidian'));

    function setTheme(value) {
        theme.value = value === 'light' ? 'light' : 'dark';
        localStorage.setItem(STORAGE_KEY, theme.value);
        applyTheme(theme.value);
    }

    function toggleTheme() {
        setTheme(isDark.value ? 'light' : 'dark');
    }

    return {
        theme,
        isDark,
        themeLabel,
        setTheme,
        toggleTheme,
    };
}
