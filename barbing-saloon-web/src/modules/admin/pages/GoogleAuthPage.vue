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
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-theme-border bg-theme-surface">
        <div class="flex flex-col gap-3 border-b border-theme-border p-5 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h2 class="text-lg font-bold text-theme-text">Authentication usage</h2>
            <p class="mt-1 text-xs text-theme-muted">Customers classified by their registration method.</p>
          </div>
          <div class="flex rounded-xl border border-theme-border p-1">
            <button
              v-for="filter in usageFilters"
              :key="filter.value"
              type="button"
              class="rounded-lg px-3 py-2 text-xs font-bold"
              :class="activeFilter === filter.value ? 'bg-admin text-obsidian' : 'text-theme-muted'"
              @click="activeFilter = filter.value"
            >
              {{ filter.label }}
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead>
              <tr class="border-b border-theme-border text-[10px] uppercase tracking-wider text-theme-muted">
                <th class="px-5 py-3">Customer</th>
                <th class="px-5 py-3">Email</th>
                <th class="px-5 py-3">Email status</th>
                <th class="px-5 py-3">Authentication</th>
                <th class="px-5 py-3">Joined</th>
                <th class="px-5 py-3 text-right">Control</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="customer in filteredUsers" :key="customer.id" class="border-b border-theme-border/60 last:border-0">
                <td class="px-5 py-4">
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-theme-text">{{ customer.name || 'Unnamed customer' }}</span>
                    <span
                      v-if="duplicateNameCount(customer) > 1"
                      class="rounded-full border border-red-500/30 bg-red-500/10 px-2 py-0.5 text-[9px] font-bold uppercase text-red-700 dark:text-red-400"
                      :title="`${duplicateNameCount(customer)} users share this name`"
                    >
                      {{ duplicateNameCount(customer) }} users
                    </span>
                  </div>
                </td>
                <td class="px-5 py-4 text-sm text-theme-muted">{{ customer.email || '—' }}</td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                    :class="customer.is_email_verified
                      ? 'border border-green-500/20 bg-green-500/10 text-green-700 dark:text-green-400'
                      : 'border border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-400'"
                  >
                    {{ customer.is_email_verified ? 'Verified' : 'Unverified' }}
                  </span>
                  <p v-if="customer.email_verified_at" class="mt-1 text-[10px] text-theme-muted">
                    {{ formatDate(customer.email_verified_at) }}
                  </p>
                </td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                    :class="providerLabel(customer).className"
                  >
                    {{ providerLabel(customer).label }}
                  </span>
                </td>
                <td class="px-5 py-4 text-xs text-theme-muted">{{ formatDate(customer.created_at) }}</td>
                <td class="px-5 py-4 text-right">
                  <button
                    v-if="String(customer.auth_provider || '').toLowerCase() === 'google'"
                    type="button"
                    class="rounded-lg border border-red-500/30 px-3 py-2 text-[10px] font-bold uppercase text-red-700 dark:text-red-400 hover:bg-red-500/10"
                    @click="unlinkGoogleCustomer(customer)"
                  >
                    Unlink
                  </button>
                  <span v-else class="text-[10px] text-theme-muted">—</span>
                </td>
              </tr>
              <tr v-if="!filteredUsers.length">
                <td colspan="6" class="px-5 py-10 text-center text-sm text-theme-muted">No customers match this filter.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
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
  if (activeFilter.value === 'google') return googleUsers.value;
  if (activeFilter.value === 'local') return localUsers.value;
  if (activeFilter.value === 'verified') return verifiedUsers.value;
  if (activeFilter.value === 'unverified') return unverifiedUsers.value;
  if (activeFilter.value === 'duplicate_names') {
    return customers.value.filter(customer => duplicateNameCount(customer) > 1);
  }
  return customers.value;
});

function providerLabel(customer) {
  const provider = String(customer.auth_provider || 'local').toLowerCase();
  if (provider === 'google') {
    return { label: 'Google', className: 'bg-blue-500/10 text-blue-700 dark:text-blue-400 border border-blue-500/20' };
  }
  if (provider === 'apple') {
    return { label: 'Apple', className: 'bg-theme-text/10 text-theme-text border border-theme-border' };
  }
  return { label: 'Registration form', className: 'bg-theme-surface-subtle text-theme-muted border border-theme-border' };
}

function formatDate(value) {
  if (!value) return '—';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString();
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
