import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '../services/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const loading = ref(false);
    const errors = ref({});
    const message = ref('');

    // Login
    async function login(credentials) {
        loading.value = true;
        errors.value = {};
        message.value = '';

        try {
            const response = await api.post('/login', credentials);

            sessionStorage.setItem(
                'campuscare_token',
                response.data.token
            );

            user.value = response.data.user;
            message.value = 'Login successful!';

            return response.data;
        } catch (error) {
            errors.value = error.response?.data?.errors || {};
            message.value =
                error.response?.data?.message || 'Login failed.';

            throw error;
        } finally {
            loading.value = false;
        }
    }

    // Register
    async function register(details) {
        loading.value = true;
        errors.value = {};
        message.value = '';

        try {
            const response = await api.post('/register', details);

            sessionStorage.setItem(
                'campuscare_token',
                response.data.token
            );

            user.value = response.data.user;
            message.value = 'Account created successfully!';

            return response.data;
        } catch (error) {
            errors.value = error.response?.data?.errors || {};
            message.value =
                error.response?.data?.message || 'Registration failed.';

            throw error;
        } finally {
            loading.value = false;
        }
    }

    // Get logged-in user's information
    async function fetchUser() {
        const token = sessionStorage.getItem('campuscare_token');

        if (!token) {
            user.value = null;
            return;
        }

        try {
            const response = await api.get('/me');
            user.value = response.data.user;
        } catch (error) {
            sessionStorage.removeItem('campuscare_token');
            user.value = null;
        }
    }

    // Logout
    async function logout() {
        try {
            await api.post('/logout');
        } finally {
            sessionStorage.removeItem('campuscare_token');
            user.value = null;
            message.value = 'You have logged out.';
        }
    }

    return {
        user,
        loading,
        errors,
        message,
        login,
        register,
        fetchUser,
        logout,
    };
});
