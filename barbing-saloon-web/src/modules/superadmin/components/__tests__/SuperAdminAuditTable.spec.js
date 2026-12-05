import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import SuperAdminAuditTable from '../SuperAdminAuditTable.vue';

describe('SuperAdminAuditTable', () => {
  it('renders audit rows using the DataTable row slot prop', () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [],
    });
    const wrapper = mount(SuperAdminAuditTable, {
      global: {
        plugins: [router],
        stubs: {
          ArrowRightIcon: true,
          RouterLink: {
            template: '<a><slot /></a>',
          },
        },
      },
      props: {
        logs: [
          {
            id: 1,
            user: { name: 'Admin Operator' },
            action: 'user.updated',
            module: 'users',
            ip_address: '127.0.0.1',
            created_at: '2026-11-27T12:00:00Z',
          },
        ],
      },
    });

    expect(wrapper.text()).toContain('Admin Operator');
    expect(wrapper.text()).toContain('user.updated');
  });
});
