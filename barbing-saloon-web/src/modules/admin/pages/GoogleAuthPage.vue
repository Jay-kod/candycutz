<template>
  <AdminLayout>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.24em] text-admin-dark dark:text-admin-light">Authentication</p>
          <h1 class="mt-1 text-2xl font-bold text-theme-text sm:text-3xl">Google Authentication</h1>
          <p class="mt-2 max-w-2xl text-sm text-theme-muted">
            Connect Google Sign-In and monitor whether customers use Google or the normal registration form.
          </p>
        </div>
        <button
          type="button"
          :disabled="loading"
          class="rounded-xl border border-theme-border bg-theme-surface px-4 py-2 text-xs font-bold text-theme-text"
          @click="loadPage"
        >
          {{ loading ? 'Refreshing...' : 'Refresh data' }}
        </button>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Google users</p>
          <p class="mt-2 text-3xl font-bold text-blue-700 dark:text-blue-400">{{ googleUsers.length }}</p>
        </div>
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Normal registration</p>
          <p class="mt-2 text-3xl font-bold text-theme-text">{{ localUsers.length }}</p>
        </div>
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Verified emails</p>
          <p class="mt-2 text-3xl font-bold text-green-700 dark:text-green-400">{{ verifiedUsers.length }}</p>
        </div>
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Unverified emails</p>
          <p class="mt-2 text-3xl font-bold text-amber-700 dark:text-amber-400">{{ unverifiedUsers.length }}</p>
        </div>
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Repeated names</p>
          <p class="mt-2 text-3xl font-bold text-red-700 dark:text-red-400">{{ duplicateNameGroups.length }}</p>
        </div>
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5">
          <p class="text-xs font-bold uppercase tracking-wider text-theme-muted">Connection status</p>
          <p class="mt-2 flex items-center gap-2 text-sm font-bold" :class="connectionStatusClass">
            <span class="h-2 w-2 rounded-full" :class="connectionDotClass"></span>
            {{ connectionStatusLabel }}
          </p>
        </div>
      </div>

      <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <section class="rounded-2xl border border-theme-border bg-theme-surface p-5 sm:p-6">
          <div class="flex items-center justify-between gap-4 border-b border-theme-border pb-5">
            <div>
              <h2 class="text-lg font-bold text-theme-text">Connection settings</h2>
              <p class="mt-1 text-xs text-theme-muted">Enter the OAuth 2.0 Web Client ID from Google Cloud Console.</p>
            </div>
            <span
              class="rounded-full border px-3 py-1 text-[10px] font-bold uppercase tracking-wider"
              :class="connectionBadgeClass"
            >
              {{ connectionBadgeLabel }}
            </span>
          </div>

          <div class="mt-6 space-y-5">
            <div>
              <label for="google-client-id" class="mb-2 block text-xs font-bold uppercase tracking-wider text-theme-muted">
                Google Web Client ID
              </label>
              <input
                id="google-client-id"
                v-model="googleClientId"
                type="text"
                autocomplete="off"
                spellcheck="false"
                class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 font-mono text-sm text-theme-text outline-none focus:border-admin"
                placeholder="1234567890-abcdef.apps.googleusercontent.com"
              />
              <p class="mt-2 text-xs text-theme-muted">
                This Web Client ID is public and stored in the database <code class="rounded bg-theme-bg px-1.5 py-0.5 font-mono text-[11px]">settings</code> table (<code class="rounded bg-theme-bg px-1.5 py-0.5 font-mono text-[11px]">social.google_client_id</code>). Never enter your Google Client Secret here.
              </p>
            </div>

            <div>
              <label for="google-extra-client-ids" class="mb-2 block text-xs font-bold uppercase tracking-wider text-theme-muted">
                Additional Allowed Client IDs <span class="font-normal normal-case text-theme-muted">(Optional — Mobile / Android / iOS)</span>
              </label>
              <input
                id="google-extra-client-ids"
                v-model="extraGoogleClientIds"
                type="text"
                autocomplete="off"
                spellcheck="false"
                class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 font-mono text-xs text-theme-text outline-none focus:border-admin"
                placeholder="android-client-id.apps.googleusercontent.com, ios-client-id.apps.googleusercontent.com"
              />
              <p class="mt-1.5 text-xs text-theme-muted">
                Comma-separated extra OAuth Client IDs allowed by <code class="rounded bg-theme-bg px-1.5 py-0.5 font-mono text-[11px]">POST /api/v1/auth/social-login</code>. The primary Web Client ID above is always included automatically.
              </p>
            </div>

            <div class="rounded-xl border border-theme-border bg-theme-bg/70 p-4 text-xs text-theme-muted">
              <p class="font-bold uppercase tracking-wider text-theme-text">How Google Login Works &amp; Is Stored</p>
              <ul class="mt-2 space-y-1.5 list-disc pl-4">
                <li><strong class="text-theme-text">Storage:</strong> Saved in DB <code class="font-mono">settings</code> (<code class="font-mono">google_client_id</code>, <code class="font-mono">google_client_ids</code>, <code class="font-mono">google_auth_enabled</code>) with optional <code class="font-mono">GOOGLE_CLIENT_ID</code> server env fallback.</li>
                <li><strong class="text-theme-text">Public delivery:</strong> Served to Login &amp; Register pages via <code class="font-mono">GET /api/v1/settings</code> only while Google sign-in is enabled.</li>
                <li><strong class="text-theme-text">Verification:</strong> Backend verifies every Google token with Google's <code class="font-mono">tokeninfo</code> endpoint, enforces strict Client ID audience matching, and issues a normal Sanctum session token.</li>
              </ul>
              <a
                href="https://console.cloud.google.com/apis/library/people.googleapis.com"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/20 transition-colors sm:col-span-2"
              >
                <span>Enable Google People API (for Phone &amp; Address import)</span>
                <span aria-hidden="true">↗</span>
              </a>
            </div>
          </div>

          <div class="mt-5 flex items-center justify-between rounded-xl border border-theme-border bg-theme-bg px-4 py-3">
            <div>
              <p class="text-sm font-bold text-theme-text">Google sign-in</p>
              <p class="mt-1 text-xs text-theme-muted">
                {{ googleAuthEnabled ? 'Enabled for customer login and registration.' : 'Disabled. Customers must use email and password.' }}
              </p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="googleAuthEnabled"
              class="relative h-7 w-12 rounded-full border transition-colors"
              :class="googleAuthEnabled ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
              @click="googleAuthEnabled = !googleAuthEnabled"
            >
              <span
                class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
                :class="googleAuthEnabled ? 'left-6' : 'left-1'"
              ></span>
            </button>
          </div>

          <div class="mt-5 flex items-center justify-between rounded-xl border border-theme-border bg-theme-bg px-4 py-3">
            <div>
              <p class="text-sm font-bold text-theme-text">Import phone number &amp; address (Google People API)</p>
              <p class="mt-1 text-xs text-theme-muted">
                {{ googleRequestExtendedProfile ? 'Requests full name, mobile number, bio, and address during Google sign-up (requires Google People API enabled in Google Cloud).' : 'Requests basic Google profile only (full name, email, and profile picture).' }}
              </p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="googleRequestExtendedProfile"
              class="relative h-7 w-12 shrink-0 rounded-full border transition-colors"
              :class="googleRequestExtendedProfile ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
              @click="googleRequestExtendedProfile = !googleRequestExtendedProfile"
            >
              <span
                class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
                :class="googleRequestExtendedProfile ? 'left-6' : 'left-1'"
              ></span>
            </button>
          </div>

          <div class="mt-5 flex flex-wrap gap-3">
            <button
              type="button"
              :disabled="saving"
              class="rounded-xl bg-admin px-5 py-3 text-sm font-bold text-obsidian disabled:opacity-60"
              @click="saveConnection"
            >
              {{ saving ? 'Saving...' : 'Save Google connection' }}
            </button>
            <button
              type="button"
              :disabled="testing || !googleConfigured"
              class="rounded-xl border border-blue-500/30 bg-blue-500/10 px-5 py-3 text-sm font-bold text-blue-700 dark:text-blue-300 disabled:cursor-not-allowed disabled:opacity-50"
              @click="testConnection"
            >
              {{ testing ? 'Testing connection...' : 'Test connection' }}
            </button>
          </div>

          <div
            v-if="testResult"
            class="mt-5 rounded-xl border p-4"
            :class="testResult.connected
              ? 'border-green-500/30 bg-green-500/[0.08]'
              : 'border-red-500/30 bg-red-500/[0.08]'"
          >
            <div class="flex items-start gap-3">
              <span
                class="mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full"
                :class="testResult.connected ? 'bg-green-400' : 'bg-red-400'"
              ></span>
              <div>
                <p class="text-sm font-bold" :class="testResult.connected ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400'">
                  {{ testResult.connected ? 'Connection active and running' : 'Connection test failed' }}
                </p>
                <p class="mt-1 text-xs text-theme-muted">{{ testResult.message }}</p>
                <p v-if="testResult.tested_at" class="mt-2 text-[10px] uppercase tracking-wider text-theme-muted">
                  Tested {{ testResult.tested_at }}
                </p>
              </div>
            </div>
          </div>
        </section>

        <aside class="rounded-2xl border border-blue-500/20 bg-blue-500/[0.05] p-5 sm:p-6">
          <h2 class="text-lg font-bold text-theme-text">Google Cloud Console Setup</h2>
          <p class="mt-1 text-xs text-theme-muted">
            Copy these exact values into your Google Cloud OAuth 2.0 Web Client so Continue with Google works on Login &amp; Register.
          </p>

          <div class="mt-4 space-y-2 rounded-xl border border-blue-500/25 bg-theme-surface p-3.5">
            <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300">Direct Google Cloud Console Links</p>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
              <a
                href="https://console.cloud.google.com/apis/credentials"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-blue-500/30 bg-blue-500/10 px-3 py-2 text-xs font-bold text-blue-700 dark:text-blue-300 hover:bg-blue-500/20 transition-colors"
              >
                <span>OAuth Credentials</span>
                <span aria-hidden="true">↗</span>
              </a>
              <a
                href="https://console.cloud.google.com/auth/clients"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-blue-500/30 bg-blue-500/10 px-3 py-2 text-xs font-bold text-blue-700 dark:text-blue-300 hover:bg-blue-500/20 transition-colors"
              >
                <span>Google Auth Clients</span>
                <span aria-hidden="true">↗</span>
              </a>
              <a
                href="https://console.cloud.google.com/auth/audience"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-theme-border bg-theme-bg px-3 py-2 text-xs font-semibold text-theme-text hover:border-admin transition-colors"
              >
                <span>Consent Screen / Audience</span>
                <span aria-hidden="true">↗</span>
              </a>
              <a
                href="https://console.cloud.google.com/apis/library"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-theme-border bg-theme-bg px-3 py-2 text-xs font-semibold text-theme-text hover:border-admin transition-colors"
              >
                <span>Google APIs Library</span>
                <span aria-hidden="true">↗</span>
              </a>
              <a
                href="https://console.cloud.google.com/apis/library/people.googleapis.com"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/20 transition-colors sm:col-span-2"
              >
                <span>Enable Google People API (for Phone &amp; Address import)</span>
                <span aria-hidden="true">↗</span>
              </a>
            </div>
          </div>

          <div class="mt-3 space-y-2.5 rounded-xl border border-blue-500/20 bg-theme-surface p-3.5">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-wider text-theme-muted">Authorized JavaScript Origin</p>
              <div class="mt-1 flex items-center justify-between gap-2">
                <code class="truncate font-mono text-xs text-theme-text">{{ windowLocationOrigin }}</code>
                <button
                  type="button"
                  class="shrink-0 rounded-lg border border-theme-border bg-theme-bg px-2.5 py-1 text-[11px] font-bold text-theme-text hover:border-admin"
                  @click="copyValue(windowLocationOrigin, 'Authorized JavaScript Origin')"
                >
                  Copy
                </button>
              </div>
            </div>
            <div class="border-t border-theme-border/60 pt-2.5">
              <p class="text-[10px] font-bold uppercase tracking-wider text-theme-muted">Authorized Redirect URI (Optional / Fallback)</p>
              <div class="mt-1 flex items-center justify-between gap-2">
                <code class="truncate font-mono text-xs text-theme-text">{{ windowLocationOrigin }}</code>
                <button
                  type="button"
                  class="shrink-0 rounded-lg border border-theme-border bg-theme-bg px-2.5 py-1 text-[11px] font-bold text-theme-text hover:border-admin"
                  @click="copyValue(windowLocationOrigin, 'Authorized Redirect URI')"
                >
                  Copy
                </button>
              </div>
            </div>
            <div class="border-t border-theme-border/60 pt-2.5">
              <p class="text-[10px] font-bold uppercase tracking-wider text-theme-muted">Social Login API Endpoint</p>
              <div class="mt-1 flex items-center justify-between gap-2">
                <code class="truncate font-mono text-xs text-theme-text">{{ socialLoginApiUrl }}</code>
                <button
                  type="button"
                  class="shrink-0 rounded-lg border border-theme-border bg-theme-bg px-2.5 py-1 text-[11px] font-bold text-theme-text hover:border-admin"
                  @click="copyValue(socialLoginApiUrl, 'Social Login API URL')"
                >
                  Copy
                </button>
              </div>
            </div>
          </div>

          <ol class="mt-5 space-y-3.5 text-sm text-theme-muted">
            <li class="flex gap-3">
              <span class="step-number">1</span>
              <span>
                Open
                <a
                  href="https://console.cloud.google.com/apis/credentials"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="font-bold text-blue-700 underline underline-offset-2 dark:text-blue-400"
                >console.cloud.google.com/apis/credentials</a>
                and create or select your project.
              </span>
            </li>
            <li class="flex gap-3">
              <span class="step-number">2</span>
              <span>Go to <strong class="text-theme-text">Google Auth Platform → Branding / Audience</strong> (or <strong class="text-theme-text">OAuth consent screen</strong>) and set User Type to <strong class="text-theme-text">External</strong>, then publish the app to <strong class="text-theme-text">In production</strong> (or add test users while in Testing).</span>
            </li>
            <li class="flex gap-3">
              <span class="step-number">3</span>
              <span>Go to <strong class="text-theme-text">Clients → Create Client → Web application</strong>.</span>
            </li>
            <li class="flex gap-3">
              <span class="step-number">4</span>
              <span>
                Under <strong class="text-theme-text">Authorized JavaScript origins</strong>, paste
                <code class="break-all rounded bg-theme-surface px-1 py-0.5 font-mono text-xs text-theme-text">{{ windowLocationOrigin }}</code>
                (and <code class="rounded bg-theme-surface px-1 py-0.5 font-mono text-xs text-theme-text">http://localhost:5173</code> for local dev).
              </span>
            </li>
            <li class="flex gap-3">
              <span class="step-number">5</span>
              <span>Copy the generated <strong class="text-theme-text">Client ID</strong> (ending in <code class="font-mono text-xs">.apps.googleusercontent.com</code>), paste it on the left, and click <strong class="text-theme-text">Save Google connection</strong>.</span>
            </li>
          </ol>
        </aside>
      </div>

      <section v-if="duplicateNameGroups.length" class="rounded-2xl border border-red-500/20 bg-red-500/[0.04] p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4">
          <div>
            <h2 class="text-lg font-bold text-theme-text">Repeated customer names</h2>
            <p class="mt-1 text-xs text-theme-muted">
              These names belong to more than one account. Email addresses remain the account identifiers.
            </p>
          </div>
          <span class="rounded-full border border-red-500/30 bg-red-500/10 px-3 py-1 text-[10px] font-bold uppercase text-red-700 dark:text-red-400">
            {{ duplicateNameGroups.length }} name groups
          </span>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2">
          <div
            v-for="group in duplicateNameGroups"
            :key="group.name"
            class="rounded-xl border border-theme-border bg-theme-surface p-4"
          >
            <div class="flex items-center justify-between gap-3">
              <p class="font-bold text-theme-text">{{ displayNameForDuplicate(group.name) }}</p>
              <span class="text-[10px] font-bold uppercase text-red-700 dark:text-red-400">{{ group.count }} accounts</span>
            </div>
            <div class="mt-2 space-y-1">
              <p
                v-for="customer in customersForDuplicateName(group.name)"
                :key="customer.id"
                class="text-xs text-theme-muted"
              >
                {{ customer.email || 'No email' }}
                <span :class="customer.is_email_verified ? 'text-green-700 dark:text-green-400' : 'text-amber-700 dark:text-amber-400'">
                  — {{ customer.is_email_verified ? 'verified' : 'unverified' }}
                </span>
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-theme-border bg-theme-surface shadow-sm">
        <!-- Header & Controls -->
        <div class="space-y-4 border-b border-theme-border p-5 sm:p-6">
          <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
              <div>
                <div class="flex items-center gap-2.5">
                  <h2 class="text-lg font-bold tracking-tight text-theme-text">Authentication usage</h2>
                  <span class="rounded-full border border-theme-border bg-theme-bg px-2.5 py-0.5 text-[11px] font-bold text-theme-muted">
                    {{ filteredUsers.length }} {{ filteredUsers.length === 1 ? 'customer' : 'customers' }}
                  </span>
                </div>
                <p class="mt-1 text-xs text-theme-muted">
                  Customers classified by registration method, email verification status, and booking activity.
                </p>
              </div>
            </div>

            <!-- Search + Sort -->
            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
              <div class="relative flex-1 sm:w-64">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 20 20"
                  fill="currentColor"
                  class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-theme-muted"
                  aria-hidden="true"
                >
                  <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                <input
                  v-model="searchQuery"
                  type="search"
                  placeholder="Search name, email, or phone..."
                  aria-label="Search customers"
                  class="w-full rounded-xl border border-theme-border bg-theme-bg py-2 pl-9 pr-8 text-xs text-theme-text placeholder:text-theme-muted/70 outline-none transition-colors focus:border-admin"
                />
                <button
                  v-if="searchQuery"
                  type="button"
                  aria-label="Clear search"
                  class="absolute right-2.5 top-1/2 -translate-y-1/2 text-theme-muted hover:text-theme-text"
                  @click="searchQuery = ''"
                >
                  ×
                </button>
              </div>

              <select
                v-model="sortBy"
                aria-label="Sort customers"
                class="rounded-xl border border-theme-border bg-theme-bg px-3 py-2 text-xs font-semibold text-theme-text outline-none transition-colors focus:border-admin"
              >
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
                <option value="name">Name (A–Z)</option>
                <option value="bookings">Most bookings</option>
              </select>
            </div>
          </div>

          <!-- Filter Pills with Live Counts -->
          <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-theme-border/80 bg-theme-bg/60 p-1.5">
            <button
              v-for="filter in usageFilters"
              :key="filter.value"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all"
              :class="activeFilter === filter.value
                ? 'bg-admin text-obsidian shadow-sm'
                : 'text-theme-muted hover:bg-theme-surface hover:text-theme-text'"
              @click="activeFilter = filter.value; currentPage = 1"
            >
              <span>{{ filter.label }}</span>
              <span
                class="rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                :class="activeFilter === filter.value
                  ? 'bg-black/15 text-obsidian'
                  : 'bg-theme-surface text-theme-muted border border-theme-border/70'"
              >
                {{ filterCount(filter.value) }}
              </span>
            </button>
          </div>
        </div>

        <!-- Loading Skeleton -->
        <div v-if="loading && !customers.length" class="divide-y divide-theme-border/60 p-5">
          <div v-for="n in 4" :key="n" class="flex items-center justify-between gap-4 py-3.5 animate-pulse">
            <div class="flex items-center gap-3">
              <div class="h-10 w-10 rounded-full bg-theme-border/50"></div>
              <div class="space-y-2">
                <div class="h-3.5 w-32 rounded bg-theme-border/50"></div>
                <div class="h-2.5 w-24 rounded bg-theme-border/40"></div>
              </div>
            </div>
            <div class="hidden sm:block h-3 w-44 rounded bg-theme-border/40"></div>
            <div class="h-6 w-20 rounded-full bg-theme-border/50"></div>
            <div class="h-6 w-24 rounded-full bg-theme-border/50"></div>
          </div>
        </div>

        <template v-else>
          <!-- Desktop Table -->
          <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="border-b border-theme-border bg-theme-bg/50 text-[10px] font-bold uppercase tracking-[0.14em] text-theme-muted">
                  <th class="px-5 py-3.5">Customer</th>
                  <th class="px-5 py-3.5">Email</th>
                  <th class="px-5 py-3.5">Email status</th>
                  <th class="px-5 py-3.5">Authentication</th>
                  <th class="px-5 py-3.5">Joined &amp; Activity</th>
                  <th class="px-5 py-3.5 text-right">Control</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-theme-border/60">
                <tr
                  v-for="customer in paginatedUsers"
                  :key="customer.id"
                  class="group transition-colors hover:bg-theme-bg/50"
                >
                  <!-- Customer: Avatar + Name + Phone -->
                  <td class="px-5 py-4">
                    <div class="flex items-center gap-3">
                      <div
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border text-xs font-bold"
                        :class="isGoogleCustomer(customer)
                          ? 'border-blue-500/35 bg-blue-500/10 text-blue-700 dark:text-blue-300'
                          : 'border-theme-border bg-theme-bg text-theme-text'"
                      >
                        <img
                          v-if="customer.avatar && !failedAvatars[customer.id]"
                          :src="customer.avatar"
                          :alt="customer.name || 'Customer avatar'"
                          class="h-full w-full object-cover"
                          loading="lazy"
                          @error="failedAvatars[customer.id] = true"
                        />
                        <span v-else>{{ customerInitials(customer) }}</span>
                      </div>
                      <div class="min-w-0">
                        <div class="flex items-center gap-2">
                          <span class="truncate text-sm font-semibold text-theme-text">
                            {{ customer.name || 'Unnamed customer' }}
                          </span>
                          <span
                            v-if="duplicateNameCount(customer) > 1"
                            class="shrink-0 rounded-full border border-red-500/30 bg-red-500/10 px-2 py-0.5 text-[9px] font-bold uppercase text-red-700 dark:text-red-400"
                            :title="`${duplicateNameCount(customer)} users share this name`"
                          >
                            {{ duplicateNameCount(customer) }} users
                          </span>
                        </div>
                        <p class="mt-0.5 text-xs text-theme-muted">
                          {{ formatPhone(customer.phone) }}
                        </p>
                      </div>
                    </div>
                  </td>

                  <!-- Email with click-to-copy -->
                  <td class="px-5 py-4">
                    <button
                      v-if="customer.email"
                      type="button"
                      class="group/email inline-flex max-w-[240px] items-center gap-1.5 rounded-lg px-2 py-1 -mx-2 text-left text-sm text-theme-muted transition-colors hover:bg-theme-bg hover:text-theme-text"
                      :title="`Copy ${customer.email}`"
                      @click="copyValue(customer.email, 'Customer email')"
                    >
                      <span class="truncate">{{ customer.email }}</span>
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                        class="h-3.5 w-3.5 shrink-0 opacity-0 transition-opacity group-hover/email:opacity-80"
                        aria-hidden="true"
                      >
                        <path d="M7 3.5A1.5 1.5 0 018.5 2h3.879a1.5 1.5 0 011.06.44l3.122 3.12A1.5 1.5 0 0117 6.622V12.5a1.5 1.5 0 01-1.5 1.5h-1v-3.379a3 3 0 00-.879-2.121L10.5 5.379A3 3 0 008.379 4.5H7v-1z" />
                        <path d="M4.5 6A1.5 1.5 0 003 7.5v9A1.5 1.5 0 004.5 18h7a1.5 1.5 0 001.5-1.5v-5.879a1.5 1.5 0 00-.44-1.06L9.44 6.439A1.5 1.5 0 008.378 6H4.5z" />
                      </svg>
                    </button>
                    <span v-else class="text-sm text-theme-muted">—</span>
                  </td>

                  <!-- Email Status -->
                  <td class="px-5 py-4">
                    <div class="inline-flex flex-col items-start gap-1">
                      <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider"
                        :class="customer.is_email_verified
                          ? 'border border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                          : 'border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-400'"
                      >
                        <span
                          class="h-1.5 w-1.5 rounded-full"
                          :class="customer.is_email_verified ? 'bg-emerald-400' : 'bg-amber-400'"
                        ></span>
                        {{ customer.is_email_verified ? 'Verified' : 'Unverified' }}
                      </span>
                      <span class="text-[11px] text-theme-muted">
                        {{ customer.email_verified_at ? formatDate(customer.email_verified_at) : 'Awaiting verification' }}
                      </span>
                    </div>
                  </td>

                  <!-- Authentication Provider -->
                  <td class="px-5 py-4">
                    <span
                      class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider"
                      :class="providerLabel(customer).className"
                    >
                      <svg
                        v-if="isGoogleCustomer(customer)"
                        viewBox="0 0 24 24"
                        class="h-3.5 w-3.5 shrink-0"
                        aria-hidden="true"
                      >
                        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                      </svg>
                      <svg
                        v-else
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                        class="h-3.5 w-3.5 shrink-0 opacity-75"
                        aria-hidden="true"
                      >
                        <path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" />
                        <path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" />
                      </svg>
                      <span>{{ providerLabel(customer).label }}</span>
                    </span>
                  </td>

                  <!-- Joined & Bookings -->
                  <td class="px-5 py-4">
                    <p class="text-xs font-semibold text-theme-text">{{ formatDate(customer.created_at) }}</p>
                    <p class="mt-0.5 text-[11px] text-theme-muted">
                      {{ bookingSummary(customer) }}
                    </p>
                  </td>

                  <!-- Control -->
                  <td class="px-5 py-4 text-right">
                    <button
                      v-if="isGoogleCustomer(customer)"
                      type="button"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/30 bg-red-500/[0.06] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-red-700 transition-colors hover:border-red-500/50 hover:bg-red-500/15 dark:text-red-400"
                      @click="unlinkGoogleCustomer(customer)"
                    >
                      <span>Unlink</span>
                    </button>
                    <span
                      v-else
                      class="inline-flex items-center rounded-lg border border-theme-border/60 bg-theme-bg/50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-theme-muted"
                    >
                      Password
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Mobile Card List -->
          <div v-if="paginatedUsers.length" class="divide-y divide-theme-border/60 md:hidden">
            <article
              v-for="customer in paginatedUsers"
              :key="`mobile-${customer.id}`"
              class="space-y-3 p-4"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                  <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border text-xs font-bold"
                    :class="isGoogleCustomer(customer)
                      ? 'border-blue-500/35 bg-blue-500/10 text-blue-700 dark:text-blue-300'
                      : 'border-theme-border bg-theme-bg text-theme-text'"
                  >
                    <img
                      v-if="customer.avatar && !failedAvatars[customer.id]"
                      :src="customer.avatar"
                      :alt="customer.name || 'Customer avatar'"
                      class="h-full w-full object-cover"
                      loading="lazy"
                      @error="failedAvatars[customer.id] = true"
                    />
                    <span v-else>{{ customerInitials(customer) }}</span>
                  </div>
                  <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-theme-text">{{ customer.name || 'Unnamed customer' }}</p>
                    <button
                      v-if="customer.email"
                      type="button"
                      class="block max-w-full truncate text-left text-xs text-theme-muted hover:text-theme-text"
                      @click="copyValue(customer.email, 'Customer email')"
                    >
                      {{ customer.email }}
                    </button>
                  </div>
                </div>
                <button
                  v-if="isGoogleCustomer(customer)"
                  type="button"
                  class="shrink-0 rounded-lg border border-red-500/30 bg-red-500/[0.06] px-2.5 py-1 text-[10px] font-bold uppercase text-red-700 dark:text-red-400"
                  @click="unlinkGoogleCustomer(customer)"
                >
                  Unlink
                </button>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                  :class="customer.is_email_verified
                    ? 'border border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                    : 'border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-400'"
                >
                  <span class="h-1.5 w-1.5 rounded-full" :class="customer.is_email_verified ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                  {{ customer.is_email_verified ? 'Verified' : 'Unverified' }}
                </span>
                <span
                  class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                  :class="providerLabel(customer).className"
                >
                  {{ providerLabel(customer).label }}
                </span>
                <span class="text-[11px] text-theme-muted">{{ formatPhone(customer.phone) }}</span>
              </div>

              <div class="flex items-center justify-between border-t border-theme-border/40 pt-2 text-[11px] text-theme-muted">
                <span>Joined {{ formatDate(customer.created_at) }}</span>
                <span>{{ bookingSummary(customer) }}</span>
              </div>
            </article>
          </div>

          <!-- Empty State -->
          <div v-if="!filteredUsers.length" class="flex flex-col items-center justify-center px-6 py-12 text-center">
            <p class="text-sm font-semibold text-theme-text">No customers match your current view.</p>
            <p class="mt-1 text-xs text-theme-muted">Try adjusting the filter pill or clearing the search query.</p>
            <button
              v-if="activeFilter !== 'all' || searchQuery.trim()"
              type="button"
              class="mt-4 rounded-xl border border-theme-border bg-theme-bg px-4 py-2 text-xs font-bold text-theme-text hover:border-admin"
              @click="activeFilter = 'all'; searchQuery = ''; currentPage = 1"
            >
              Reset filters
            </button>
          </div>

          <!-- Pagination Footer -->
          <div
            v-if="totalPages > 1"
            class="flex flex-col gap-2 border-t border-theme-border bg-theme-bg/40 px-5 py-3.5 text-xs text-theme-muted sm:flex-row sm:items-center sm:justify-between"
          >
            <span>
              Showing <strong class="text-theme-text">{{ pageStart }}–{{ pageEnd }}</strong> of
              <strong class="text-theme-text">{{ filteredUsers.length }}</strong> customers
            </span>
            <div class="flex items-center gap-2">
              <button
                type="button"
                :disabled="currentPage <= 1"
                class="rounded-lg border border-theme-border bg-theme-surface px-3 py-1.5 text-xs font-bold text-theme-text disabled:cursor-not-allowed disabled:opacity-40"
                @click="currentPage--"
              >
                Previous
              </button>
              <span class="px-1 font-semibold text-theme-text">{{ currentPage }} / {{ totalPages }}</span>
              <button
                type="button"
                :disabled="currentPage >= totalPages"
                class="rounded-lg border border-theme-border bg-theme-surface px-3 py-1.5 text-xs font-bold text-theme-text disabled:cursor-not-allowed disabled:opacity-40"
                @click="currentPage++"
              >
                Next
              </button>
            </div>
          </div>
        </template>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import client from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';
import { useConfirm } from '@/core/composables/useConfirm';

const toast = useToast();
const { confirm } = useConfirm();
const loading = ref(false);
const saving = ref(false);
const testing = ref(false);
const googleClientId = ref('');
const extraGoogleClientIds = ref('');
const googleAuthEnabled = ref(true);
const googleRequestExtendedProfile = ref(true);
const customers = ref([]);
const activeFilter = ref('all');
const searchQuery = ref('');
const sortBy = ref('newest');
const currentPage = ref(1);
const PAGE_SIZE = 10;
const failedAvatars = reactive({});
const testResult = ref(null);
const windowLocationOrigin = typeof window !== 'undefined' ? window.location.origin : '';
const resolvedApiBase = String(client?.defaults?.baseURL || '/api/v1').replace(/\/+$/, '');
const socialLoginApiUrl = resolvedApiBase.startsWith('http')
  ? `${resolvedApiBase}/auth/social-login`
  : `${windowLocationOrigin}${resolvedApiBase}/auth/social-login`;

function extractApiError(error, fallback) {
  const data = error?.response?.data;
  if (typeof data?.message === 'string' && data.message.trim()) return data.message;
  if (typeof data?.error === 'string' && data.error.trim()) return data.error;
  if (typeof data?.error?.message === 'string' && data.error.message.trim()) return data.error.message;
  if (typeof data?.data?.message === 'string' && data.data.message.trim()) return data.data.message;
  return fallback;
}

async function copyValue(value, label) {
  if (!value || typeof navigator === 'undefined' || !navigator.clipboard) {
    toast.error(`Could not copy ${label}`);
    return;
  }
  try {
    await navigator.clipboard.writeText(value);
    toast.success(`${label} copied`);
  } catch {
    toast.error(`Could not copy ${label}`);
  }
}

const usageFilters = [
  { label: 'All', value: 'all' },
  { label: 'Google', value: 'google' },
  { label: 'Normal', value: 'local' },
  { label: 'Verified', value: 'verified' },
  { label: 'Unverified', value: 'unverified' },
  { label: 'Repeated names', value: 'duplicate_names' },
];

const googleConfigured = computed(() => Boolean(googleClientId.value.trim()));

const connectionStatusLabel = computed(() => {
  if (!googleAuthEnabled.value) return 'Disabled';
  if (!googleConfigured.value) return 'Needs setup';
  if (testResult.value?.connected) return 'Active and running';
  if (testResult.value) return 'Test failed';
  return 'Configured, not tested';
});

const connectionStatusClass = computed(() => {
  if (!googleAuthEnabled.value) return 'text-theme-muted';
  if (!googleConfigured.value) return 'text-amber-700 dark:text-amber-400';
  if (testResult.value?.connected) return 'text-green-700 dark:text-green-400';
  if (testResult.value) return 'text-red-700 dark:text-red-400';
  return 'text-blue-700 dark:text-blue-300';
});

const connectionDotClass = computed(() => {
  if (!googleAuthEnabled.value) return 'bg-theme-muted';
  if (!googleConfigured.value) return 'bg-amber-400';
  if (testResult.value?.connected) return 'bg-green-400';
  if (testResult.value) return 'bg-red-400';
  return 'bg-blue-400';
});

const connectionBadgeLabel = computed(() => {
  if (!googleAuthEnabled.value) return 'Disabled';
  if (!googleConfigured.value) return 'Not connected';
  if (testResult.value?.connected) return 'Active';
  if (testResult.value) return 'Failed';
  return 'Configured';
});

const connectionBadgeClass = computed(() => {
  if (!googleAuthEnabled.value) return 'border-theme-border bg-theme-surface text-theme-muted';
  if (!googleConfigured.value) return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400';
  if (testResult.value?.connected) return 'border-green-500/30 bg-green-500/10 text-green-700 dark:text-green-400';
  if (testResult.value) return 'border-red-500/30 bg-red-500/10 text-red-700 dark:text-red-400';
  return 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300';
});

const googleUsers = computed(() =>
  customers.value.filter(customer => String(customer.auth_provider || '').toLowerCase() === 'google')
);

const localUsers = computed(() =>
  customers.value.filter(customer => {
    const provider = String(customer.auth_provider || 'local').toLowerCase();
    return provider === 'local' || provider === '';
  })
);

const verifiedUsers = computed(() =>
  customers.value.filter(customer => customer.is_email_verified === true)
);

const unverifiedUsers = computed(() =>
  customers.value.filter(customer => customer.is_email_verified !== true)
);

const duplicateNameGroups = computed(() => {
  const counts = new Map();
  customers.value.forEach(customer => {
    const name = String(customer.name || '').trim().toLowerCase();
    if (name) counts.set(name, (counts.get(name) || 0) + 1);
  });
  return [...counts.entries()]
    .filter(([, count]) => count > 1)
    .map(([name, count]) => ({ name, count }));
});

function duplicateNameCount(customer) {
  const name = String(customer.name || '').trim().toLowerCase();
  return duplicateNameGroups.value.find(group => group.name === name)?.count || 0;
}

function displayNameForDuplicate(normalizedName) {
  return customers.value.find(customer =>
    String(customer.name || '').trim().toLowerCase() === normalizedName
  )?.name || normalizedName;
}

function customersForDuplicateName(normalizedName) {
  return customers.value.filter(customer =>
    String(customer.name || '').trim().toLowerCase() === normalizedName
  );
}

const filteredUsers = computed(() => {
  let list = customers.value;
  if (activeFilter.value === 'google') list = googleUsers.value;
  else if (activeFilter.value === 'local') list = localUsers.value;
  else if (activeFilter.value === 'verified') list = verifiedUsers.value;
  else if (activeFilter.value === 'unverified') list = unverifiedUsers.value;
  else if (activeFilter.value === 'duplicate_names') {
    list = customers.value.filter(customer => duplicateNameCount(customer) > 1);
  }

  const query = searchQuery.value.trim().toLowerCase();
  if (query) {
    list = list.filter((customer) => {
      const name = String(customer.name || '').toLowerCase();
      const email = String(customer.email || '').toLowerCase();
      const phone = String(customer.phone || '').toLowerCase();
      return name.includes(query) || email.includes(query) || phone.includes(query);
    });
  }

  const sorted = [...list];
  if (sortBy.value === 'oldest') {
    sorted.sort((a, b) => new Date(a.created_at || 0).getTime() - new Date(b.created_at || 0).getTime());
  } else if (sortBy.value === 'name') {
    sorted.sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
  } else if (sortBy.value === 'bookings') {
    sorted.sort((a, b) => Number(b.total_bookings || 0) - Number(a.total_bookings || 0));
  } else {
    sorted.sort((a, b) => new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime());
  }

  return sorted;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / PAGE_SIZE)));

