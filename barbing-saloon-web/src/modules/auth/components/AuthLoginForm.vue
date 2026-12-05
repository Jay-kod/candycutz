<template>
  <form class="space-y-2.5 sm:space-y-3.5" @submit.prevent="$emit('submit')">
    <!-- Optional Portal Notice -->
    <div
      v-if="notice"
      role="status"
      class="bg-amber-500/10 border border-amber-500/30 rounded-xl p-2.5 text-[11px] sm:text-xs text-amber-700 dark:text-amber-300 font-medium"
    >
      {{ notice }}
    </div>

    <!-- General Error -->
    <div
      v-if="generalError"
      role="alert"
      class="bg-red-500/10 border border-red-500/30 rounded-xl p-2.5 sm:p-3 text-xs sm:text-sm text-red-600 dark:text-red-400 font-medium flex items-center gap-2"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
      </svg>
      <span>{{ generalError }}</span>
    </div>

    <!-- Email / Username Input -->
    <div class="relative group">
      <label
        for="email"
        class="block text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider mb-1"
        :class="accentVariant === 'admin' ? 'text-admin' : 'text-gold'"
      >
        Email or Username
      </label>
      <input
        id="email"
        :value="email"
        :class="[
          'w-full h-10 sm:h-11 bg-theme-bg/40 sm:bg-theme-surface border rounded-xl px-3.5 py-2 text-theme-text text-base sm:text-sm font-medium placeholder-theme-muted focus:ring-1 transition-all duration-200 outline-none',
          errors.email
            ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
            : accentVariant === 'admin'
              ? 'border-theme-border sm:border-graphite focus:border-admin focus:ring-admin'
              : 'border-theme-border sm:border-graphite focus:border-gold focus:ring-gold',
        ]"
        placeholder="Enter your email or username"
        type="text"
        autocomplete="username"
        @input="handleFieldInput('email', $event.target.value)"
      />
      <p v-if="errors.email" class="mt-1 text-[11px] sm:text-xs text-red-600 dark:text-red-400 font-medium">{{ errors.email }}</p>
    </div>

    <!-- Password Input -->
    <div class="relative group">
      <label
        for="password"
        class="block text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider mb-1"
        :class="accentVariant === 'admin' ? 'text-admin' : 'text-gold'"
      >
        Password
      </label>
      <div class="relative">
        <input
          id="password"
          :value="password"
          :class="[
            'w-full h-10 sm:h-11 bg-theme-bg/40 sm:bg-theme-surface border rounded-xl px-3.5 py-2 pr-11 text-theme-text text-base sm:text-sm font-medium placeholder-theme-muted focus:ring-1 transition-all duration-200 outline-none',
            errors.password
              ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
              : accentVariant === 'admin'
                ? 'border-theme-border sm:border-graphite focus:border-admin focus:ring-admin'
                : 'border-theme-border sm:border-graphite focus:border-gold focus:ring-gold',
          ]"
          :type="showPassword ? 'text' : 'password'"
          placeholder="Enter your password"
          autocomplete="current-password"
          @input="handleFieldInput('password', $event.target.value)"
        />
        <button
          type="button"
          @click="showPassword = !showPassword"
          :aria-label="showPassword ? 'Hide password' : 'Show password'"
          :title="showPassword ? 'Hide password' : 'Show password'"
          class="absolute right-1.5 top-1/2 -translate-y-1/2 text-theme-muted transition-colors p-2 rounded-lg flex items-center justify-center touch-manipulation focus:outline-none"
          :class="accentVariant === 'admin' ? 'hover:text-admin focus:text-admin active:text-admin' : 'hover:text-gold focus:text-gold active:text-gold'"
        >
          <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
          <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12c1.292 4.338 5.31 7.5 10.066 7.5.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
          </svg>
        </button>
      </div>
      <p v-if="errors.password" class="mt-1 text-[11px] sm:text-xs text-red-600 dark:text-red-400 font-medium">{{ errors.password }}</p>
    </div>

    <!-- Remember Me & Forgot Password -->
    <div class="flex items-center justify-between gap-2">
      <label class="flex items-center gap-2 cursor-pointer group py-0.5 touch-manipulation select-none">
        <div
          class="relative flex items-center justify-center w-4 h-4 rounded border border-theme-border bg-theme-bg transition-colors"
          :class="accentVariant === 'admin' ? 'group-hover:border-admin-dark' : 'group-hover:border-gold-dark'"
        >
          <input
            type="checkbox"
            :checked="rememberMe"
            @change="$emit('update:rememberMe', $event.target.checked)"
            class="peer sr-only"
          />
          <svg
            class="w-3 h-3 opacity-0 peer-checked:opacity-100 transition-opacity"
            :class="accentVariant === 'admin' ? 'text-admin' : 'text-gold'"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="3"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
          </svg>
        </div>
        <span
          class="text-xs text-theme-muted transition-colors"
          :class="accentVariant === 'admin' ? 'group-hover:text-admin-dark' : 'group-hover:text-gold-dark'"
        >
          Remember me
        </span>
      </label>

      <RouterLink
        to="/forgot-password"
        class="text-xs font-semibold py-0.5 transition-colors"
        :class="accentVariant === 'admin' ? 'text-admin hover:text-admin-dark' : 'text-gold hover:text-gold-dark'"
      >
        Forgot password?
      </RouterLink>
    </div>

    <!-- Submit Button -->
    <div class="pt-0.5">
      <button
        type="submit"
        :disabled="loading"
        class="relative w-full h-10 sm:h-11 overflow-hidden rounded-xl px-4 text-sm font-bold text-obsidian tracking-wide transition-all duration-200 disabled:opacity-70 disabled:cursor-not-allowed cursor-pointer touch-manipulation active:scale-[0.99]"
        :class="accentVariant === 'admin'
          ? 'bg-admin hover:bg-admin-dark hover:shadow-[0_0_20px_rgba(255,103,0,0.3)]'
          : 'bg-gold hover:bg-gold-dark hover:shadow-[0_0_20px_rgba(212,175,55,0.3)]'"
      >
        <span class="relative z-10 flex items-center justify-center gap-2">
          <svg v-if="loading" class="animate-spin h-4 w-4 text-obsidian" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ loading ? 'Signing in...' : 'Sign In' }}
        </span>
      </button>
    </div>
  </form>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  email: { type: String, default: '' },
  password: { type: String, default: '' },
  rememberMe: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  generalError: { type: String, default: '' },
  errors: { type: Object, required: true },
  notice: { type: String, default: '' },
  accentVariant: { type: String, default: 'gold' },
});

const emit = defineEmits(['update:email', 'update:password', 'update:rememberMe', 'clear-error', 'submit']);

const showPassword = ref(false);

function handleFieldInput(field, value) {
  emit(`update:${field}`, value);
  emit('clear-error', field);
}
</script>
