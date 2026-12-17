import { defineStore } from 'pinia';
import { publicApi } from '@/shared/api/old_publicApi';

const DEFAULT_TTL_MS = 5 * 60 * 1000; // 5 minutes memory cache
const SWR_STORAGE_KEY = 'candycutz_public_swr_v1';

// Track per-store-instance in-flight promises and invalidation epochs so
// concurrent mounts share one request and invalidated responses cannot overwrite fresh clears.
const storeConcurrencyState = new WeakMap();

function getConcurrencyState(store) {
  let entry = storeConcurrencyState.get(store);
  if (!entry) {
    entry = {
      inFlight: new Map(),
      epochs: {
        settings: 0,
        services: 0,
        categories: 0,
        testimonials: 0,
        gallery: 0,
        galleryCategories: 0,
      },
    };
    storeConcurrencyState.set(store, entry);
  }
  return entry;
}

function coalesceRevalidation(store, key, loadingProp, assignData) {
  const state = getConcurrencyState(store);
  const existing = state.inFlight.get(key);
  if (existing) {
    return existing;
  }

  const requestEpoch = state.epochs[key] || 0;
  store[loadingProp] = true;

  const promise = (async () => {
    try {
      await assignData(requestEpoch, state.epochs);
    } finally {
      if (state.inFlight.get(key) === promise) {
        state.inFlight.delete(key);
      }
      if (requestEpoch === (state.epochs[key] || 0)) {
        store[loadingProp] = false;
      }
    }
    return store[key];
  })();

  state.inFlight.set(key, promise);
  return promise;
}

