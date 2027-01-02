<script setup>
import { useAuthStore } from "../../stores/auth";
import AppShell from "../../layouts/AppShell.vue";

const auth = useAuthStore();
</script>

<template>
  <AppShell>
    <div>
      <!-- Page Heading -->
      <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900">Student Dashboard</h1>

        <p class="mt-2 text-sm text-slate-500">
          Welcome back, {{ auth.user?.name }}. Here is your campus activity.
        </p>
      </div>

      <!-- Dashboard Cards -->
      <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
          <div
            class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-blue-100 text-xl text-blue-700"
          >
            ▤
          </div>

          <h2 class="font-semibold text-slate-800">My Issues</h2>

          <p class="mt-2 text-sm text-slate-500">
            View and manage your reported campus issues.
          </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
          <div
            class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-teal-100 text-xl text-teal-700"
          >
            +
          </div>

          <h2 class="font-semibold text-slate-800">Report an Issue</h2>

          <p class="mt-2 text-sm text-slate-500">
            Report problems around your campus.
          </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
          <div
            class="mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-amber-100 text-xl text-amber-700"
          >
            ♧
          </div>

          <h2 class="font-semibold text-slate-800">Notifications</h2>

          <p class="mt-2 text-sm text-slate-500">
            Check updates about your reported issues.
          </p>
        </div>
      </div>

      <!-- Recent Activity -->
      <div
        class="mt-8 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
      >
        <h2 class="text-lg font-semibold text-slate-800">Recent Activity</h2>

        <p class="mt-2 text-sm text-slate-500">
          Your recent campus issue reports and updates will appear here.
        </p>

        <div class="mt-6 rounded-lg bg-slate-50 p-8 text-center">
          <p class="text-sm text-slate-500">No recent activity to display.</p>
        </div>
      </div>
    </div>
  </AppShell>
</template>