const paginatedUsers = computed(() => {
  const safePage = Math.min(currentPage.value, totalPages.value);
  const start = (safePage - 1) * PAGE_SIZE;
  return filteredUsers.value.slice(start, start + PAGE_SIZE);
});

const pageStart = computed(() => (filteredUsers.value.length ? (currentPage.value - 1) * PAGE_SIZE + 1 : 0));
const pageEnd = computed(() => Math.min(currentPage.value * PAGE_SIZE, filteredUsers.value.length));

watch([searchQuery, sortBy, activeFilter], () => {
  currentPage.value = 1;
});

function filterCount(value) {
  if (value === 'google') return googleUsers.value.length;
  if (value === 'local') return localUsers.value.length;
  if (value === 'verified') return verifiedUsers.value.length;
  if (value === 'unverified') return unverifiedUsers.value.length;
  if (value === 'duplicate_names') {
    return customers.value.filter(customer => duplicateNameCount(customer) > 1).length;
  }
  return customers.value.length;
}

function isGoogleCustomer(customer) {
  return String(customer?.auth_provider || '').toLowerCase() === 'google';
}

function customerInitials(customer) {
  const source = String(customer?.name || customer?.email || '?').trim();
  const parts = source.split(/\s+/).filter(Boolean);
  if (parts.length >= 2) {
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
  }
  return source.slice(0, 2).toUpperCase();
}

