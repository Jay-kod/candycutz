<template>
  <SuperAdminLayout>
    <div class="space-y-4 sm:space-y-5 pb-12 max-w-[1600px] mx-auto w-full min-w-0 animate-fade-in">
      <!-- Secure Documentation Vault Header -->
      <section class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-emerald-700 dark:text-emerald-300">
                <LockClosedIcon class="h-3.5 w-3.5 shrink-0" />
                <span>Super Admin Only · Authenticated &amp; No-Store</span>
              </span>
              <span
                v-if="catalogMeta.catalog_total"
                class="inline-flex items-center gap-1.5 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-2.5 py-1 text-[11px] font-medium text-[var(--color-text-secondary)]"
              >
                <DocumentTextIcon class="h-3.5 w-3.5 text-[var(--color-accent)]" />
                <span>{{ catalogMeta.total }} / {{ catalogMeta.catalog_total }} docs</span>
              </span>
            </div>

            <h1 class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] tracking-tight">
              System Documentation Vault
            </h1>
            <p class="text-xs sm:text-sm text-[var(--color-text-secondary)] max-w-2xl">
              Complete architecture, environment variables, security controls, database schema, and migration runbooks served privately over Sanctum authentication.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button
              type="button"
              :disabled="downloadingSpec || !catalogMeta.openapi_available"
              class="inline-flex items-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-3.5 py-2 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)] disabled:opacity-50 transition-colors cursor-pointer"
              @click="downloadOpenApi"
            >
              <ArrowDownTrayIcon class="h-4 w-4 text-[var(--color-accent)]" />
              <span>{{ downloadingSpec ? 'Exporting...' : 'Download OpenAPI JSON' }}</span>
            </button>

            <button
              type="button"
              :disabled="!activeDoc?.markdown"
              class="inline-flex items-center gap-2 rounded-xl bg-[var(--color-accent)] px-3.5 py-2 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-50 transition-opacity cursor-pointer"
              @click="copyMarkdown"
            >
              <ClipboardDocumentIcon class="h-4 w-4" />
              <span>Copy Markdown</span>
            </button>
          </div>
        </div>

        <!-- Search & Mobile Catalog Toggle -->
        <div class="mt-4 pt-4 border-t border-[var(--color-border)] flex flex-col sm:flex-row gap-3">
          <div class="relative flex-1 min-w-0">
            <MagnifyingGlassIcon class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-[var(--color-text-muted)]" />
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search documentation titles, endpoints, env vars, or procedures..."
              aria-label="Search documentation"
              class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] pl-10 pr-4 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent)]/40"
              @input="handleSearchInput"
            />
          </div>

          <button
            type="button"
            class="lg:hidden inline-flex items-center justify-between gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-4 py-2.5 text-xs font-semibold text-[var(--color-text-primary)] cursor-pointer"
            @click="mobileCatalogOpen = !mobileCatalogOpen"
          >
            <span class="inline-flex items-center gap-2">
              <BookOpenIcon class="h-4 w-4 text-[var(--color-accent)]" />
              <span>{{ mobileCatalogOpen ? 'Hide Document Index' : 'Browse Document Index' }}</span>
            </span>
            <ChevronDownIcon class="h-4 w-4 transition-transform" :class="{ 'rotate-180': mobileCatalogOpen }" />
          </button>
        </div>
      </section>

      <!-- Main Split Workspace -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
        <!-- Sidebar Catalog -->
        <aside
          :class="mobileCatalogOpen ? 'block' : 'hidden lg:block'"
          class="lg:col-span-4 xl:col-span-3 min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3.5 sm:p-4 lg:sticky lg:top-20 space-y-3.5"
        >
          <!-- Category Filter Chips -->
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="cat in categoryFilters"
              :key="cat"
              type="button"
              :class="[
                'rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors cursor-pointer',
                activeCategory === cat
                  ? 'bg-[var(--color-accent)] text-white'
                  : 'border border-[var(--color-border)] bg-[var(--color-bg-primary)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]',
              ]"
              @click="activeCategory = cat"
            >
              {{ cat }}
            </button>
          </div>

          <!-- Loading Skeleton -->
          <div v-if="loadingCatalog" class="space-y-2.5 animate-pulse">
            <div v-for="i in 6" :key="i" class="h-16 rounded-xl bg-[var(--color-bg-primary)] border border-[var(--color-border)]"></div>
          </div>

          <!-- Catalog Empty -->
          <div
            v-else-if="filteredDocuments.length === 0"
            class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-primary)] p-4 text-center text-xs text-[var(--color-text-secondary)]"
          >
            No documentation pages matched "{{ searchQuery }}".
          </div>

          <!-- Document List -->
          <nav v-else aria-label="Documentation Index" class="space-y-2 max-h-[68vh] overflow-y-auto pr-1">
            <button
              v-for="item in filteredDocuments"
              :key="item.slug"
              type="button"
              :class="[
                'w-full text-left rounded-xl border p-3 transition-all cursor-pointer',
                selectedSlug === item.slug
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/10 shadow-xs'
                  : 'border-[var(--color-border)] bg-[var(--color-bg-primary)] hover:border-[var(--color-accent)]/50',
              ]"
              @click="selectDocument(item.slug)"
            >
              <div class="flex items-center justify-between gap-2 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)]">
                  {{ item.category }}
                </span>
                <span class="text-[10px] text-[var(--color-text-muted)]">
                  {{ item.reading_time_minutes }} min
                </span>
              </div>
              <p class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] leading-snug">
                {{ item.title }}
              </p>
              <p class="mt-1 text-[11px] text-[var(--color-text-secondary)] line-clamp-2">
                {{ item.excerpt || item.summary }}
              </p>
            </button>
          </nav>
        </aside>

        <!-- Document Reader Pane -->
        <main class="lg:col-span-8 xl:col-span-9 min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 lg:p-8">
          <!-- Loading Reader -->
          <div v-if="loadingDoc" class="space-y-4 animate-pulse">
            <div class="h-8 w-2/3 rounded-lg bg-[var(--color-bg-primary)]"></div>
            <div class="h-4 w-1/3 rounded-lg bg-[var(--color-bg-primary)]"></div>
            <div class="h-64 rounded-xl bg-[var(--color-bg-primary)]"></div>
          </div>

          <!-- Error State -->
          <div
            v-else-if="docError"
            role="alert"
            class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-6 text-center space-y-3"
          >
            <p class="text-sm font-semibold text-rose-700 dark:text-rose-300">
              {{ docError }}
            </p>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] px-4 py-2 text-xs font-semibold text-[var(--color-text-primary)] cursor-pointer"
              @click="loadDocument(selectedSlug || 'readme')"
            >
              Retry Loading Document
            </button>
          </div>

          <!-- Active Document Content -->
          <template v-else-if="activeDoc">
            <header class="pb-4 mb-5 border-b border-[var(--color-border)] space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-md bg-[var(--color-accent)]/15 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[var(--color-accent)]">
                  {{ activeDoc.category }}
                </span>
                <span class="text-xs font-mono text-[var(--color-text-muted)]">
                  {{ activeDoc.source_path }}
                </span>
              </div>
              <h2 class="font-display text-xl sm:text-2xl font-bold text-[var(--color-text-primary)]">
                {{ activeDoc.title }}
              </h2>
              <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[var(--color-text-secondary)]">
                <span>{{ activeDoc.reading_time_minutes }} min read</span>
                <span>{{ formatBytes(activeDoc.size_bytes) }}</span>
                <span v-if="activeDoc.updated_at">Updated {{ formatDate(activeDoc.updated_at) }}</span>
              </div>
            </header>

            <!-- Collapsible On-This-Page TOC -->
            <div
              v-if="activeDoc.headings?.length"
              class="mb-6 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3.5"
            >
              <button
                type="button"
                class="w-full flex items-center justify-between text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] cursor-pointer"
                @click="tocOpen = !tocOpen"
              >
                <span>On This Page ({{ activeDoc.headings.length }} sections)</span>
                <ChevronDownIcon class="h-4 w-4 transition-transform" :class="{ 'rotate-180': tocOpen }" />
              </button>
              <ul v-if="tocOpen" class="mt-2.5 grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs">
                <li
                  v-for="heading in activeDoc.headings"
                  :key="heading.id"
                  :class="heading.level === 3 ? 'pl-3' : ''"
                >
                  <button
                    type="button"
                    class="text-left text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] transition-colors truncate max-w-full cursor-pointer"
                    @click="scrollToHeading(heading.id)"
                  >
                    {{ heading.text }}
                  </button>
                </li>
              </ul>
            </div>

            <!-- Sanitized Markdown HTML -->
            <article
              ref="articleRef"
              class="doc-prose min-w-0"
              @click="handleArticleClick"
              v-html="sanitizedHtml"
            ></article>
          </template>
        </main>
      </div>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import DOMPurify from 'dompurify';
