<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../lib/api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();

const form = reactive({
    name: '',
    email: '',
    phone: '',
    department_id: '',
    password: '',
    password_confirmation: '',
});
const errors = ref({});
const message = ref('');
const loading = ref(false);
const departments = ref([]);

onMounted(async () => {
    try {
        departments.value = (await api.get('/departments')).data.data;
    } catch {
        departments.value = [];
    }
});

async function submit() {
    errors.value = {};
    message.value = '';
    loading.value = true;
    try {
        await auth.register({
            ...form,
            phone: form.phone || null,
            department_id: form.department_id || null,
        });
        router.push({ name: 'dashboard' });
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        message.value = e.response?.data?.message || 'Registration failed. Please try again.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="flex min-h-screen items-center justify-center p-6">
        <form class="card w-full max-w-md space-y-4" novalidate @submit.prevent="submit">
            <div>
                <h1 class="text-2xl font-semibold">Create your account</h1>
                <p class="mt-1 text-sm text-muted">Report and track campus issues.</p>
            </div>

            <p v-if="message" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-brand-red">{{ message }}</p>

            <label class="label">
                Full name
                <input v-model="form.name" type="text" autocomplete="name" class="input" />
                <span v-if="errors.name" class="field-error">{{ errors.name[0] }}</span>
            </label>

            <label class="label">
                Email
                <input v-model="form.email" type="email" autocomplete="email" class="input" />
                <span v-if="errors.email" class="field-error">{{ errors.email[0] }}</span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="label">
                    Phone (optional)
                    <input v-model="form.phone" type="tel" autocomplete="tel" class="input" />
                    <span v-if="errors.phone" class="field-error">{{ errors.phone[0] }}</span>
                </label>
                <label class="label">
                    Department (optional)
                    <select v-model="form.department_id" class="input">
                        <option value="">None</option>
                        <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </label>
            </div>

            <label class="label">
                Password
                <input v-model="form.password" type="password" autocomplete="new-password" class="input" />
                <span v-if="errors.password" class="field-error">{{ errors.password[0] }}</span>
            </label>

            <label class="label">
                Confirm password
                <input v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input" />
            </label>

            <button type="submit" class="btn-primary w-full" :disabled="loading">
                {{ loading ? 'Creating account…' : 'Create account' }}
            </button>

            <p class="text-sm text-muted">
                Already registered?
                <RouterLink to="/login" class="font-medium text-teal hover:underline">Sign in</RouterLink>
            </p>
        </form>
    </div>
</template>