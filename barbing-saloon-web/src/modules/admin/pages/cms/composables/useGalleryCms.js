import { ref, computed, onBeforeUnmount, getCurrentInstance } from 'vue';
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

export function useGalleryCms() {
  const toast = useToast();
  const saving = ref(false);
  const loading = ref(false);
  const lastSaved = ref(null);
  const initialSnapshot = ref(null);
  const activeTab = ref('all');

  const content = ref({
    gallery_title: 'Our Gallery',
    gallery_subtitle: 'Browse our portfolio of premium cuts, styles, and grooming transformations.'
  });

  const heroImage = ref('');
  const heroOpacity = ref(76);
  const heroHeight = ref(DEFAULT_PAGE_HERO_HEIGHT);
  const selectedFile = ref(null);
  const removeImage = ref(false);
  const localPreviewUrl = ref('');

  const galleryItems = ref([]);
  const galleryLoading = ref(false);

  const previewImage = computed(() => {
    if (localPreviewUrl.value) return localPreviewUrl.value;
    if (removeImage.value || !heroImage.value) return '';
    return getStorageUrl(heroImage.value);
  });

  const isDirty = computed(() => {
    if (selectedFile.value || removeImage.value) return true;
    if (!initialSnapshot.value) return false;
    const current = JSON.stringify({
      content: content.value,
      heroOpacity: heroOpacity.value,
      heroHeight: heroHeight.value
    });
    return initialSnapshot.value !== current;
  });

  const categories = computed(() => {
    const set = new Set();
    galleryItems.value.forEach(item => {
      if (item.category) set.add(item.category);
    });
    return Array.from(set);
  });

  const clearPreviewUrl = () => {
    if (localPreviewUrl.value) {
      URL.revokeObjectURL(localPreviewUrl.value);
    }
    localPreviewUrl.value = '';
  };

  const selectImage = (file) => {
    if (!file) return false;
    if (file.size > 5 * 1024 * 1024) {
      toast.error('Image must be less than 5MB');
      return false;
    }
    selectedFile.value = file;
    removeImage.value = false;
    clearPreviewUrl();
    localPreviewUrl.value = URL.createObjectURL(file);
    return true;
  };

  const clearImage = (imageInputRef) => {
    selectedFile.value = null;
    if (imageInputRef && imageInputRef.value) {
      imageInputRef.value.value = '';
    }
    removeImage.value = true;
    clearPreviewUrl();
  };

  let latestFetchToken = 0;

  const fetchContent = async () => {
    const token = ++latestFetchToken;
    loading.value = true;
    try {
      const response = await api.get('/v1/admin/settings');
      if (token !== latestFetchToken) return;
      const data = response.data?.data;
      if (data) {
        if (data.gallery_title) content.value.gallery_title = data.gallery_title;
        if (data.gallery_subtitle) content.value.gallery_subtitle = data.gallery_subtitle;
        heroImage.value = data.page_hero_gallery_image || '';
        heroOpacity.value = Number(data.page_hero_gallery_overlay_opacity ?? 76);
        heroHeight.value = resolveHeroHeightFromSettings(data, 'gallery');
        
        initialSnapshot.value = JSON.stringify({
          content: content.value,
          heroOpacity: heroOpacity.value,
          heroHeight: heroHeight.value
        });
        lastSaved.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
      }
    } catch (error) {
      if (token !== latestFetchToken) return;
      console.error('Failed to load gallery CMS settings:', error);
    } finally {
      if (token === latestFetchToken) {
        loading.value = false;
      }
    }
  };

  const fetchGallery = async () => {
    galleryLoading.value = true;
    try {
      const response = await api.get('/v1/gallery');
      const data = response.data?.data || response.data;
      if (Array.isArray(data)) {
        galleryItems.value = data;
      }
    } catch (error) {
      console.warn('Could not load gallery portfolio preview:', error);
    } finally {
      galleryLoading.value = false;
    }
  };

  const saveContent = async (imageInputRef) => {
    if (saving.value) return;
    if (!content.value.gallery_title) {
      toast.error('Please enter a gallery page title.');
      return;
    }

    const normalizedHeight = clampHeroHeight(heroHeight.value, DEFAULT_PAGE_HERO_HEIGHT);
    heroHeight.value = normalizedHeight;

    saving.value = true;
    try {
      const formData = new FormData();
      formData.append('settings[gallery_title]', content.value.gallery_title);
      formData.append('settings[gallery_subtitle]', content.value.gallery_subtitle);
      formData.append('settings[page_hero_gallery_overlay_opacity]', String(heroOpacity.value));
      formData.append('settings[page_hero_gallery_height]', String(normalizedHeight));
      formData.append('page_hero_page', 'gallery');

      if (selectedFile.value) {
        formData.append('page_hero_image', selectedFile.value);
      } else if (removeImage.value) {
        formData.append('settings[page_hero_gallery_image]', '');
      }

      const response = await api.post('/v1/admin/settings', formData);
      toast.success('Gallery page content saved successfully!');

      if (getActivePinia()) {
        usePublicContentStore().clearSettingsCache();
      }

      const data = response.data?.data;
      if (data) {
        heroImage.value = data.page_hero_gallery_image || '';
        if (data.page_hero_gallery_height !== undefined && data.page_hero_gallery_height !== null) {
          heroHeight.value = resolveHeroHeightFromSettings(data, 'gallery');
        }
      }
      selectedFile.value = null;
      if (imageInputRef && imageInputRef.value) {
        imageInputRef.value.value = '';
      }
      removeImage.value = false;
      clearPreviewUrl();

      initialSnapshot.value = JSON.stringify({
        content: content.value,
        heroOpacity: heroOpacity.value,
        heroHeight: heroHeight.value
      });
      lastSaved.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } catch (error) {
      console.error('Failed to save gallery content:', error);
      toast.error(error?.response?.data?.message || 'Failed to save Gallery page settings.');
    } finally {
      saving.value = false;
    }
  };

  if (getCurrentInstance()) {
    onBeforeUnmount(clearPreviewUrl);
  }

  return {
    content,
    saving,
    loading,
    lastSaved,
    isDirty,
    activeTab,
    heroImage,
    heroOpacity,
    heroHeight,
    selectedFile,
    removeImage,
    previewImage,
    galleryItems,
    galleryLoading,
    categories,
    selectImage,
    clearImage,
    clearPreviewUrl,
    fetchContent,
    fetchGallery,
    saveContent
  };
}