import {
  ArrowDownTrayIcon,
  BookOpenIcon,
  ChevronDownIcon,
  ClipboardDocumentIcon,
  DocumentTextIcon,
  LockClosedIcon,
  MagnifyingGlassIcon,
} from '@heroicons/vue/24/outline';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import { superadminApi } from '@/shared/api/old_superadminApi';
import { useToast } from '@/core/composables/useToast';

const route = useRoute();
const router = useRouter();
const toast = useToast();

const catalogMeta = ref({
  documents: [],
  categories: [],
  total: 0,
  catalog_total: 0,
  openapi_available: false,
});
const activeDoc = ref(null);
const selectedSlug = ref('');
const searchQuery = ref('');
const activeCategory = ref('All');
const loadingCatalog = ref(true);
const loadingDoc = ref(false);
const downloadingSpec = ref(false);
const docError = ref('');
const mobileCatalogOpen = ref(false);
const tocOpen = ref(false);
const articleRef = ref(null);

let searchTimer = null;

function unwrapData(res) {
  return res?.data?.data ?? res?.data ?? {};
}

const categoryFilters = computed(() => {
  const cats = Array.isArray(catalogMeta.value.categories) ? catalogMeta.value.categories : [];
  return ['All', ...cats];
});

const filteredDocuments = computed(() => {
  const docs = Array.isArray(catalogMeta.value.documents) ? catalogMeta.value.documents : [];
  if (activeCategory.value === 'All') {
    return docs;
  }
  return docs.filter((item) => item.category === activeCategory.value);
});

