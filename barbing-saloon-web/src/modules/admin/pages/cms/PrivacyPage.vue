<template>
  <div class="space-y-6 animate-fade-in pb-16">
    <!-- Header: Ambient luxury hero, live clock & primary actions -->
    <PrivacyHeader 
      :saving="saving" 
      :loading="loading" 
      :is-dirty="isDirty" 
      @save="submit" 
      @refresh="fetchContent" 
    />

    <!-- Skeleton Preloader (Zero Layout Shift) -->
    <PrivacySkeleton v-if="loading" />

    <!-- Loaded Content Workspace -->
    <div v-else class="space-y-6 animate-slide-up">
      <!-- High-Density KPI / Section Stat Cards -->
      <PrivacyStats 
        :content="content"
        :sections="sections"
        :total-words="totalWords"
        :estimated-read-time="estimatedReadTime"
        :has-deactivation-clause="hasDeactivationClause"
      />

      <!-- Section Navigation Tabs & Interactive Preview Switcher -->
      <PrivacyNavTabs 
        v-model:active-tab="activeTab" 
        :sections-count="sections.length"
      />

      <!-- Interactive Public Simulation Mode -->
      <div v-if="activeTab === 'preview'" class="transition-all duration-300">
        <PrivacyLivePreview 
          :content="content"
          :sections="sections"
          :preview-hero-image="previewHeroImage"
          :hero-opacity="heroOpacity"
          :hero-height="heroHeight"
          @exit="activeTab = 'all'"
        />
      </div>

      <!-- Editor Forms Container -->
      <div v-else class="space-y-6">
        <!-- 1. Headline & Hero Cover Form -->
        <div v-show="activeTab === 'all' || activeTab === 'hero'">
          <PrivacyHeroForm 
            ref="heroFormRef"
            :content="content"
            v-model:hero-opacity="heroOpacity"
            v-model:hero-height="heroHeight"
            v-model:privacy-version="privacyVersion"
            :preview-hero-image="previewHeroImage"
            @image-selected="selectHeroImage"
            @clear-image="handleClearImage"
          />
        </div>

        <!-- 2. Legal Clauses & Articles Editor -->
        <div v-show="activeTab === 'all' || activeTab === 'clauses'">
          <PrivacySectionsForm 
            :sections="sections"
            :has-deactivation-clause="hasDeactivationClause"
            @add-section="addSection"
            @remove-section="removeSection"
            @move-section="moveSection"
          />
        </div>

        <!-- Bottom Action Bar -->
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xl">
          <div class="flex items-center gap-2.5 text-xs text-theme-muted">
            <span class="h-2 w-2 rounded-full" :class="isDirty ? 'bg-amber-400' : 'bg-emerald-400'"></span>
            <span>{{ isDirty ? 'Unsaved modifications pending' : 'All policy clauses in sync with production' }}</span>
            <span v-if="lastSaved" class="text-theme-muted/60">• Last synced {{ lastSaved }}</span>
          </div>

          <button 
            @click="submit" 
            :disabled="saving" 
            class="flex items-center justify-center min-h-[42px] w-full sm:w-auto gap-2 rounded-xl bg-gradient-to-r from-admin to-admin-light px-6 py-2.5 text-xs font-bold text-obsidian shadow-[0_4px_15px_rgba(255,103,0,0.25)] hover:shadow-[0_6px_20px_rgba(255,103,0,0.4)] active:scale-[0.98] transition-all disabled:opacity-50"
          >
            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-obsidian border-t-transparent"></span>
            <CheckIcon v-else class="h-4 w-4" />
            <span>{{ saving ? 'Saving Changes...' : 'Save All Changes' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Floating Sticky Bar on Unsaved Changes -->
    <PrivacyStickyBar :is-dirty="isDirty" :saving="saving" @save="submit" />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { CheckIcon } from '@heroicons/vue/24/outline';
import { usePrivacyCms } from './composables/usePrivacyCms';
import PrivacyHeader from './components/privacy/PrivacyHeader.vue';
import PrivacyStats from './components/privacy/PrivacyStats.vue';
import PrivacySkeleton from './components/privacy/PrivacySkeleton.vue';
import PrivacyNavTabs from './components/privacy/PrivacyNavTabs.vue';
import PrivacyHeroForm from './components/privacy/PrivacyHeroForm.vue';
import PrivacySectionsForm from './components/privacy/PrivacySectionsForm.vue';
import PrivacyLivePreview from './components/privacy/PrivacyLivePreview.vue';
import PrivacyStickyBar from './components/privacy/PrivacyStickyBar.vue';

const {
  content,
  sections,
  saving,
  loading,
  lastSaved,
  isDirty,
  activeTab,
  privacyVersion,
  heroOpacity,
  heroHeight,
  previewHeroImage,
  totalWords,
  estimatedReadTime,
  hasDeactivationClause,
  selectHeroImage,
  clearHeroImage,
  addSection,
  removeSection,
  moveSection,
  fetchContent,
  saveContent
} = usePrivacyCms();

const heroFormRef = ref(null);

const handleClearImage = () => {
  clearHeroImage(heroFormRef.value?.imageInput);
};

const submit = () => {
  saveContent(heroFormRef.value?.imageInput);
};

onMounted(() => {
  fetchContent();
});
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.animate-slide-up {
  animation: slideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes slideUp {
  from { opacity: 0; transform: translateY(12px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
