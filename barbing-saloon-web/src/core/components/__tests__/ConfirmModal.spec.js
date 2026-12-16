import { describe, it, expect, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import ConfirmModal from '../ConfirmModal.vue';
import { useConfirm } from '../../composables/useConfirm';

describe('ConfirmModal.vue', () => {
  beforeEach(() => {
    useConfirm().closeImmediately();
  });

  afterEach(() => {
    useConfirm().closeImmediately();
  });

  it('centers the confirmation card on mobile viewports instead of anchoring bottom-left', async () => {
    const wrapper = mount(ConfirmModal, {
      attachTo: document.body,
    });

    const { confirm } = useConfirm();
    const pending = confirm({
      title: 'Sign Out',
      message: 'Are you sure you want to sign out of your account?',
      confirmText: 'Sign Out',
    });

    await wrapper.vm.$nextTick();

    const dialog = document.body.querySelector('[role="dialog"]');
    const card = document.body.querySelector('[data-testid="confirm-modal-card"]');
    expect(dialog).not.toBeNull();
    expect(card).not.toBeNull();

    expect(dialog.className).toContain('flex');
    expect(dialog.className).toContain('items-center');
    expect(dialog.className).toContain('justify-center');
    expect(card.className).toContain('mx-auto');
    expect(card.className).not.toContain('max-sm:fixed');
    expect(card.className).not.toContain('max-sm:bottom-0');
    expect(card.className).not.toContain('max-sm:inset-x-0');

    const cancelBtn = Array.from(card.querySelectorAll('button')).find((b) => b.textContent.includes('Cancel'));
    cancelBtn.click();
    expect(await pending).toBe(false);

    wrapper.unmount();
  });
});
