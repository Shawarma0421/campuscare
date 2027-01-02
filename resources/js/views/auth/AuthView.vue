<script setup>
import { reactive, ref, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuthStore } from "../../stores/auth";

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const isRegister = computed(() => route.path === "/register");

const showPassword = ref(false);

const form = reactive({
  name: "",
  email: "",
  phone: "",
  password: "",
  password_confirmation: "",
});

const message = ref("");
const errors = ref({});

function switchMode(mode) {
  message.value = "";
  errors.value = {};

  router.push(mode === "register" ? "/register" : "/login");
}

async function submitForm() {
  message.value = "";
  errors.value = {};

  try {
    if (isRegister.value) {
      await auth.register({ ...form });
    } else {
      await auth.login({
        email: form.email,
        password: form.password,
      });
    }

    const role = auth.user?.role;

    if (role === "admin") {
      router.push("/admin");
    } else if (role === "staff") {
      router.push("/staff");
    } else {
      router.push("/student");
    }
  } catch (error) {
    errors.value = auth.errors;
    message.value = auth.message;
  }
}
</script>

<template>
  <div
    class="min-h-screen flex items-center justify-center bg-slate-100 px-4 py-10"
  >
    <div class="w-full max-w-md">
      <!-- CampusCare Branding -->
      <div class="text-center mb-8">
        <div
          class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-teal-700 text-white text-3xl font-bold shadow-lg mb-4"
        >
          C
        </div>

        <h1 class="text-3xl font-bold text-slate-900">CampusCare</h1>

        <p class="text-slate-500 mt-2">Campus Service Management System</p>
      </div>

      <!-- Authentication Card -->
      <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <h2 class="text-2xl font-bold text-slate-900">
          {{ isRegister ? "Create an account" : "Welcome back" }}
        </h2>

        <p class="text-sm text-slate-500 mt-2 mb-6">
          {{
            isRegister
              ? "Register as a student to get started."
              : "Sign in to access your CampusCare account."
          }}
        </p>

        <!-- Login and Register Tabs -->
        <div class="grid grid-cols-2 bg-slate-100 rounded-xl p-1 mb-6">
          <button
            type="button"
            @click="switchMode('login')"
            :class="
              !isRegister
                ? 'bg-white text-teal-700 shadow-sm'
                : 'text-slate-500'
            "
            class="py-2.5 rounded-lg font-semibold text-sm"
          >
            Login
          </button>

          <button
            type="button"
            @click="switchMode('register')"
            :class="
              isRegister ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-500'
            "
            class="py-2.5 rounded-lg font-semibold text-sm"
          >
            Register
          </button>
        </div>

        <!-- Server Message -->
        <div
          v-if="message"
          class="mb-5 p-3 rounded-lg text-sm bg-red-50 text-red-700"
          role="alert"
        >
          {{ message }}
        </div>

        <form @submit.prevent="submitForm" class="space-y-4">
          <!-- Full Name -->
          <div v-if="isRegister">
            <label
              for="name"
              class="block text-sm font-medium text-slate-700 mb-2"
            >
              Full Name
            </label>

            <input
              id="name"
              v-model="form.name"
              type="text"
              autocomplete="name"
              placeholder="Enter your full name"
              required
              class="w-full border border-slate-300 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-teal-600"
            />

            <p v-if="errors.name" class="text-red-600 text-sm mt-1">
              {{ errors.name[0] }}
            </p>
          </div>

          <!-- Email -->
          <div>
            <label
              for="email"
              class="block text-sm font-medium text-slate-700 mb-2"
            >
              Email Address
            </label>

            <input
              id="email"
              v-model="form.email"
              type="email"
              autocomplete="email"
              placeholder="example@email.com"
              required
              class="w-full border border-slate-300 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-teal-600"
            />

            <p v-if="errors.email" class="text-red-600 text-sm mt-1">
              {{ errors.email[0] }}
            </p>
          </div>

          <!-- Phone -->
          <div v-if="isRegister">
            <label
              for="phone"
              class="block text-sm font-medium text-slate-700 mb-2"
            >
              Phone Number (Optional)
            </label>

            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              autocomplete="tel"
              placeholder="Enter your phone number"
              class="w-full border border-slate-300 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-teal-600"
            />

            <p v-if="errors.phone" class="text-red-600 text-sm mt-1">
              {{ errors.phone[0] }}
            </p>
          </div>

          <!-- Password -->
          <div>
            <label
              for="password"
              class="block text-sm font-medium text-slate-700 mb-2"
            >
              Password
            </label>

            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                :autocomplete="isRegister ? 'new-password' : 'current-password'"
                placeholder="Enter your password"
                required
                class="w-full border border-slate-300 rounded-xl px-4 py-3 pr-20 outline-none focus:ring-2 focus:ring-teal-600"
              />

              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-3 text-sm text-teal-700 font-medium"
              >
                {{ showPassword ? "Hide" : "Show" }}
              </button>
            </div>

            <p v-if="errors.password" class="text-red-600 text-sm mt-1">
              {{ errors.password[0] }}
            </p>
          </div>

          <!-- Confirm Password -->
          <div v-if="isRegister">
            <label
              for="password_confirmation"
              class="block text-sm font-medium text-slate-700 mb-2"
            >
              Confirm Password
            </label>

            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              autocomplete="new-password"
              placeholder="Confirm your password"
              required
              class="w-full border border-slate-300 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-teal-600"
            />
          </div>

          <!-- Submit Button -->
          <button
            type="submit"
            :disabled="auth.loading"
            class="w-full bg-teal-700 hover:bg-teal-800 disabled:bg-teal-400 text-white font-semibold py-3.5 rounded-xl transition-colors"
          >
            {{
              auth.loading
                ? "Please wait..."
                : isRegister
                  ? "Create Account"
                  : "Sign In"
            }}
          </button>
        </form>

        <p class="text-center text-sm text-slate-500 mt-6">
          CampusCare · Campus Service Management
        </p>
      </div>

      <p class="text-center text-xs text-slate-400 mt-6">
        © 2027 CampusCare. All rights reserved.
      </p>
    </div>
  </div>
</template>
