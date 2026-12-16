import { effectScope } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import { useAdminIntegrations } from '../useAdminIntegrations';

const clientMock = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn()
}));

vi.mock('@/shared/api/client', () => ({
  default: clientMock
}));

vi.mock('@/core/composables/useToast', () => ({
  useToast: () => ({ success: vi.fn(), error: vi.fn() })
}));

describe('useAdminIntegrations email status', () => {
  it('supports Brevo API key or full SMTP fallback credentials alongside sender email', () => {
    const scope = effectScope();
    let integrations;
    scope.run(() => {
      integrations = useAdminIntegrations();
    });

    integrations.form.mail_host = 'smtp-relay.brevo.com';
    integrations.form.mail_from = 'concierge@candycutz.com';
    expect(integrations.mailConfigured.value).toBe(false);

    integrations.form.brevo_api_key = '••••••••5678';
    expect(integrations.mailConfigured.value).toBe(true);

    integrations.form.brevo_api_key = '';
    integrations.form.mail_username = 'login@smtp-brevo.com';
    integrations.form.mail_password = '••••••••1234';
    expect(integrations.mailConfigured.value).toBe(true);

    scope.stop();
  });
});
