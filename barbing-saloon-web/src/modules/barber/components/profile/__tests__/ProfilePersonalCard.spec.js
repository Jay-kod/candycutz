import { mount } from '@vue/test-utils';
import ProfilePersonalCard from '../ProfilePersonalCard.vue';

describe('ProfilePersonalCard.vue', () => {
  it('renders input fields with provided form values', () => {
    const form = {
      name: 'Obo Master Barber',
      email: 'obo@candycutz.com',
      phone: '+234 812 345 6789',
      instagram_url: 'obo_cuts',
      bio: 'Expert cuts and fades.',
      profile_image: null,
      cover_image: null,
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    const nameInput = wrapper.find('[data-test="input-name"]');
    expect(nameInput.exists()).toBe(true);
    expect(nameInput.element.value).toBe('Obo Master Barber');

    const emailInput = wrapper.find('[data-test="input-email"]');
    expect(emailInput.exists()).toBe(true);
    expect(emailInput.element.value).toBe('obo@candycutz.com');
  });

  it('renders verified email badge when isVerified is true', () => {
    const form = {
      name: 'Obo Master Barber',
      email: 'obo@candycutz.com',
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form, isVerified: true },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    expect(wrapper.text()).toContain('Verified');
  });

  it('renders joined date, nests bottom-right avatar on cover card, and keeps two camera buttons', async () => {
    const form = {
      name: 'Obo Master Barber',
      email: 'obo@candycutz.com',
      profile_image: 'https://example.com/avatar.jpg',
      cover_image: 'https://example.com/cover.jpg',
      created_at: '2026-11-27T10:00:00Z',
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    const coverCard = wrapper.find('[data-test="cover-preview-card"]');
    const coverImg = wrapper.find('[data-test="cover-image-preview"]');
    expect(coverImg.exists()).toBe(true);
    expect(coverImg.attributes('src')).toBe('https://example.com/cover.jpg');

    expect(coverCard.find('[data-test="avatar-preview-trigger"]').exists()).toBe(true);
    expect(coverCard.find('[data-test="barber-joined-date"]').text()).toContain('Joined Nov 27, 2026');

    expect(wrapper.find('[data-test="btn-change-cover"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="btn-avatar-camera"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="btn-view-cover-preview"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="btn-change-avatar"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="btn-view-avatar-preview"]').exists()).toBe(false);

    // Tapping cover surface opens cover preview modal
    await coverCard.trigger('click');
    const modal = wrapper.find('[data-test="dashboard-image-preview-modal"]');
    expect(modal.exists()).toBe(true);
    expect(modal.text()).toContain('Cover Photo');
    expect(wrapper.find('[data-test="btn-modal-change-media"]').text()).toContain('Change Cover');

    // Close preview modal
    await wrapper.find('[data-test="btn-close-preview"]').trigger('click');
    expect(wrapper.find('[data-test="dashboard-image-preview-modal"]').exists()).toBe(false);

    // Tapping avatar opens portrait preview modal
    await wrapper.find('[data-test="avatar-preview-trigger"]').trigger('click');
    expect(wrapper.find('[data-test="dashboard-image-preview-modal"]').text()).toContain('Profile Photo');
    expect(wrapper.find('[data-test="btn-modal-change-media"]').text()).toContain('Change Photo');
  });

  it('emits cover-selected event on file input change', async () => {
    const form = {
      name: 'Obo Master Barber',
      cover_image: null,
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    const fileInput = wrapper.find('[data-test="input-cover-file"]');
    const file = new File(['cover-content'], 'cover.png', { type: 'image/png' });

    Object.defineProperty(fileInput.element, 'files', {
      value: [file],
    });

    await fileInput.trigger('change');
    expect(wrapper.emitted('cover-selected')).toBeTruthy();
    expect(wrapper.emitted('cover-selected')[0][0]).toBe(file);
  });

  it('emits avatar-selected event on avatar file input change', async () => {
    const form = {
      name: 'Obo Master Barber',
      profile_image: null,
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    const fileInput = wrapper.find('[data-test="input-avatar-file"]');
    const file = new File(['avatar-content'], 'avatar.png', { type: 'image/png' });

    Object.defineProperty(fileInput.element, 'files', {
      value: [file],
    });

    await fileInput.trigger('change');
    expect(wrapper.emitted('avatar-selected')).toBeTruthy();
    expect(wrapper.emitted('avatar-selected')[0][0]).toBe(file);
  });

  it('falls back cleanly without mutating props when avatar or cover image fails to load', async () => {
    const form = {
      name: 'Obo Master Barber',
      email: 'obo@candycutz.com',
      profile_image: 'https://example.com/broken-avatar.jpg',
      cover_image: 'https://example.com/broken-cover.jpg',
    };

    const wrapper = mount(ProfilePersonalCard, {
      props: { form },
      global: {
        stubs: {
          'router-link': true,
        },
      },
    });

    const avatarImg = wrapper.find('[data-test="avatar-image-preview"]');
    const coverImg = wrapper.find('[data-test="cover-image-preview"]');
    expect(avatarImg.exists()).toBe(true);
    expect(coverImg.exists()).toBe(true);

    await avatarImg.trigger('error');
    await coverImg.trigger('error');

    expect(wrapper.find('[data-test="avatar-image-preview"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="cover-image-preview"]').exists()).toBe(false);
    expect(form.profile_image).toBe('https://example.com/broken-avatar.jpg');
    expect(form.cover_image).toBe('https://example.com/broken-cover.jpg');
  });
});

