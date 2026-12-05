import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import CategoryIcon from '../CategoryIcon.vue';
import CategoryIconPicker from '../CategoryIconPicker.vue';
import { BARBER_CATEGORY_ICONS, resolveCategoryIcon } from '../categoryIcons';

describe('CategoryIcon', () => {
  it('provides twenty distinct barbering icons', () => {
    expect(BARBER_CATEGORY_ICONS).toHaveLength(20);
    expect(new Set(BARBER_CATEGORY_ICONS.map(icon => icon.key)).size).toBe(20);
    expect(new Set(BARBER_CATEGORY_ICONS.map(icon => resolveCategoryIcon(icon.key))).size).toBe(20);
  });

  it('renders an SVG icon for known keys and falls back gracefully', () => {
    const scissors = mount(CategoryIcon, { props: { name: 'scissors' } });
    expect(scissors.find('svg').exists()).toBe(true);

    const legacySnake = mount(CategoryIcon, { props: { name: 'user_group' } });
    expect(legacySnake.find('svg').exists()).toBe(true);

    expect(resolveCategoryIcon('camera')).toBe(resolveCategoryIcon('scissors'));
    expect(resolveCategoryIcon('razor')).not.toBe(resolveCategoryIcon('scissors'));
    expect(mount(CategoryIcon, { props: { name: 'electric-razor' } }).find('svg').exists()).toBe(true);

    const unknown = mount(CategoryIcon, { props: { name: 'non-existent-icon' } });
    expect(unknown.find('svg').exists()).toBe(true);
  });
});

describe('CategoryIconPicker', () => {
  it('opens the real icon modal, filters by search and group, selects an icon, and closes on Escape', async () => {
    const wrapper = mount(CategoryIconPicker, {
      attachTo: document.body,
      props: {
        modelValue: 'scissors',
        colorTheme: 'admin',
      },
    });

    // Trigger renders selected label
    expect(wrapper.text()).toContain('Haircut');

    // Open modal
    await wrapper.find('button').trigger('click');
    const dialogEl = document.body.querySelector('[role="dialog"]');
    expect(dialogEl).not.toBeNull();

    // The picker offers grooming icons rather than unrelated general-purpose icons.
    expect(dialogEl.textContent).toContain('Straight Razor');
    expect(dialogEl.textContent).toContain('Electric Razor / Clippers');
    expect(dialogEl.textContent).not.toContain('Camera');
    expect(dialogEl.textContent).not.toContain('Royal Crown');
    expect(dialogEl.querySelectorAll('.grid.grid-cols-3 > button')).toHaveLength(20);

    // Search for a straight razor.
    const searchEl = dialogEl.querySelector('input[type="text"]');
    searchEl.value = 'razor';
    searchEl.dispatchEvent(new Event('input', { bubbles: true }));
    await wrapper.vm.$nextTick();

    expect(dialogEl.textContent).toContain('Straight Razor');

    // Click the straight razor tile
    const razorBtn = Array.from(dialogEl.querySelectorAll('button')).find((b) =>
      b.textContent.includes('Straight Razor')
    );
    expect(razorBtn).toBeTruthy();
    razorBtn.click();
    await wrapper.vm.$nextTick();

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['razor']);
    // Modal closes after selection
    expect(document.body.querySelector('[role="dialog"]')).toBeNull();

    // Clear button resets value
    const clearBtn = wrapper.find('button[aria-label="Remove selected icon"]');
    expect(clearBtn.exists()).toBe(true);
    await clearBtn.trigger('click');
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual(['']);

    // Re-open and test Escape closes dialog
    await wrapper.find('button').trigger('click');
    expect(document.body.querySelector('[role="dialog"]')).not.toBeNull();
    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[role="dialog"]')).toBeNull();

    wrapper.unmount();
  });
});