function formatPhone(phone) {
  const cleaned = String(phone || '').trim();
  if (!cleaned || cleaned.toUpperCase() === 'N/A') return 'No phone number';
  return cleaned;
}

function bookingSummary(customer) {
  const count = Number(customer?.total_bookings || 0);
  if (count === 0) return 'No bookings yet';
  return count === 1 ? '1 booking' : `${count} bookings`;
}

function providerLabel(customer) {
  const provider = String(customer.auth_provider || 'local').toLowerCase();
  if (provider === 'google') {
    return { label: 'Google', className: 'bg-blue-500/10 text-blue-700 dark:text-blue-400 border border-blue-500/25' };
  }
  if (provider === 'apple') {
    return { label: 'Apple', className: 'bg-theme-text/10 text-theme-text border border-theme-border' };
  }
  return { label: 'Registration form', className: 'bg-theme-bg text-theme-muted border border-theme-border' };
}

function formatDate(value) {
  if (!value) return '—';
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
}

async function loadPage() {
  loading.value = true;
  try {
    const [settingsResponse, customersResponse] = await Promise.all([
      client.get('/admin/settings'),
      client.get('/admin/customers'),
    ]);
    const settings = settingsResponse.data?.data || settingsResponse.data || {};
    const primaryId = String(settings.google_client_id || '').trim();
    googleClientId.value = primaryId;
    const allIds = String(settings.google_client_ids || '')
      .split(',')
      .map((id) => id.trim())
      .filter((id) => id && id !== primaryId);
    extraGoogleClientIds.value = allIds.join(', ');
    googleAuthEnabled.value = String(settings.google_auth_enabled ?? 'true').toLowerCase() === 'true';
    googleRequestExtendedProfile.value = String(settings.google_request_extended_profile ?? 'true').toLowerCase() !== 'false';
    customers.value = customersResponse.data?.data || [];
  } catch (error) {
    toast.error(extractApiError(error, 'Failed to load Google authentication data'));
  } finally {
    loading.value = false;
  }
}

