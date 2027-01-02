<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();

// Sidebar links. `roles` controls who sees each one. More links come in later steps.
const links = [
    { to: '/', label: 'Dashboard', roles: ['student', 'staff', 'admin'] },
    { to: '/issues', label: 'Issues', roles: ['student', 'staff', 'admin'] },
    { to: '/issues/new', label: 'Report an issue', roles: ['student', 'staff', 'admin'] },
];

const visibleLinks = computed(() => links.filter((link) => link.roles.includes(auth.role)));

const initials = computed(() =>
    (auth.user?.name || '')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="min-h-screen lg:grid lg:grid-cols-[248px_1fr]">
        <aside class="flex items-center gap-2 bg-navy p-4 text-white lg:min-h-screen lg:flex-col lg:items-stretch">
            <div class="px-2 py-3 text-lg font-semibold tracking-tight">CampusCare</div>
            <nav class="flex flex-1 gap-1 lg:flex-col" aria-label="Main">
                <RouterLink
                    v-for="link in visibleLinks"
                    :key="link.label"
                    :to="link.to"
                    class="rounded-lg px-3 py-2 text-sm text-white/80 hover:bg-white/10"
                    exact-active-class="bg-white/10 font-medium text-white"                
                      >
                    {{ link.label }}
                </RouterLink>
            </nav>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header class="flex items-center justify-end gap-3 border-b border-line bg-white px-6 py-3">
                <div class="text-right">
                    <p class="text-sm font-medium">{{ auth.user?.name }}</p>
                    <p class="text-xs capitalize text-muted">{{ auth.role }}</p>
                </div>
                <span class="grid h-9 w-9 place-items-center rounded-full bg-mint text-sm font-semibold text-teal">
                    {{ initials }}
                </span>
                <button type="button" class="btn-secondary" @click="logout">Log out</button>
            </header>

            <main class="flex-1 p-6">
                <RouterView />
            </main>
        </div>
    </div>
</template>