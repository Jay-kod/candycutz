import { ref, computed, onBeforeUnmount, getCurrentInstance } from 'vue';
import { getActivePinia } from 'pinia';
import { useToast } from '@/core/composables/useToast';
import api from '@/shared/api/client';
import { getStorageUrl as resolveStorageUrl } from '@/core/utils/url';
import { usePublicContentStore } from '@/core/stores/publicContent.store';
import {
  clampHeroHeight,
  DEFAULT_PAGE_HERO_HEIGHT,
  resolveHeroHeightFromSettings
} from '@/core/utils/heroHeight';

export function useAboutCms() {
  const toast = useToast();
  const saving = ref(false);
  const loading = ref(false);
  const lastSaved = ref(null);
  const initialSnapshot = ref(null);
  const activeTab = ref('all');

  const content = ref({
    about_shop_title: 'About Us',
    about_shop_subtitle: 'A Sharper Standard',
    about_shop_text_1: "Welcome to CandyCutz, where precision meets style. We've been providing premium grooming services to those who appreciate a quality cut. Our shop combines traditional barbering techniques with modern trends in a relaxing, luxurious environment.",
    about_shop_text_2: "Whether you're here for a quick shape-up or a complete restyle, our expert barbers are dedicated to making you look and feel your best. Experience the art of grooming at its finest.",
    about_team_title: 'Meet the team',
    about_team_subtitle: 'Our barbers are masters of their craft, bringing years of experience and a passion for perfection to every cut.'
  });

  const currentShopImage = ref(null);
  const shopImageFile = ref(null);
  const shopImageLoadError = ref(false);
  const currentHeroImage = ref('');
  const heroImageFile = ref(null);
  const heroImageInput = ref(null);
  const heroOpacity = ref(76);
  const heroHeight = ref(DEFAULT_PAGE_HERO_HEIGHT);
  const removeHeroImage = ref(false);
  const heroPreviewUrl = ref('');
  const shopPreviewUrl = ref(null);

  const clearHeroPreviewUrl = () => {
    if (heroPreviewUrl.value) URL.revokeObjectURL(heroPreviewUrl.value);
    heroPreviewUrl.value = '';
  };

  const clearShopPreviewUrl = () => {
    if (shopPreviewUrl.value) URL.revokeObjectURL(shopPreviewUrl.value);
    shopPreviewUrl.value = null;
  };

  const previewShopUrl = computed(() => shopPreviewUrl.value);

  const isDirty = computed(() => {
    if (shopImageFile.value || heroImageFile.value || removeHeroImage.value) return true;
    if (!initialSnapshot.value) return false;
    return initialSnapshot.value !== JSON.stringify({
      content: content.value,
      heroImage: currentHeroImage.value,
      heroOpacity: heroOpacity.value,
      heroHeight: heroHeight.value,
    });
  });
  const previewHeroImage = computed(() => {
    if (heroPreviewUrl.value) return heroPreviewUrl.value;
    if (removeHeroImage.value || !currentHeroImage.value) return '';
    return getStorageUrl(currentHeroImage.value);
  });

  const getStorageUrl = (path) => {
    return resolveStorageUrl(path);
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
        Object.keys(content.value).forEach(key => {
          if (data[key] !== undefined && data[key] !== null) {
            content.value[key] = data[key];
          }
        });
        currentShopImage.value = data.about_shop_image || null;
        currentHeroImage.value = data.page_hero_about_image || '';
        heroOpacity.value = Number(data.page_hero_about_overlay_opacity ?? 76);
        heroHeight.value = resolveHeroHeightFromSettings(data, 'about');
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
      console.error('Failed to load about content:', error);
    } finally {
      if (token === latestFetchToken) {
        loading.value = false;
      }
    }
  };

  const handleShopImageUpload = (file) => {
    if (file) {
      if (file.size > 2 * 1024 * 1024) {
        toast.error('Image must be less than 2MB');
        return false;
      }
      clearShopPreviewUrl();
      shopImageFile.value = file;
      shopPreviewUrl.value = URL.createObjectURL(file);
      return true;
    }
    return false;
  };

  const handleHeroImageUpload = (file) => {
    if (file) {
      heroImageFile.value = file;
      removeHeroImage.value = false;
      clearHeroPreviewUrl();
      heroPreviewUrl.value = URL.createObjectURL(file);
      return true;
    }
    return false;
  };

  const clearHeroImage = () => {
    heroImageFile.value = null;
    if (heroImageInput.value) heroImageInput.value.value = '';
    removeHeroImage.value = true;
    clearHeroPreviewUrl();
  };

  const saveContent = async (fileInputRef) => {
    if (saving.value) return;
    if (!content.value.about_shop_title || !content.value.about_shop_subtitle) {
      toast.error('Please enter the shop section title and subtitle.');
      return;
    }

    const normalizedHeight = clampHeroHeight(heroHeight.value, DEFAULT_PAGE_HERO_HEIGHT);
    heroHeight.value = normalizedHeight;

    saving.value = true;
    try {
      const formData = new FormData();
      Object.keys(content.value).forEach(key => {
        formData.append(`settings[${key}]`, content.value[key]);
      });
      
      if (shopImageFile.value) {
        formData.append('about_shop_image', shopImageFile.value);
      }
      formData.append('settings[page_hero_about_overlay_opacity]', String(heroOpacity.value));
      formData.append('settings[page_hero_about_height]', String(normalizedHeight));
      formData.append('page_hero_page', 'about');
      if (heroImageFile.value) {
        formData.append('page_hero_image', heroImageFile.value);
      } else if (removeHeroImage.value) {
        formData.append('settings[page_hero_about_image]', '');
      }
      
      const response = await api.post('/v1/admin/settings', formData);
      toast.success('About page content saved successfully!');

      if (getActivePinia()) {
        usePublicContentStore().clearSettingsCache();
      }
      
      const updatedData = response.data?.data;
      if (updatedData) {
        currentShopImage.value = updatedData.about_shop_image || currentShopImage.value;
        shopImageFile.value = null;
        clearShopPreviewUrl();
        currentHeroImage.value = updatedData.page_hero_about_image || '';
        heroImageFile.value = null;
        removeHeroImage.value = false;
        if (heroImageInput.value) heroImageInput.value.value = '';
        clearHeroPreviewUrl();
        if (updatedData.page_hero_about_height !== undefined && updatedData.page_hero_about_height !== null) {
          heroHeight.value = resolveHeroHeightFromSettings(updatedData, 'about');
        }
        if (fileInputRef && fileInputRef.value) {
          fileInputRef.value.value = '';
        }
        initialSnapshot.value = JSON.stringify({
          content: content.value,
          heroImage: currentHeroImage.value,
          heroOpacity: heroOpacity.value,
          heroHeight: heroHeight.value,
        });
        lastSaved.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
      }
    } catch (error) {
      console.error('Error saving about content:', error);
      toast.error(error?.response?.data?.message || 'Failed to save changes.');
    } finally {
      saving.value = false;
    }
  };

  if (getCurrentInstance()) {
    onBeforeUnmount(() => {
      clearHeroPreviewUrl();
      clearShopPreviewUrl();
    });
  }

  return {
    content,
    saving,
    loading,
    lastSaved,
    isDirty,
    activeTab,
    currentShopImage,
    currentHeroImage,
    heroImageInput,
    heroOpacity,
    heroHeight,
    previewHeroImage,
    shopImageFile,
    shopImageLoadError,
    previewShopUrl,
    getStorageUrl,
    fetchContent,
    handleShopImageUpload,
    handleHeroImageUpload,
    clearHeroImage,
    saveContent
  };
}
