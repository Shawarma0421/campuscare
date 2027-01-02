<script setup>
import { computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuthStore } from "../stores/auth";
import { useThemeStore } from "../stores/theme";

const auth = useAuthStore();
const theme = useThemeStore();
const route = useRoute();
const router = useRouter();

const roleName = computed(() => {
  const role = auth.user?.role;

  if (role === "admin") return "Administrator";
  if (role === "staff") return "Maintenance Staff";

  return "Student";
});

const navigation = computed(() => {
  const role = auth.user?.role;

  if (role === "admin") {
    return [
      { label: "Overview", icon: "◫", path: "/admin" },
      { label: "Issues & Assignment", icon: "▤" },
      { label: "Users", icon: "♙" },
      { label: "Departments", icon: "▦" },
      { label: "Categories", icon: "◈" },
      { label: "Comment Moderation", icon: "☷" },
      { label: "Audit Log", icon: "◷" },
      { label: "Backup & Restore", icon: "▣" },
      { label: "System Settings", icon: "⚙" },
    ];
  }

  if (role === "staff") {
    return [
      { label: "Overview", icon: "◫", path: "/staff" },
      { label: "Assigned Issues", icon: "▤" },
      { label: "In Progress", icon: "◷" },
      { label: "Resolved Issues", icon: "✓" },
    ];
  }

  return [
    { label: "Overview", icon: "◫", path: "/student" },
    { label: "My Issues", icon: "▤" },
    { label: "Report an Issue", icon: "+" },
    { label: "Bookmarks", icon: "☆" },
    { label: "Notifications", icon: "♧" },
  ];
});

async function handleLogout() {
  await auth.logout();
  router.push("/login");
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800 lg:flex">
    <!-- Sidebar -->
    <aside
      class="w-full bg-[#122B3B] text-white lg:min-h-screen lg:w-64 lg:shrink-0"
    >
      <!-- Logo -->
      <div class="flex items-center gap-3 border-b border-white/10 px-6 py-6">
        <div
          class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-xl font-bold"
        >
          C
        </div>

        <div>
          <h1 class="text-xl font-bold">CampusCare</h1>
          <p class="text-xs text-slate-400">Campus Service System</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="space-y-1 px-4 py-6">
        <p
          class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400"
        >
          Main Menu
        </p>

        <template v-for="item in navigation" :key="item.label">
          <RouterLink
            v-if="item.path"
            :to="item.path"
            class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm transition"
            :class="
              route.path === item.path
                ? 'bg-teal-600 text-white'
                : 'text-slate-300 hover:bg-white/10 hover:text-white'
            "
          >
            <span class="w-5 text-center">{{ item.icon }}</span>
            {{ item.label }}
          </RouterLink>

          <div
            v-else
            class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-slate-400"
          >
            <span class="w-5 text-center">{{ item.icon }}</span>
            {{ item.label }}
          </div>
        </template>
      </nav>

      <!-- Account -->
      <div class="border-t border-white/10 p-4">
        <p class="px-3 text-xs text-slate-400">Logged in as {{ roleName }}</p>

        <button
          @click="handleLogout"
          class="mt-3 w-full rounded-lg px-3 py-3 text-left text-sm text-slate-300 transition hover:bg-red-500/20 hover:text-white"
        >
          ↪ Sign Out
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="min-w-0 flex-1">
      <!-- Header -->
      <header
        class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-5"
      >
        <div>
          <h2 class="text-lg font-semibold text-slate-800">
            Campus Service Management
          </h2>
          <p class="text-sm text-slate-500">
            Welcome to your {{ roleName }} workspace.
          </p>
        </div>

        <div class="flex items-center gap-4">
          <button
            @click="theme.toggleTheme()"
            class="rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-100"
          >
            {{ theme.theme === "light" ? "Dark Mode" : "Light Mode" }}
          </button>

          <div class="flex items-center gap-3">
            <div
              class="flex h-10 w-10 items-center justify-center rounded-full bg-teal-100 font-semibold text-teal-800"
            >
              {{ auth.user?.name?.charAt(0)?.toUpperCase() || "U" }}
            </div>

            <div class="hidden sm:block">
              <p class="text-sm font-semibold text-slate-800">
                {{ auth.user?.name }}
              </p>
              <p class="text-xs text-slate-500">
                {{ roleName }}
              </p>
            </div>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <section class="p-6 lg:p-8">
        <slot />
      </section>
    </main>
  </div>
</template>
