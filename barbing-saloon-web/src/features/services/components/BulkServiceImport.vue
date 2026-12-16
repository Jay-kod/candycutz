<template>
  <button
    type="button"
    class="rounded-xl border border-admin/40 bg-admin/10 px-4 py-2.5 text-sm font-bold text-admin transition hover:bg-admin/20"
    @click="openDialog"
  >
    Bulk upload PDF
  </button>

  <Teleport to="body">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-[120] flex items-center justify-center bg-black/75 p-3 backdrop-blur-sm sm:p-6"
      @click.self="closeDialog"
    >
      <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="bulk-service-import-title"
        :aria-busy="parsing || saving"
        class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-3xl border border-theme-border bg-theme-surface shadow-2xl"
      >
        <header class="flex items-start justify-between gap-4 border-b border-theme-border p-5 sm:p-6">
          <div>
            <h2 id="bulk-service-import-title" class="font-display text-xl font-bold text-theme-text sm:text-2xl">
              Bulk upload services
            </h2>
            <p class="mt-1 text-sm text-theme-text-muted">
              Upload a text-based PDF, review every row, then import all services together.
            </p>
          </div>
          <button
            type="button"
            class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-theme-border text-theme-text-muted transition hover:bg-theme-surface-subtle hover:text-theme-text"
            aria-label="Close bulk service import"
            :disabled="saving || parsing"
            @click="closeDialog"
          >
            ×
          </button>
        </header>

        <div class="space-y-5 overflow-y-auto p-5 sm:p-6">
          <section class="rounded-2xl border border-theme-border bg-theme-surface-subtle p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-theme-text">Prepare your file (PDF, CSV, or TXT)</h3>
              <button
                type="button"
                class="rounded-lg border border-admin/40 bg-admin/10 px-3 py-1.5 text-xs font-bold text-admin transition hover:bg-admin/20 cursor-pointer"
                @click="downloadSampleTemplate"
              >
                Download CSV template
              </button>
            </div>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-relaxed text-theme-text-muted sm:text-sm">
              <li>Supports text-based PDFs (tables or pipe-separated rows), CSV spreadsheets, and TXT files.</li>
              <li>Use the 6-column header shown below. Avoid scanned images or photos of menus.</li>
              <li>Category names must match existing service categories. Price is whole NGN; duration is 5–480 minutes; Active is Yes or No.</li>
              <li>Maximum: 10 MB, 20 pages, and 100 services. Duplicate names or any invalid row block the whole import.</li>
            </ul>
            <pre class="mt-3 overflow-x-auto rounded-xl border border-theme-border bg-theme-surface px-3 py-3 text-[11px] leading-5 text-theme-text sm:text-xs">Service Name | Category | Description | Price (NGN) | Duration (minutes) | Active
