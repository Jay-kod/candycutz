import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import DashboardRecentBookingsTable from '../DashboardRecentBookingsTable.vue';

describe('DashboardRecentBookingsTable', () => {
  const mountTable = (appointments) => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [],
    });

    return mount(DashboardRecentBookingsTable, {
      global: {
        plugins: [router],
        stubs: {
          ActionDropdown: true,
          ArrowRightIcon: true,
          RouterLink: {
            template: '<a><slot /></a>',
          },
        },
      },
      props: { appointments },
    });
  };

  it('renders appointment rows using the DataTable row slot prop', () => {
    const wrapper = mountTable([
      {
        id: 1,
        client_name: 'Ada Obi',
        customer: { name: 'Ada Obi' },
        service: { name: 'Signature Cut' },
        barber: { name: 'Tunde' },
        appointment_time: '10:00',
        appointment_date: '2026-11-27',
        total_price: 7000,
        status: 'confirmed',
      },
    ]);

    expect(wrapper.text()).toContain('Ada Obi');
    expect(wrapper.text()).toContain('Signature Cut');
  });

  it('displays customer photos and falls back to initials when an image fails', async () => {
    const wrapper = mountTable([
      {
        id: 2,
        client_name: 'Ada Obi',
        customer: {
          name: 'Ada Obi',
          avatar_url: '/storage/avatars/ada.webp',
        },
      },
    ]);

    const image = wrapper.find('img[alt="Ada Obi profile"]');
    expect(image.exists()).toBe(true);
    expect(image.attributes('src')).toContain('/storage/avatars/ada.webp');

    await image.trigger('error');

    expect(wrapper.find('img').exists()).toBe(false);
    expect(wrapper.text()).toContain('AO');
  });
});