const sanitizedHtml = computed(() => {
  if (!activeDoc.value?.html) {
    return '';
  }
  return DOMPurify.sanitize(activeDoc.value.html, {
    ADD_ATTR: ['id', 'class'],
  });
});

async function loadCatalog(search = '') {
  loadingCatalog.value = true;
  try {
    const params = search.trim() ? { search: search.trim() } : {};
    const res = await superadminApi.docsList(params);
    catalogMeta.value = unwrapData(res);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Unable to load documentation index.');
  } finally {
    loadingCatalog.value = false;
  }
}

async function loadDocument(slug) {
  if (!slug) {
    return;
  }
  loadingDoc.value = true;
  docError.value = '';
  selectedSlug.value = slug;

  try {
    const res = await superadminApi.docBySlug(slug);
    activeDoc.value = unwrapData(res);
  } catch (err) {
    activeDoc.value = null;
    docError.value = err?.response?.data?.message || 'Could not load this documentation page.';
  } finally {
    loadingDoc.value = false;
  }
}

function selectDocument(slug) {
  mobileCatalogOpen.value = false;
  if (route.params.slug !== slug) {
    router.push(`/superadmin/docs/${slug}`);
  } else {
    loadDocument(slug);
  }
}

function handleSearchInput() {
  if (searchTimer) {
    clearTimeout(searchTimer);
  }
  searchTimer = setTimeout(() => {
    loadCatalog(searchQuery.value);
  }, 250);
}

