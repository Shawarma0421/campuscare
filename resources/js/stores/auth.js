import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import api from '../lib/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const token = ref(localStorage.getItem('token'));

    const isLoggedIn = computed(() => !!token.value);
    const role = computed(() => user.value?.role);

    function setToken(value) {
        token.value = value;
        if (value) {
            localStorage.setItem('token', value);
        } else {
            localStorage.removeItem('token');
        }
    }

    async function login(email, password) {
        const { data } = await api.post('/login', { email, password });
        setToken(data.token);
        user.value = data.user;
    }

    async function register(form) {
        const { data } = await api.post('/register', form);
        setToken(data.token);
        user.value = data.user;
    }

    // Load the user once after a page refresh
    async function fetchMe() {
        if (!token.value || user.value) return;
        try {
            const { data } = await api.get('/me');
            user.value = data.data;
        } catch {
            setToken(null);
            user.value = null;
        }
    }

    async function logout() {
        try {
            await api.post('/logout');
        } finally {
            setToken(null);
            user.value = null;
        }
    }

    return { user, token, isLoggedIn, role, login, register, fetchMe, logout };
});