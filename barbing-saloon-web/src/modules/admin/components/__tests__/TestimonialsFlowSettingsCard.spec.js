import { describe, expect, it, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import TestimonialsFlowSettingsCard from '../TestimonialsFlowSettingsCard.vue';

vi.mock('@/shared/api/old_adminApi', () => ({
  adminApi: {
    settings: vi.fn().mockResolvedValue({
      data: {
        data: {
          testimonials_flow_speed: 45,
          testimonials_flow_direction: 'left',
        },
      },
    }),
    updateSettings: vi.fn().mockResolvedValue({ data: { success: true } }),
  },
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({
    success: vi.fn(),
    error: vi.fn(),
  }),
}));

describe('TestimonialsFlowSettingsCard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows empty state and never renders hardcoded placeholder reviews when no reviews are live', () => {
    const wrapper = mount(TestimonialsFlowSettingsCard, {
      props: {
        testimonials: [
          {
            id: 1,
            client_name: 'Pending Client',
            review: 'Waiting for approval',
            rating: 5,
            is_approved: false,
            is_featured: false,
          },
          {
            id: 2,
            client_name: 'Hidden Client',
            review: 'Approved but not featured yet',
            rating: 5,
            is_approved: true,
            is_featured: false,
          },
        ],
      },
    });

    const text = wrapper.text();
    expect(text).toContain('No reviews are currently live on the website');
    expect(text).toContain('0 reviews live');
    expect(text).not.toContain('Elon Musk');
    expect(text).not.toContain('Tim Cook');
    expect(text).not.toContain('Guillermo Rauch');
    expect(text).not.toContain('Ibrahim Suleiman');
    expect(text).not.toContain('x.com');
  });

  it('renders only currently approved and featured reviews and updates immediately when deleted or unapproved', async () => {
    const liveReview = {
      id: 10,
      client_name: 'Chidi Okafor',
      service_name: 'Skin Fade',
      review: 'Sharpest fade in town!',
      rating: 5,
      is_approved: true,
      is_featured: true,
    };
    const pendingReview = {
      id: 11,
      client_name: 'Unapproved User',
      review: 'Should not show yet',
      rating: 4,
      is_approved: false,
      is_featured: false,
    };

    const wrapper = mount(TestimonialsFlowSettingsCard, {
      props: {
        testimonials: [liveReview, pendingReview],
      },
    });

    expect(wrapper.text()).toContain('1 review live');
    expect(wrapper.text()).toContain('Chidi Okafor');
    expect(wrapper.text()).toContain('Sharpest fade in town!');
    expect(wrapper.text()).toContain('Client • Skin Fade');
    expect(wrapper.text()).not.toContain('Unapproved User');
    expect(wrapper.text()).not.toContain('Elon Musk');

    // Simulate admin deleting the live review
    await wrapper.setProps({
      testimonials: [pendingReview],
    });

    expect(wrapper.text()).not.toContain('Chidi Okafor');
    expect(wrapper.text()).toContain('0 reviews live');
    expect(wrapper.text()).toContain('No reviews are currently live on the website');
  });
});
