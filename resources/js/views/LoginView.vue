<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const email = ref('');
const password = ref('');
const error = ref('');
const loading = ref(false);

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        await auth.login(email.value, password.value);
        router.push(route.query.redirect || { name: 'dashboard' });
    } catch (e) {
        const data = e.response?.data;
        error.value = data?.errors?.email?.[0] || data?.message || 'Something went wrong. Please try again.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="hidden flex-col justify-between bg-navy p-12 text-white lg:flex">
            <div class="text-xl font-semibold">CampusCare</div>
            <div>
                <h1 class="text-4xl font-semibold leading-tight">Report it. Track it. Get it fixed.</h1>
                <p class="mt-4 max-w-md text-white/70">
                    The campus service desk for Wi-Fi outages, broken lights, plumbing and everything in between.
                </p>
            </div>
            <p class="text-sm text-white/50">CampusCare campus service management</p>
        </div>

        <div class="flex items-center justify-center p-6">
            <form class="w-full max-w-sm space-y-5" novalidate @submit.prevent="submit">
                <div>
                    <h2 class="text-2xl font-semibold">Sign in</h2>
                    <p class="mt-1 text-sm text-muted">Use your campus account.</p>
                </div>

                <p v-if="error" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-brand-red">
                    {{ error }}
                </p>

                <label class="label">
                    Email
                    <input v-model="email" type="email" autocomplete="email" required class="input" />
                </label>

                <label class="label">
                    Password
                    <input v-model="password" type="password" autocomplete="current-password" required class="input" />
                </label>

                <button type="submit" class="btn-primary w-full" :disabled="loading">
                    {{ loading ? 'Signing in…' : 'Sign in' }}
                </button>

                <p class="text-sm text-muted">
                    No account?
                    <RouterLink to="/register" class="font-medium text-teal hover:underline">Create one</RouterLink>
                </p>
            </form>
        </div>
    </div>
</template>