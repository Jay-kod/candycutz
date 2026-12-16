import { ref } from 'vue';
import { resolveAlertPresentation } from '../alerts/alertCatalog';

const toasts = ref([]);
let idCounter = 0;

const DEDUPE_WINDOW_MS = 1500;
const EXIT_ANIMATION_MS = 280;
const DEFAULT_DURATION_MS = {
  success: 4200,
  error: 5500,
  warning: 4800,
  info: 4200,
  loading: 0,
};

/** @type {Map<number, { timeoutId: ReturnType<typeof setTimeout>|null, exitId: ReturnType<typeof setTimeout>|null, remaining: number, startedAt: number, duration: number }>} */
const timerMap = new Map();

function clearTimers(id) {
  const entry = timerMap.get(id);
  if (!entry) return;
  if (entry.timeoutId) {
    clearTimeout(entry.timeoutId);
    entry.timeoutId = null;
  }
  if (entry.exitId) {
    clearTimeout(entry.exitId);
    entry.exitId = null;
  }
  timerMap.delete(id);
}

function scheduleAutoDismiss(id, duration) {
  clearTimers(id);
  if (!duration || duration <= 0) return;

  const entry = {
    timeoutId: null,
    exitId: null,
    remaining: duration,
    startedAt: Date.now(),
    duration,
  };
  entry.timeoutId = setTimeout(() => {
    dismiss(id);
  }, duration);
  timerMap.set(id, entry);
}

function normalizeShorthandArgs(type, messageOrOptions, durationOrOptions) {
  if (messageOrOptions && typeof messageOrOptions === 'object') {
    return { ...messageOrOptions, type };
  }
  if (typeof durationOrOptions === 'number') {
    return { type, message: messageOrOptions, duration: durationOrOptions };
  }
  if (durationOrOptions && typeof durationOrOptions === 'object') {
    return { ...durationOrOptions, type, message: messageOrOptions };
  }
  return { type, message: messageOrOptions };
}

function buildToastRecord(id, rawOptions) {
  const presentation = resolveAlertPresentation(rawOptions);
  const persistent =
    rawOptions.persistent === true ||
    presentation.type === 'loading' ||
    presentation.hasRetry ||
    presentation.hasAction;

  const defaultDur = DEFAULT_DURATION_MS[presentation.type] ?? 4200;
  const duration = persistent
    ? 0
    : typeof rawOptions.duration === 'number'
      ? rawOptions.duration
      : defaultDur;

  return {
    id,
    type: presentation.type,
    tone: presentation.tone,
    category: presentation.category,
    title: presentation.title,
    message: presentation.message,
    closeLabel: presentation.closeLabel,
    primaryLabel: presentation.primaryLabel,
    primaryExternal: presentation.primaryExternal,
    isInteractive: presentation.isInteractive,
    hasRetry: presentation.hasRetry,
    hasAction: presentation.hasAction,
    onAction: typeof rawOptions.onAction === 'function' ? rawOptions.onAction : null,
    onRetry: typeof rawOptions.onRetry === 'function' ? rawOptions.onRetry : null,
    actionHref: rawOptions.actionHref || null,
    actionRoute: rawOptions.actionRoute || null,
    duration,
    persistent,
    visible: true,
    paused: false,
    createdAt: Date.now(),
  };
}

function dismiss(id) {
  const entry = timerMap.get(id);
  if (entry?.timeoutId) {
    clearTimeout(entry.timeoutId);
    entry.timeoutId = null;
  }

  const target = toasts.value.find((t) => t.id === id);
  if (!target) {
    clearTimers(id);
    return;
  }

  target.visible = false;

  const exitId = setTimeout(() => {
    toasts.value = toasts.value.filter((t) => t.id !== id);
    clearTimers(id);
  }, EXIT_ANIMATION_MS);

  timerMap.set(id, {
    timeoutId: null,
    exitId,
    remaining: 0,
    startedAt: 0,
    duration: 0,
  });
}

function dismissAll() {
  for (const id of Array.from(timerMap.keys())) {
    clearTimers(id);
  }
  toasts.value = [];
}