function readPersistedSwr() {
  if (typeof window === 'undefined' || !window.sessionStorage) return {};
  try {
    const raw = window.sessionStorage.getItem(SWR_STORAGE_KEY);
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
}

function writePersistedSwr(state) {
  if (typeof window === 'undefined' || !window.sessionStorage) return;
  try {
    window.sessionStorage.setItem(
      SWR_STORAGE_KEY,
      JSON.stringify({
        settings: state.settings,
        settingsLastFetched: state.settingsLastFetched,
        services: state.services,
        servicesLastFetched: state.servicesLastFetched,
        categories: state.categories,
        categoriesLastFetched: state.categoriesLastFetched,
        testimonials: state.testimonials,
        testimonialsLastFetched: state.testimonialsLastFetched,
        gallery: state.gallery,
        galleryLastFetched: state.galleryLastFetched,
        galleryCategories: state.galleryCategories,
        galleryCategoriesLastFetched: state.galleryCategoriesLastFetched,
      })
    );
  } catch {
    // Ignore storage quota errors cleanly
  }
}

export const usePublicContentStore = defineStore('publicContent', {
  state: () => {
    const cached = readPersistedSwr();
    return {
      settings: cached.settings || null,
      settingsLastFetched: cached.settingsLastFetched || 0,
      settingsLoading: false,

      services: Array.isArray(cached.services) ? cached.services : [],
      servicesLastFetched: cached.servicesLastFetched || 0,
      servicesLoading: false,

      categories: Array.isArray(cached.categories) ? cached.categories : [],
      categoriesLastFetched: cached.categoriesLastFetched || 0,
      categoriesLoading: false,

      testimonials: Array.isArray(cached.testimonials) ? cached.testimonials : [],
      testimonialsLastFetched: cached.testimonialsLastFetched || 0,
      testimonialsLoading: false,

      gallery: Array.isArray(cached.gallery) ? cached.gallery : [],
      galleryLastFetched: cached.galleryLastFetched || 0,
      galleryLoading: false,

      galleryCategories: Array.isArray(cached.galleryCategories) ? cached.galleryCategories : [],
      galleryCategoriesLastFetched: cached.galleryCategoriesLastFetched || 0,
      galleryCategoriesLoading: false,
    };
  },

  getters: {
    isSettingsFresh: (state) => Date.now() - state.settingsLastFetched < DEFAULT_TTL_MS,
    isServicesFresh: (state) => Date.now() - state.servicesLastFetched < DEFAULT_TTL_MS,
    isCategoriesFresh: (state) => Date.now() - state.categoriesLastFetched < DEFAULT_TTL_MS,
    isTestimonialsFresh: (state) => Date.now() - state.testimonialsLastFetched < DEFAULT_TTL_MS,
    isGalleryFresh: (state) => Date.now() - state.galleryLastFetched < DEFAULT_TTL_MS,
    isGalleryCategoriesFresh: (state) => Date.now() - state.galleryCategoriesLastFetched < DEFAULT_TTL_MS,
  },

  actions: {
    clearSettingsCache() {
      const state = getConcurrencyState(this);
      state.epochs.settings += 1;
      state.inFlight.delete('settings');
      this.settingsLoading = false;
      this.settings = null;
      this.settingsLastFetched = 0;
      writePersistedSwr(this);
    },

    async getSettings(force = false) {
      if (this.settings && !force) {
        if (!this.isSettingsFresh && !this.settingsLoading) {
          this.revalidateSettings();
        }
        return this.settings;
      }

      return this.revalidateSettings();
    },

    async revalidateSettings() {
      return coalesceRevalidation(this, 'settings', 'settingsLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.settings();
          if (epoch !== epochs.settings) return;
          this.settings = response.data?.data || {};
          this.settingsLastFetched = Date.now();
          writePersistedSwr(this);
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch settings:', err);
        }
      });
    },

    async getServices(force = false) {
      if (this.services.length > 0 && !force) {
        if (!this.isServicesFresh && !this.servicesLoading) {
          this.revalidateServices();
        }
        return this.services;
      }

      return this.revalidateServices();
    },

    async revalidateServices() {
      return coalesceRevalidation(this, 'services', 'servicesLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.services();
          if (epoch !== epochs.services) return;
          const items = response.data?.data || response.data || [];
          this.services = Array.isArray(items) ? items : [];
          this.servicesLastFetched = Date.now();
          writePersistedSwr(this);
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch services:', err);
        }
      });
    },

    async getCategories(force = false) {
      if (this.categories.length > 0 && !force) {
        if (!this.isCategoriesFresh && !this.categoriesLoading) {
          this.revalidateCategories();
        }
        return this.categories;
      }

      return this.revalidateCategories();
    },

    async revalidateCategories() {
      return coalesceRevalidation(this, 'categories', 'categoriesLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.serviceCategories();
          if (epoch !== epochs.categories) return;
          const items = response.data?.data || response.data || [];
          this.categories = Array.isArray(items) ? items : [];
          this.categoriesLastFetched = Date.now();
          writePersistedSwr(this);
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch categories:', err);
        }
      });
    },

    async getTestimonials(force = false) {
      if (this.testimonials.length > 0 && !force) {
        if (!this.isTestimonialsFresh && !this.testimonialsLoading) {
          this.revalidateTestimonials();
        }
        return this.testimonials;
      }

      return this.revalidateTestimonials();
    },

    async revalidateTestimonials() {
      return coalesceRevalidation(this, 'testimonials', 'testimonialsLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.testimonials();
          if (epoch !== epochs.testimonials) return;
          const items = response.data?.data || response.data || [];
          if (Array.isArray(items)) {
            this.testimonials = items
              .filter((item) => item.review || item.comment)
              .slice(0, 12)
              .map((item) => ({
                ...item,
                client_name: item.client_name || item.customer_name || 'CandyCutz client',
                client_avatar: item.client_avatar || item.avatar_url || null,
              }));
            this.testimonialsLastFetched = Date.now();
            writePersistedSwr(this);
          }
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch testimonials:', err);
        }
      });
    },

    async getGallery(force = false) {
      if (this.gallery.length > 0 && !force) {
        if (!this.isGalleryFresh && !this.galleryLoading) {
          this.revalidateGallery();
        }
        return this.gallery;
      }

      return this.revalidateGallery();
    },

    async revalidateGallery() {
      return coalesceRevalidation(this, 'gallery', 'galleryLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.gallery();
          if (epoch !== epochs.gallery) return;
          const items = response.data?.data?.items || response.data?.data || response.data || [];
          this.gallery = Array.isArray(items) ? items : [];
          this.galleryLastFetched = Date.now();
          writePersistedSwr(this);
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch gallery:', err);
        }
      });
    },

    async getGalleryCategories(force = false) {
      if (this.galleryCategories.length > 0 && !force) {
        if (!this.isGalleryCategoriesFresh && !this.galleryCategoriesLoading) {
          this.revalidateGalleryCategories();
        }
        return this.galleryCategories;
      }

      return this.revalidateGalleryCategories();
    },

    async revalidateGalleryCategories() {
      return coalesceRevalidation(this, 'galleryCategories', 'galleryCategoriesLoading', async (epoch, epochs) => {
        try {
          const response = await publicApi.galleryCategories();
          if (epoch !== epochs.galleryCategories) return;
          const items = response.data?.data || response.data || [];
          this.galleryCategories = Array.isArray(items) ? items : [];
          this.galleryCategoriesLastFetched = Date.now();
          writePersistedSwr(this);
        } catch (err) {
          console.error('[PublicContentStore] Failed to fetch gallery categories:', err);
        }
      });
    },

    invalidate(key = 'all') {
      const state = getConcurrencyState(this);
      const keysToBump = [];
      if (key === 'all' || key === 'settings') {
        this.settingsLastFetched = 0;
        keysToBump.push('settings');
      }
      if (key === 'all' || key === 'services') {
        this.servicesLastFetched = 0;
        keysToBump.push('services');
      }
      if (key === 'all' || key === 'categories') {
        this.categoriesLastFetched = 0;
        keysToBump.push('categories');
      }
      if (key === 'all' || key === 'testimonials') {
        this.testimonials = [];
        this.testimonialsLastFetched = 0;
        keysToBump.push('testimonials');
      }
      if (key === 'all' || key === 'gallery') {
        this.galleryLastFetched = 0;
        this.galleryCategoriesLastFetched = 0;
        keysToBump.push('gallery', 'galleryCategories');
      }
      if (key === 'all' || key === 'galleryCategories') {
        this.galleryCategoriesLastFetched = 0;
        keysToBump.push('galleryCategories');
      }
      keysToBump.forEach((k) => {
        state.epochs[k] = (state.epochs[k] || 0) + 1;
        state.inFlight.delete(k);
      });
      writePersistedSwr(this);
    },

    clearTestimonialsCache() {
      this.invalidate('testimonials');
      if (typeof window !== 'undefined' && 'caches' in window) {
        window.caches
          .keys()
          .then((names) =>
            Promise.all(
              names.map((name) =>
                window.caches.open(name).then((cache) =>
                  cache.keys().then((requests) =>
                    Promise.all(
                      requests
                        .filter((req) => req.url.includes('/testimonials'))
                        .map((req) => cache.delete(req))
                    )
                  )
                )
              )
            )
          )
          .catch(() => {});
      }
    },
  },
});
