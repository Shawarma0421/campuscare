<script setup>
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
</script>

<template>
    <h1 class="text-2xl font-semibold">Welcome back, {{ auth.user?.name }}</h1>
    <p class="mt-1 text-muted">
        You're signed in as <span class="font-medium capitalize">{{ auth.role }}</span>. Your dashboard comes next.
    </p>
</template>