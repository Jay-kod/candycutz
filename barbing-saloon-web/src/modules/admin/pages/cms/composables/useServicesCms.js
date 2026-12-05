import { ref, computed, onBeforeUnmount } from 'vue';
import { getActivePinia } from 'pinia';
import { useToast } from '@/core/composables/useToast';
import api from '@/shared/api/client';
import { getStorageUrl } from '@/core/utils/url';
import { usePublicContentStore } from '@/core/stores/publicContent.store';
import {
  clampHeroHeight,
  DEFAULT_PAGE_HERO_HEIGHT,
  resolveHeroHeightFromSettings
} from '@/core/utils/heroHeight';

export function useServicesCms() {
  const toast = useToast();
  const saving = ref(false);
  const loading = ref(false);
  const lastSaved = ref(null);
  const initialSnapshot = ref(null);
  const activeTab = ref('all');

  const content = ref({
    services_title: 'Our Premium Services',
    services_subtitle: 'Explore our full range of grooming services designed to keep you looking sharp and feeling confident.'
  });

  const catalogServices = ref([]);
  const catalogLoading = ref(false);
  const currentHeroImage = ref('');
  const heroImageFile = ref(null);
  const heroImageInput = ref(null);
  const heroOpacity = ref(76);
  const heroHeight = ref(DEFAULT_PAGE_HERO_HEIGHT);
  const removeHeroImage = ref(false);
  const heroPreviewUrl = ref('');

  const clearHeroPreviewUrl = () => {
    if (heroPreviewUrl.value) URL.revokeObjectURL(heroPreviewUrl.value);
    heroPreviewUrl.value = '';
  };

  const previewHeroImage = computed(() => {
    if (heroPreviewUrl.value) return heroPreviewUrl.value;
    if (removeHeroImage.value || !currentHeroImage.value) return '';
    return getStorageUrl(currentHeroImage.value);
  });

  const isDirty = computed(() => {
    if (heroImageFile.value || removeHeroImage.value) return true;
    if (!initialSnapshot.value) return false;
    return initialSnapshot.value !== JSON.stringify({
      content: content.value,
      heroImage: currentHeroImage.value,
      heroOpacity: heroOpacity.value,
      heroHeight: heroHeight.value,
    });
  });

  const categories = computed(() => {
    const set = new Set();
    catalogServices.value.forEach(s => {
      const name = s.category?.name || s.category;
      if (name) set.add(name);
    });
    return Array.from(set);
  });

  let latestFetchToken = 0;

  const fetchContent = async () => {
    const token = ++latestFetchToken;
    loading.value = true;
    try {
      const response = await api.get('/v1/admin/settings');
      if (token !== latestFetchToken) return;
      const data = response.data?.data;
      if (data) {
        if (data.services_title) content.value.services_title = data.services_title;
        if (data.services_subtitle) content.value.services_subtitle = data.services_subtitle;
        currentHeroImage.value = data.page_hero_services_image || '';
        heroOpacity.value = Number(data.page_hero_services_overlay_opacity ?? 76);
        heroHeight.value = resolveHeroHeightFromSettings(data, 'services');
        initialSnapshot.value = JSON.stringify({
          content: content.value,
          heroImage: currentHeroImage.value,
          heroOpacity: heroOpacity.value,
          heroHeight: heroHeight.value,
        });
        lastSaved.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
      }
    } catch (error) {
      if (token !== latestFetchToken) return;
      console.error('Failed to load services CMS settings:', error);
    } finally {
      if (token === latestFetchToken) {
        loading.value = false;
      }
    }
  };

  const handleHeroImageUpload = (file) => {
    if (!file) return;
    heroImageFile.value = file;
    removeHeroImage.value = false;
    clearHeroPreviewUrl();
    heroPreviewUrl.value = URL.createObjectURL(file);
  };

  const clearHeroImage = () => {
    heroImageFile.value = null;
    if (heroImageInput.value) heroImageInput.value.value = '';
    removeHeroImage.value = true;
    clearHeroPreviewUrl();
  };

  const fetchCatalog = async () => {
    catalogLoading.value = true;
    try {
      const response = await api.get('/v1/services');
      const data = response.data?.data || response.data;
      if (Array.isArray(data)) {
        catalogServices.value = data;
      }
    } catch (error) {
      // Non-critical fallback for catalog preview
      console.warn('Could not load services catalog preview:', error);
    } finally {
      catalogLoading.value = false;
    }
  };

  const saveContent = async () => {
    if (saving.value) return;
    if (!content.value.services_title) {
      toast.error('Please enter a services page title.');
      return;
    }

    const normalizedHeight = clampHeroHeight(heroHeight.value, DEFAULT_PAGE_HERO_HEIGHT);
    heroHeight.value = normalizedHeight;

    saving.value = true;
    try {
      const formData = new FormData();
      formData.append('settings[services_title]', content.value.services_title);
      formData.append('settings[services_subtitle]', content.value.services_subtitle);
      formData.append('settings[page_hero_services_overlay_opacity]', String(heroOpacity.value));
      formData.append('settings[page_hero_services_height]', String(normalizedHeight));
      formData.append('page_hero_page', 'services');
      if (heroImageFile.value) {
        formData.append('page_hero_image', heroImageFile.value);
      } else if (removeHeroImage.value) {
        formData.append('settings[page_hero_services_image]', '');
      }

      const response = await api.post('/v1/admin/settings', formData);
      toast.success('Services page content saved successfully!');

      if (getActivePinia()) {
        usePublicContentStore().clearSettingsCache();
      }
      
      const data = response.data?.data;
      if (data) {
        currentHeroImage.value = data.page_hero_services_image || '';
        if (data.page_hero_services_height !== undefined && data.page_hero_services_height !== null) {
          heroHeight.value = resolveHeroHeightFromSettings(data, 'services');
        }
      }
      heroImageFile.value = null;
      removeHeroImage.value = false;
      if (heroImageInput.value) heroImageInput.value.value = '';
      clearHeroPreviewUrl();
      initialSnapshot.value = JSON.stringify({
        content: content.value,
        heroImage: currentHeroImage.value,
        heroOpacity: heroOpacity.value,
        heroHeight: heroHeight.value,
      });
      lastSaved.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } catch (error) {
      console.error('Error saving services content:', error);
      toast.error(error?.response?.data?.message || 'Failed to save changes.');
    } finally {
      saving.value = false;
    }
  };

  onBeforeUnmount(clearHeroPreviewUrl);

  return {
    content,
    saving,
    loading,
    lastSaved,
    isDirty,
    activeTab,
    catalogServices,
    catalogLoading,
    currentHeroImage,
    heroImageInput,
    heroOpacity,
    heroHeight,
    previewHeroImage,
    categories,
    fetchContent,
    fetchCatalog,
    handleHeroImageUpload,
    clearHeroImage,
    saveContent
  };
}
