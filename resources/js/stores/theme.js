import { defineStore } from 'pinia';
import { ref, watch } from 'vue';

export const useThemeStore = defineStore('theme', () => {
    const theme = ref(
        localStorage.getItem('campuscare_theme') || 'light'
    );

    // Apply the selected theme to the application.
    function applyTheme() {
        document.documentElement.classList.toggle(
            'dark',
            theme.value === 'dark'
        );

        localStorage.setItem('campuscare_theme', theme.value);
    }

    // Switch between light and dark mode.
    function toggleTheme() {
        theme.value = theme.value === 'light' ? 'dark' : 'light';
    }

    // Apply the theme whenever its value changes.
    watch(theme, applyTheme, { immediate: true });

    return {
        theme,
        toggleTheme,
        applyTheme,
    };
});