function loadGoogleIdentityScript() {
  return new Promise((resolve) => {
    if (window.google?.accounts?.oauth2 || window.google?.accounts?.id) {
      resolve(true);
      return;
    }

    const existing = document.querySelector('script[data-candycutz-google-identity], script[src="https://accounts.google.com/gsi/client"]');
    if (existing) {
      existing.addEventListener('load', () => resolve(Boolean(window.google?.accounts?.oauth2 || window.google?.accounts?.id)), { once: true });
      existing.addEventListener('error', () => resolve(false), { once: true });
      return;
    }

    const script = document.createElement('script');
    script.src = 'https://accounts.google.com/gsi/client';
    script.async = true;
    script.defer = true;
    script.dataset.candycutzGoogleIdentity = 'true';
    script.onload = () => resolve(Boolean(window.google?.accounts?.oauth2 || window.google?.accounts?.id));
    script.onerror = () => resolve(false);
    document.head.appendChild(script);
  });
}

async function testConnection() {
  if (!googleAuthEnabled.value) {
    toast.error('Google sign-in is disabled');
    testResult.value = {
      connected: false,
      message: 'Google sign-in is disabled.',
      tested_at: new Date().toLocaleString(),
    };
    return;
  }
  if (!googleConfigured.value) {
    toast.error('Save a Google Client ID before testing');
    return;
  }

  testing.value = true;
  testResult.value = null;

  try {
    const [browserReady, response] = await Promise.all([
      loadGoogleIdentityScript(),
      client.post('/admin/google-auth/test', { client_id: googleClientId.value.trim() }),
    ]);

    if (!browserReady) {
      testResult.value = {
        connected: false,
        message: 'The Google Identity Services script could not load in this browser (check network or ad-blocker).',
        tested_at: new Date().toLocaleString(),
      };
      toast.error('Google connection test failed');
      return;
    }

    const data = response.data?.data || response.data || {};
    const popupReady = Boolean(window.google?.accounts?.oauth2?.initTokenClient);
    testResult.value = {
      connected: data.connected === true,
      message: `${data.message || 'Google connection verified.'}${popupReady ? ' Browser OAuth popup client is ready.' : ''}`,
      browser_ready: browserReady,
      tested_at: new Date().toLocaleString(),
    };
    toast.success('Google connection is active and running');
  } catch (error) {
    testResult.value = {
      connected: false,
      message: extractApiError(error, 'Google connection test failed.'),
      tested_at: new Date().toLocaleString(),
    };
    toast.error(testResult.value.message);
  } finally {
    testing.value = false;
  }
}

