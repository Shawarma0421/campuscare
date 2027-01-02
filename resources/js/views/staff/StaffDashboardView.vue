<script setup>
import { useAuthStore } from "../../stores/auth";

const auth = useAuthStore();
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-8">
    <div class="max-w-7xl mx-auto">
      <h1 class="text-3xl font-bold text-slate-900">
        Maintenance Staff Dashboard
      </h1>

      <p class="text-slate-600 mt-2">Welcome, {{ auth.user?.name }}!</p>

      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border p-6">
          <h2 class="font-semibold text-slate-700">Assigned Issues</h2>
          <p class="text-sm text-slate-500 mt-2">
            View campus issues assigned to you.
          </p>
        </div>

        <div class="bg-white rounded-xl border p-6">
          <h2 class="font-semibold text-slate-700">In Progress</h2>
          <p class="text-sm text-slate-500 mt-2">
            Manage ongoing maintenance work.
          </p>
        </div>

        <div class="bg-white rounded-xl border p-6">
          <h2 class="font-semibold text-slate-700">Resolved Issues</h2>
          <p class="text-sm text-slate-500 mt-2">
            Review completed maintenance tasks.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
