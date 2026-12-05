<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface backdrop-blur-xl shadow-xl overflow-hidden flex flex-col">
    <!-- Filter & Search Controls -->
    <div class="border-b border-theme-border p-4 flex flex-col sm:flex-row gap-3.5 justify-between items-center bg-theme-bg">
      <div class="flex items-center gap-2 rounded-xl bg-theme-surface-subtle border border-theme-border px-3 py-1.5 w-full sm:w-auto">
        <FunnelIcon class="h-3.5 w-3.5 text-[#FF6700] shrink-0" />
        <select
          :value="filterType"
          @change="$emit('update:filterType', $event.target.value)"
          class="bg-transparent text-theme-text/80 text-xs outline-none cursor-pointer w-full sm:w-auto"
        >
          <option value="all" class="bg-theme-surface">All Action Types</option>
          <option value="login" class="bg-theme-surface">Logins</option>
          <option value="appointment" class="bg-theme-surface">Appointments</option>
          <option value="payment" class="bg-theme-surface">Payments</option>
          <option value="user" class="bg-theme-surface">Users</option>
          <option value="barber" class="bg-theme-surface">Barbers</option>
          <option value="service" class="bg-theme-surface">Services</option>
          <option value="blog" class="bg-theme-surface">Blog Posts</option>
          <option value="system" class="bg-theme-surface">System Operations</option>
        </select>
      </div>

      <div class="flex items-center gap-2 rounded-xl bg-theme-surface-subtle border border-theme-border px-3 py-1.5 w-full sm:w-72">
        <MagnifyingGlassIcon class="h-3.5 w-3.5 text-theme-muted shrink-0" />
        <input
          :value="search"
          @input="$emit('update:search', $event.target.value)"
          type="text"
          placeholder="Search user, action, entity, IP..."
          class="bg-transparent text-theme-text text-xs outline-none w-full placeholder:text-theme-muted/60"
        />
        <button
          v-if="search"
          type="button"
          @click="$emit('update:search', '')"
          class="text-theme-muted hover:text-theme-text text-xs"
        >
          ✕
        </button>
      </div>
    </div>

    <!-- Audit Events Table -->
    <div class="overflow-x-auto custom-scrollbar">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-theme-border bg-theme-bg">
            <th class="p-4 text-[10px] font-bold uppercase tracking-widest text-theme-muted">Timestamp</th>
            <th class="p-4 text-[10px] font-bold uppercase tracking-widest text-theme-muted">Actor</th>
            <th class="p-4 text-[10px] font-bold uppercase tracking-widest text-theme-muted">Action</th>
            <th class="p-4 text-[10px] font-bold uppercase tracking-widest text-theme-muted">Entity Target</th>
            <th class="p-4 text-[10px] font-bold uppercase tracking-widest text-theme-muted">IP Address</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/[0.03]">
          <tr v-if="loading">
            <td colspan="5" class="p-12 text-center">
              <div class="inline-flex items-center gap-2.5 text-theme-muted">
                <ArrowPathIcon class="w-5 h-5 animate-spin text-[#FF6700]" />
                <span class="text-xs font-medium">Loading audit history...</span>
              </div>
            </td>
          </tr>
          <tr v-else-if="logs.length === 0">
            <td colspan="5" class="p-16 text-center">
              <ClipboardDocumentListIcon class="w-10 h-10 mx-auto mb-2 text-theme-muted/60" />
              <p class="text-theme-muted font-semibold text-sm">No audit logs found</p>
              <p class="text-xs text-theme-muted mt-0.5">Try clearing filters or search keywords.</p>
            </td>
          </tr>
          <tr v-for="log in logs" :key="log.id" class="hover:bg-theme-surface/[0.02] transition-colors">
            <!-- Timestamp -->
            <td class="p-4 text-xs font-mono text-theme-muted whitespace-nowrap">
              {{ new Date(log.created_at).toLocaleString() }}
            </td>

            <!-- User -->
            <td class="p-4">
              <div class="flex items-center gap-2.5">
                <div class="h-8 w-8 rounded-lg bg-[#FF6700]/10 border border-[#FF6700]/20 flex items-center justify-center text-[#FF6700] text-xs font-bold shrink-0">
                  {{ (log.user_name || '?').charAt(0).toUpperCase() }}
                </div>
                <div class="flex flex-col min-w-0">
                  <span class="text-xs font-medium text-theme-text truncate">{{ log.user_name || 'System Auto' }}</span>
                  <span class="text-[10px] text-theme-muted uppercase tracking-wider">{{ log.user_role || 'System' }}</span>
                </div>
              </div>
            </td>

            <!-- Action -->
            <td class="p-4">
              <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-lg shrink-0 border" :class="getIconColorForAction(log.action)">
                  <component :is="getIconForAction(log.action)" class="w-3.5 h-3.5" />
                </div>
                <span class="text-xs font-medium text-theme-text capitalize">{{ (log.action || '').replace(/_/g, ' ') }}</span>
              </div>
            </td>

            <!-- Entity -->
            <td class="p-4">
              <span class="text-[11px] uppercase tracking-wider bg-theme-surface-subtle border border-theme-border px-2.5 py-1 rounded-lg text-theme-muted font-mono">
                {{ log.entity_type }} <span v-if="log.entity_id" class="text-[#FF6700]">#{{ log.entity_id }}</span>
              </span>
            </td>

            <!-- IP Address -->
            <td class="p-4 text-xs font-mono text-theme-muted">
              {{ log.ip_address || '0.0.0.0' }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import {
  FunnelIcon,
  MagnifyingGlassIcon,
  ArrowPathIcon,
  ClipboardDocumentListIcon
} from '@heroicons/vue/24/outline';

defineProps({
  logs: {
    type: Array,
    required: true
  },
  loading: {
    type: Boolean,
    default: false
  },
  filterType: {
    type: String,
    default: 'all'
  },
  search: {
    type: String,
    default: ''
  },
  getIconForAction: {
    type: Function,
    required: true
  },
  getIconColorForAction: {
    type: Function,
    required: true
  }
});

defineEmits(['update:filterType', 'update:search']);
</script>

