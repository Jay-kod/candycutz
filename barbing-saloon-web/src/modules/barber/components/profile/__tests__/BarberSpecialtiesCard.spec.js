import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import BarberSpecialtiesCard from '../BarberSpecialtiesCard.vue';

describe('BarberSpecialtiesCard.vue', () => {
  const allStyles = [
    'Classic Fade',
    'High Fade',
    'Full Beard Trim',
    'Beard Detail',
    'Kids Haircut',
    'Wedding Special',
    'Razor Lineup',
  ];

  it('groups styles into categorized uniform 2-column grids and preserves unknown styles', () => {
    const wrapper = mount(BarberSpecialtiesCard, {
      props: {
        allStyles,
        specialties: ['Classic Fade', 'Full Beard Trim'],
      },
    });

    expect(wrapper.find('[data-test="specialties-count-pill"]').text()).toBe('2 selected');
    expect(wrapper.find('[data-test="specialty-group-cuts"]').text()).toContain('Fades & Cuts');
    expect(wrapper.find('[data-test="specialty-group-beard"]').text()).toContain('Beard & Care');
    expect(wrapper.find('[data-test="specialty-group-family"]').text()).toContain('Family & Care');
    expect(wrapper.find('[data-test="specialty-group-vip"]').text()).toContain('VIP & Events');
    expect(wrapper.find('[data-test="specialty-group-other"]').text()).toContain('Razor Lineup');

    const grids = wrapper.findAll('.grid-cols-2');
    expect(grids.length).toBeGreaterThanOrEqual(4);
  });

  it('filters visible groups when clicking category tabs and prevents tab shrinking', async () => {
    const wrapper = mount(BarberSpecialtiesCard, {
      props: {
        allStyles,
        specialties: ['Classic Fade'],
      },
    });

    const tabs = wrapper.findAll('[data-test="specialty-category-tabs"] button');
    for (const tab of tabs) {
      expect(tab.classes()).toContain('shrink-0');
      expect(tab.classes()).toContain('whitespace-nowrap');
    }

    await wrapper.find('[data-test="specialty-category-beard"]').trigger('click');
    expect(wrapper.find('[data-test="specialty-group-beard"]').exists()).toBe(true);
    expect(wrapper.find('[data-test="specialty-group-cuts"]').exists()).toBe(false);

    await wrapper.find('[data-test="specialty-category-all"]').trigger('click');
    expect(wrapper.find('[data-test="specialty-group-cuts"]').exists()).toBe(true);
  });

  it('emits toggle on tile click and displays/adds/removes custom styles cleanly', async () => {
    const wrapper = mount(BarberSpecialtiesCard, {
      props: {
        allStyles,
        specialties: ['Classic Fade', 'Freestyle Design'],
      },
    });

    const classicTile = wrapper
      .findAll('[data-test="specialty-option"]')
      .find((btn) => btn.text().includes('Classic Fade'));
    expect(classicTile.attributes('aria-pressed')).toBe('true');

    await classicTile.trigger('click');
    expect(wrapper.emitted('toggle')?.[0]).toEqual(['Classic Fade']);

    const customChip = wrapper.find('[data-test="custom-style-chip"]');
    expect(wrapper.find('[data-test="custom-styles-list"]').exists()).toBe(true);
    expect(customChip.text()).toContain('Freestyle Design');

    await customChip.trigger('click');
    expect(wrapper.emitted('toggle')?.[1]).toEqual(['Freestyle Design']);

    const input = wrapper.find('[data-test="custom-specialty-input"]');
    await input.setValue('Afro Taper');
    await wrapper.find('[data-test="add-specialty-btn"]').trigger('click');

    expect(wrapper.emitted('add')?.[0]).toEqual(['Afro Taper']);
    expect(input.element.value).toBe('');
  });
});