Classic Haircut | Signature Haircuts | Standard haircut and finish | 2500 | 30 | Yes</pre>
          </section>

          <label class="block space-y-2">
            <span class="text-sm font-semibold text-theme-text">PDF, CSV, or TXT file</span>
            <input
              type="file"
              accept=".pdf,.csv,.txt,.tsv,application/pdf,text/csv,text/plain"
              :disabled="parsing || saving"
              class="block w-full rounded-xl border border-theme-border bg-theme-surface-subtle p-3 text-sm text-theme-text file:mr-3 file:rounded-lg file:border-0 file:bg-admin/15 file:px-3 file:py-2 file:text-xs file:font-bold file:text-admin"
              @change="handleFileChange"
            >
          </label>

          <p v-if="selectedFile" class="text-xs text-theme-text-muted">
            Selected: {{ selectedFile.name }}
          </p>
          <p v-if="parsing" role="status" aria-live="polite" class="flex items-center gap-2 text-sm text-theme-text-muted">
            <span aria-hidden="true" class="size-4 animate-spin rounded-full border-2 border-admin/30 border-t-admin"></span>
            Reading the PDF and checking services…
          </p>
          <p v-if="errorMessage" role="alert" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-300">
            {{ errorMessage }}
          </p>

          <div v-if="documentErrors.length" role="alert" class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3">
            <h3 class="text-sm font-bold text-rose-300">PDF format needs attention</h3>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-rose-200">
              <li v-for="error in documentErrors" :key="error">{{ error }}</li>
            </ul>
          </div>

          <section v-if="rows.length" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-theme-text">Preview ({{ rows.length }} services)</h3>
              <p class="text-xs font-semibold" :class="invalidCount ? 'text-rose-300' : 'text-emerald-300'">
                {{ invalidCount ? `${invalidCount} row(s) need correction` : 'All rows are ready to import' }}
              </p>
            </div>

            <div class="max-h-80 overflow-auto rounded-xl border border-theme-border">
              <table class="min-w-[320px] w-full divide-y divide-theme-border text-left text-xs sm:min-w-[900px]">
                <thead class="sticky top-0 bg-theme-surface-subtle text-theme-text-muted">
                  <tr>
                    <th class="px-3 py-2.5 font-semibold">Service</th>
                    <th class="px-3 py-2.5 font-semibold">Category</th>
                    <th class="px-3 py-2.5 font-semibold">Price</th>
                    <th class="px-3 py-2.5 font-semibold">Minutes</th>
                    <th class="px-3 py-2.5 font-semibold">Active</th>
                    <th class="px-3 py-2.5 font-semibold">Validation</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-theme-border">
                  <tr v-for="(row, index) in rows" :key="`${row.location}-${index}`">
                    <td class="max-w-56 px-3 py-3 align-top text-theme-text">
                      <span class="font-semibold">{{ row.name || 'Unnamed service' }}</span>
                      <span class="mt-1 block line-clamp-2 text-theme-text-muted">{{ row.description }}</span>
                    </td>
                    <td class="px-3 py-3 align-top text-theme-text">{{ row.categoryName || '—' }}</td>
                    <td class="px-3 py-3 align-top text-theme-text">{{ row.price ?? '—' }}</td>
                    <td class="px-3 py-3 align-top text-theme-text">{{ row.durationMinutes ?? '—' }}</td>
                    <td class="px-3 py-3 align-top text-theme-text">{{ row.isActive ? 'Yes' : 'No' }}</td>
                    <td class="max-w-72 px-3 py-3 align-top">
                      <span v-if="!row.errors.length" class="font-semibold text-emerald-300">Ready</span>
                      <ul v-else class="list-disc space-y-1 pl-4 text-rose-300">
                        <li v-for="error in row.errors" :key="error">{{ error }}</li>
                      </ul>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <footer class="flex flex-wrap justify-end gap-3 border-t border-theme-border p-4 sm:p-5">
          <p v-if="saving" role="status" aria-live="polite" class="mr-auto flex items-center gap-2 text-sm text-theme-text-muted">
            <span aria-hidden="true" class="size-4 animate-spin rounded-full border-2 border-admin/30 border-t-admin"></span>
            Saving services to the catalogue…
          </p>
          <button
            type="button"
            class="rounded-xl border border-theme-border px-5 py-2.5 text-sm font-semibold text-theme-text transition hover:bg-theme-surface-subtle"
            :disabled="saving || parsing"
            @click="closeDialog"
          >
            Cancel
          </button>
          <button
            type="button"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-admin px-5 py-2.5 text-sm font-bold text-white transition hover:bg-admin-light disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="!canImport"
            @click="importServices"
          >
            <span v-if="saving" aria-hidden="true" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
            <span>{{ saving ? 'Importing…' : `Import ${readyCount} services` }}</span>
          </button>
        </footer>
      </section>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, ref } from 'vue';
import { catalogueApi } from '@/features/catalogue/api';
import { useToast } from '@/core/composables/useToast';
import { parseServiceImportLines } from '@/features/services/utils/parseServiceImportLines';

const props = defineProps({
  existingServices: { type: Array, default: () => [] }
});

const emit = defineEmits(['imported']);
const toast = useToast();
const isOpen = ref(false);
const parsing = ref(false);
const saving = ref(false);
const selectedFile = ref(null);
const rows = ref([]);
const documentErrors = ref([]);
const errorMessage = ref('');