async function unlinkGoogleCustomer(customer) {
  const accepted = await confirm({
    title: 'Unlink Google account?',
    message: `${customer.name || 'This customer'} will no longer be linked to Google. A local password must be set before email/password login.`,
    confirmText: 'Unlink Google',
    variant: 'danger',
  });
  if (!accepted) return;

  try {
    await client.post(`/admin/google-auth/users/${customer.id}/unlink`);
    toast.success('Google account link removed');
    await loadPage();
  } catch (error) {
    toast.error(extractApiError(error, 'Failed to unlink Google account'));
  }
}

async function saveConnection() {
  const clientId = googleClientId.value.trim();
  const extraIds = extraGoogleClientIds.value
    .split(',')
    .map((id) => id.trim())
    .filter(Boolean);

  if (googleAuthEnabled.value && !clientId) {
    toast.error('Enter a Google Web Client ID before enabling Google sign-in');
    return;
  }
  if (clientId && !clientId.endsWith('.apps.googleusercontent.com')) {
    toast.error('Enter a valid Google OAuth Web Client ID ending in .apps.googleusercontent.com');
    return;
  }
  const invalidExtra = extraIds.find((id) => !id.endsWith('.apps.googleusercontent.com'));
  if (invalidExtra) {
    toast.error(`Invalid additional Client ID: ${invalidExtra}`);
    return;
  }

  const combinedIds = Array.from(new Set([clientId, ...extraIds].filter(Boolean)));

  saving.value = true;
  try {
    await client.post('/admin/settings', {
      settings: {
        google_client_id: clientId,
        google_client_ids: combinedIds.join(','),
        google_auth_enabled: googleAuthEnabled.value ? 'true' : 'false',
        google_request_extended_profile: googleRequestExtendedProfile.value ? 'true' : 'false',
      },
    });
    toast.success(
      googleAuthEnabled.value
        ? 'Google Authentication connection saved'
        : 'Google Authentication disabled and saved'
    );
    if (googleAuthEnabled.value && clientId) {
      await testConnection();
    } else {
      testResult.value = null;
    }
  } catch (error) {
    toast.error(extractApiError(error, 'Failed to save Google Authentication'));
  } finally {
    saving.value = false;
  }
}

onMounted(loadPage);
</script>

<style scoped>
.step-number {
  display: inline-flex;
  height: 1.75rem;
  width: 1.75rem;
  flex: 0 0 1.75rem;
  align-items: center;
  justify-content: center;
  border-radius: 9999px;
  border: 1px solid rgb(59 130 246 / 0.25);
  background: rgb(59 130 246 / 0.10);
  color: rgb(96 165 250);
  font-size: 0.75rem;
  font-weight: 800;
}
</style>