function scrollToHeading(id) {
  const el = document.getElementById(id);
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function handleArticleClick(event) {
  const anchor = event.target?.closest?.('a');
  if (!anchor) {
    return;
  }

  const href = anchor.getAttribute('href') || '';
  if (!href) {
    return;
  }

  if (href.startsWith('#')) {
    event.preventDefault();
    scrollToHeading(href.slice(1));
    return;
  }

  if (href.startsWith('http://') || href.startsWith('https://')) {
    anchor.setAttribute('target', '_blank');
    anchor.setAttribute('rel', 'noopener noreferrer');
    return;
  }

  const cleanHref = href.split('#')[0].replace(/^\.?\//, '');
  const slugMap = activeDoc.value?.slug_map || {};
  const mappedSlug = slugMap[href] || slugMap[cleanHref] || slugMap[cleanHref.split('/').pop()];

  if (mappedSlug) {
    event.preventDefault();
    selectDocument(mappedSlug);
  } else if (cleanHref === 'docs/openapi.json' || cleanHref === 'openapi.json') {
    event.preventDefault();
    downloadOpenApi();
  }
}

async function copyMarkdown() {
  if (!activeDoc.value?.markdown) {
    return;
  }
  try {
    await navigator.clipboard.writeText(activeDoc.value.markdown);
    toast.success('Markdown copied to clipboard.');
  } catch {
    toast.error('Clipboard copy unavailable in this browser.');
  }
}

async function downloadOpenApi() {
  downloadingSpec.value = true;
  try {
    const res = await superadminApi.docsOpenApi();
    const spec = unwrapData(res);
    const blob = new Blob([JSON.stringify(spec, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'candycutz-openapi.json';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
    toast.success('Downloaded OpenAPI specification.');
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Failed to download OpenAPI specification.');
  } finally {
    downloadingSpec.value = false;
  }
}

function formatBytes(bytes) {
  const value = Number(bytes) || 0;
  if (value < 1024) {
    return `${value} B`;
  }
  return `${(value / 1024).toFixed(1)} KB`;
}

function formatDate(iso) {
  try {
    return new Date(iso).toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
    });
  } catch {
    return iso;
  }
}

watch(
  () => route.params.slug,
  (newSlug) => {
    const target = typeof newSlug === 'string' && newSlug ? newSlug : 'readme';
    if (target !== selectedSlug.value || !activeDoc.value) {
      loadDocument(target);
    }
  }
);

onMounted(async () => {
  await loadCatalog();
  const initialSlug = typeof route.params.slug === 'string' && route.params.slug ? route.params.slug : 'readme';
  await loadDocument(initialSlug);
});

onUnmounted(() => {
  if (searchTimer) {
    clearTimeout(searchTimer);
    searchTimer = null;
  }
});
</script>

<style scoped>
.doc-prose :deep(h1),
.doc-prose :deep(h2),
.doc-prose :deep(h3) {
  color: var(--color-text-primary);
  font-weight: 700;
  line-height: 1.3;
  margin-top: 1.5rem;
  margin-bottom: 0.75rem;
  scroll-margin-top: 5.5rem;
}

.doc-prose :deep(h1) {
  font-size: 1.5rem;
  margin-top: 0;
}

.doc-prose :deep(h2) {
  font-size: 1.25rem;
  padding-bottom: 0.4rem;
  border-bottom: 1px solid var(--color-border);
}

.doc-prose :deep(h3) {
  font-size: 1.05rem;
}

.doc-prose :deep(p),
.doc-prose :deep(li) {
  color: var(--color-text-secondary);
  font-size: 0.9rem;
  line-height: 1.7;
}

.doc-prose :deep(p) {
  margin-bottom: 0.9rem;
}

.doc-prose :deep(ul),
.doc-prose :deep(ol) {
  padding-left: 1.25rem;
  margin-bottom: 1rem;
  list-style: disc;
}

.doc-prose :deep(ol) {
  list-style: decimal;
}

.doc-prose :deep(a) {
  color: var(--color-accent);
  font-weight: 600;
  text-decoration: underline;
  text-underline-offset: 2px;
}

.doc-prose :deep(code) {
  background: var(--color-bg-primary);
  border: 1px solid var(--color-border);
  border-radius: 0.375rem;
  padding: 0.1rem 0.35rem;
  font-size: 0.82em;
  color: var(--color-text-primary);
}

.doc-prose :deep(pre) {
  background: var(--color-bg-primary);
  border: 1px solid var(--color-border);
  border-radius: 0.75rem;
  padding: 0.95rem;
  margin-bottom: 1.1rem;
  overflow-x: auto;
  font-size: 0.8rem;
  line-height: 1.6;
}

.doc-prose :deep(pre code) {
  background: transparent;
  border: 0;
  padding: 0;
}

.doc-prose :deep(blockquote) {
  border-left: 3px solid var(--color-accent);
  background: var(--color-bg-primary);
  border-radius: 0 0.75rem 0.75rem 0;
  padding: 0.75rem 1rem;
  margin-bottom: 1rem;
}

.doc-prose :deep(.doc-table-wrap) {
  margin-bottom: 1.25rem;
  border: 1px solid var(--color-border);
  border-radius: 0.75rem;
  overflow-x: auto;
}

.doc-prose :deep(table) {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
}

.doc-prose :deep(th),
.doc-prose :deep(td) {
  padding: 0.6rem 0.8rem;
  border-bottom: 1px solid var(--color-border);
  text-align: left;
  color: var(--color-text-secondary);
}

.doc-prose :deep(th) {
  background: var(--color-bg-primary);
  color: var(--color-text-primary);
  font-weight: 700;
}

.doc-prose :deep(hr) {
  border: 0;
  border-top: 1px solid var(--color-border);
  margin: 1.5rem 0;
}
</style>
