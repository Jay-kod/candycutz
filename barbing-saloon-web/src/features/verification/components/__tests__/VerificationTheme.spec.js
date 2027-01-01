import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import VerificationHeader from '../VerificationHeader.vue';
import VerificationStats from '../VerificationStats.vue';
import VerificationFilters from '../VerificationFilters.vue';
import VerificationList from '../VerificationList.vue';
import VerificationSkeleton from '../VerificationSkeleton.vue';

function assertThemeAwareClasses(html) {
  expect(html).toContain('bg-[var(--color-bg-secondary)]');
  expect(html).toContain('border-[var(--color-border)]');
  expect(html).not.toMatch(/(?<![:\w-])bg-\[#(?:12161C|0B0F13)\]/i);
}

describe('Verification components light and dark theme adaptation', () => {
  it('uses theme-aware surfaces without hardcoded dark-only hex cards', () => {
    const header = mount(VerificationHeader, {
      props: { quickCode: '', lastRefreshed: '07:37 PM' }
    });
    const stats = mount(VerificationStats, {
      props: { stats: { total: 31, verified_today: 2, pending: 4, expired: 12 } }
    });
    const filters = mount(VerificationFilters, {
      props: {
        currentFilter: 'all',
        tabs: [
          { label: 'All Codes', value: 'all' },
          { label: 'Pending Check-in', value: 'confirmed' },
          { label: 'Verified', value: 'completed' },
          { label: 'Expired / Void', value: 'expired' }
        ],
        search: '',
        pendingCount: 4
      }
    });
    const skeleton = mount(VerificationSkeleton);

    for (const wrapper of [header, stats, filters, skeleton]) {
      assertThemeAwareClasses(wrapper.html());
    }
  });

  it('renders status rows with light+dark badge styles and emits verify for active confirmed bookings', async () => {
    const futureDate = new Date(Date.now() + 86400000 * 7).toISOString().slice(0, 10);
    const pastDate = '2025-01-01';

    const list = mount(VerificationList, {
      props: {
        loading: false,
        verifications: [
          {
            id: 1,
            customer_name: 'Active Client',
            barber_name: 'O.B.O Barber',
            service_name: 'Skin Fade',
            appointment_date: futureDate,
            appointment_time: '12:00:00',
            verification_code: 'CC-ACTIVE1',
            status: 'confirmed'
          },
          {
            id: 2,
            customer_name: 'Verified Client',
            barber_name: 'O.B.O Barber',
            service_name: 'Low Cut',
            appointment_date: futureDate,
            appointment_time: '14:00:00',
            verification_code: 'CC-DONE02',
            status: 'completed'
          },
          {
            id: 3,
            customer_name: 'Cancelled Client',
            barber_name: 'O.B.O Barber',
            service_name: 'Beard Trim',
            appointment_date: futureDate,
            appointment_time: '15:00:00',
            verification_code: 'CC-CANC03',
            status: 'cancelled'
          },
          {
            id: 4,
            customer_name: 'Expired Client',
            barber_name: 'O.B.O Barber',
            service_name: 'Taper Fade',
            appointment_date: pastDate,
            appointment_time: '16:00:00',
            verification_code: 'CC-EXPR04',
            status: 'confirmed'
          },
          {
            id: 5,
            customer_name: 'Ogagua Rukayat',
            barber_name: 'O.B.O Barber',
            service_name: 'Skin Fade (Bald Fade)',
            appointment_date: pastDate,
            appointment_time: '12:00:00',
            verification_code: 'CC-1AHCU9',
            status: 'no_show'
          }
        ]
      }
    });

    assertThemeAwareClasses(list.html());
    expect(list.text()).toContain('Verify');
    expect(list.text()).toContain('Verified');
    expect(list.text()).toContain('Cancelled');
    expect(list.text()).toContain('no_show');

    const verifyButton = list.find('button');
    await verifyButton.trigger('click');
    expect(list.emitted('verify')).toHaveLength(1);
    expect(list.emitted('verify')[0][0].id).toBe(1);
  });
});