function show(options = {}) {
  const now = Date.now();
  const normalizedType = options.type || 'info';
  const normalizedMsg = String(options.message || '').trim();

  // Coalesce rapid duplicate alerts within 1.5s to prevent API error storms
  if (normalizedType !== 'loading' && normalizedMsg) {
    const duplicate = toasts.value.find(
      (t) =>
        t.visible &&
        t.type === normalizedType &&
        t.message === normalizedMsg &&
        now - t.createdAt < DEDUPE_WINDOW_MS
    );
    if (duplicate) {
      update(duplicate.id, options);
      return duplicate.id;
    }
  }

  // Cap active visible alerts to 1 so rapid notifications never stack or bloat the DOM
  if (toasts.value.length > 0) {
    for (const existing of toasts.value) {
      clearTimers(existing.id);
    }
    toasts.value = [];
  }

  const id = ++idCounter;
  const record = buildToastRecord(id, options);
  toasts.value.push(record);

  if (record.duration > 0) {
    scheduleAutoDismiss(id, record.duration);
  }

  return id;
}

function update(id, nextOptions = {}) {
  const index = toasts.value.findIndex((t) => t.id === id);
  if (index === -1) {
    return show(nextOptions);
  }

  const current = toasts.value[index];
  const merged = {
    category: current.category,
    ...nextOptions,
    type: nextOptions.type || current.type,
    message: nextOptions.message !== undefined ? nextOptions.message : current.message,
  };

  const updated = buildToastRecord(id, merged);
  toasts.value.splice(index, 1, updated);

  clearTimers(id);
  if (updated.duration > 0) {
    scheduleAutoDismiss(id, updated.duration);
  }

  return id;
}

function pause(id) {
  const entry = timerMap.get(id);
  const target = toasts.value.find((t) => t.id === id);
  if (!entry || !entry.timeoutId || !target) return;

  clearTimeout(entry.timeoutId);
  entry.timeoutId = null;
  const elapsed = Date.now() - entry.startedAt;
  entry.remaining = Math.max(400, entry.remaining - elapsed);
  target.paused = true;
}

function resume(id) {
  const entry = timerMap.get(id);
  const target = toasts.value.find((t) => t.id === id);
  if (!entry || !target || !target.visible || target.persistent || entry.timeoutId) return;

  target.paused = false;
  entry.startedAt = Date.now();
  entry.timeoutId = setTimeout(() => {
    dismiss(id);
  }, entry.remaining);
}

/**
 * Execute an async operation wrapped in a 3-stage morphing alert card:
 *   1. Loading card with spinner pill
 *   2. Success card (with optional primary CTA like "View live")
 *   3. Problem card with automatic "Try again" pill that re-invokes taskFn
 */
async function run(taskFn, config = {}) {
  const category = config.category || null;
  const loadingOpts =
    typeof config.loading === 'string'
      ? { message: config.loading, category }
      : { category, ...(config.loading || {}) };

  const id = show({
    type: 'loading',
    ...loadingOpts,
  });

  try {
    const result = await taskFn();
    const resolvedSuccess =
      typeof config.success === 'function' ? config.success(result) : config.success;

    if (resolvedSuccess === false) {
      dismiss(id);
    } else {
      const successOpts =
        typeof resolvedSuccess === 'string'
          ? { message: resolvedSuccess }
          : resolvedSuccess || { message: 'Action completed successfully.' };

      update(id, {
        type: 'success',
        category,
        ...successOpts,
      });
    }
    return result;
  } catch (err) {
    const resolvedError =
      typeof config.error === 'function' ? config.error(err) : config.error;

    const fallbackMsg =
      err?.response?.data?.message ||
      err?.message ||
      'Please ensure you are connected to the internet and try again.';

    const errorOpts =
      typeof resolvedError === 'string'
        ? { message: resolvedError }
        : resolvedError || { message: fallbackMsg };

    const allowRetry = config.allowRetry !== false;

    update(id, {
      type: 'error',
      category,
      message: errorOpts.message || fallbackMsg,
      ...errorOpts,
      onRetry: allowRetry
        ? () => {
            dismiss(id);
            return run(taskFn, config).catch(() => {});
          }
        : undefined,
    });

    throw err;
  }
}

export function useToast() {
  const success = (messageOrOptions, durationOrOptions) =>
    show(normalizeShorthandArgs('success', messageOrOptions, durationOrOptions));

  const error = (messageOrOptions, durationOrOptions) =>
    show(normalizeShorthandArgs('error', messageOrOptions, durationOrOptions));

  const warning = (messageOrOptions, durationOrOptions) =>
    show(normalizeShorthandArgs('warning', messageOrOptions, durationOrOptions));

  const info = (messageOrOptions, durationOrOptions) =>
    show(normalizeShorthandArgs('info', messageOrOptions, durationOrOptions));

  const loading = (messageOrOptions, options) =>
    show(normalizeShorthandArgs('loading', messageOrOptions, options));

  return {
    toasts,
    show,
    update,
    run,
    loading,
    success,
    error,
    warning,
    info,
    dismiss,
    dismissAll,
    pause,
    resume,
  };
}