const invalidCount = computed(() => rows.value.filter(row => row.errors.length > 0).length);
const readyRows = computed(() => rows.value.filter(row => row.errors.length === 0));
const readyCount = computed(() => readyRows.value.length);
const canImport = computed(() =>
  !parsing.value
  && !saving.value
  && rows.value.length > 0
  && invalidCount.value === 0
  && documentErrors.value.length === 0
  && !errorMessage.value
);

function openDialog() {
  selectedFile.value = null;
  rows.value = [];
  documentErrors.value = [];
  errorMessage.value = '';
  isOpen.value = true;
}

function closeDialog() {
  if (!saving.value && !parsing.value) isOpen.value = false;
}

async function downloadSampleTemplate() {
  let sampleCategory = 'Signature Haircuts';
  try {
    const res = await catalogueApi.getCategories();
    const list = Array.isArray(res.data?.data) ? res.data.data : [];
    if (list[0]?.name) sampleCategory = list[0].name;
  } catch {
    // Fallback to default category name
  }

  const csvContent = [
    'Service Name,Category,Description,Price (NGN),Duration (minutes),Active',
    `"Classic Haircut","${sampleCategory}","Standard haircut and razor finish",2500,30,Yes`,
    `"Executive Fade","${sampleCategory}","Precision skin fade with hot towel",5000,45,Yes`
  ].join('\n');

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = 'candycutz-services-template.csv';
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
}

async function handleFileChange(event) {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;

  selectedFile.value = file;
  rows.value = [];
  documentErrors.value = [];
  errorMessage.value = '';
  parsing.value = true;

  try {
    const [{ readServiceImportPdf }, categoryResponse] = await Promise.all([
      import('@/features/services/utils/readServiceImportPdf'),
      catalogueApi.getCategories()
    ]);
    const categories = Array.isArray(categoryResponse.data?.data) ? categoryResponse.data.data : [];
    if (!categories.length) {
      throw new Error('Create at least one service category before importing services.');
    }

    const lines = await readServiceImportPdf(file);
    const parsed = parseServiceImportLines(lines, categories, props.existingServices);
    rows.value = parsed.rows;
    documentErrors.value = parsed.documentErrors;
  } catch (error) {
    errorMessage.value = error?.message || 'Could not read this PDF. Please check the file and try again.';
  } finally {
    parsing.value = false;
  }
}

function importErrorMessage(error) {
  const fieldErrors = error?.fieldErrors || error?.details?.field_errors;
  if (fieldErrors && typeof fieldErrors === 'object') {
    const first = Object.values(fieldErrors).flat().find(Boolean);
    if (first) return String(first);
  }
  return error?.message || 'Failed to import services.';
}

async function importServices() {
  if (!canImport.value) return;

  saving.value = true;
  errorMessage.value = '';
  const loadingToastId =
    typeof toast.loading === 'function'
      ? toast.loading({
          category: 'upload',
          message: `Importing ${readyRows.value.length} grooming services...`,
          loadingLabel: 'Importing...',
        })
      : null;
  try {
    const services = readyRows.value.map(row => ({
      name: row.name.trim(),
      category_id: row.categoryId,
      description: row.description,
      price: row.price,
      duration_minutes: row.durationMinutes,
      is_active: row.isActive
    }));
    await catalogueApi.bulkCreateServices({ services });
    if (loadingToastId && typeof toast.update === 'function') {
      toast.update(loadingToastId, {
        type: 'success',
        category: 'upload',
        title: 'Services imported!',
        message: `${services.length} services have been added to your live catalogue.`,
      });
    } else {
      toast.success(`${services.length} services imported successfully.`);
    }
    isOpen.value = false;
    emit('imported');
  } catch (error) {
    errorMessage.value = importErrorMessage(error);
    if (loadingToastId && typeof toast.update === 'function') {
      toast.update(loadingToastId, {
        type: 'error',
        category: 'upload',
        title: 'Import failed',
        message: errorMessage.value,
        retryLabel: 'Try again',
        onRetry: () => {
          importServices();
        },
      });
    } else {
      toast.error(errorMessage.value);
    }
  } finally {
    saving.value = false;
  }
}
</script>
