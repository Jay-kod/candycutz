import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import LoginPage from '../LoginPage.vue';
import BarberLoginPage from '../BarberLoginPage.vue';
import AdminLoginPage from '../AdminLoginPage.vue';
import RegisterPage from '../RegisterPage.vue';

const { loginMock, registerMock, logoutMock } = vi.hoisted(() => ({
  loginMock: vi.fn(),
  registerMock: vi.fn(),
  logoutMock: vi.fn(),
}));

// Mock dependencies
vi.mock('@/shared/composables/useBrandIdentity', () => ({
  useBrandIdentity: () => ({
    brandName: ref('CandyCutz'),
    brandNameFirst: ref('Candy'),
    brandNameSecond: ref('Cutz'),
    brandNameSeparator: ref(''),
    brandGoldPart: ref('second'),
  }),
}));

vi.mock('vue-router', () => ({
  useRouter: () => ({
    push: vi.fn(),
  }),
  useRoute: () => ({
    query: {},
    path: '/customer/login',
  }),
  RouterLink: {
    template: '<a><slot /></a>',
  },
}));

vi.mock('../../composables/useAuth', () => ({
  useAuth: () => ({
    login: loginMock,
    register: registerMock,
    redirectAfterLogin: vi.fn(() => '/customer/dashboard'),
    user: ref(null),
    logout: logoutMock,
  }),
}));

vi.mock('../../composables/useSocialAuth', () => ({
  useSocialAuth: () => ({
    googleSignIn: vi.fn(),
    socialBusy: ref(false),
    socialError: ref(''),
  }),
}));

describe('Auth Password Inputs & Mobile Responsiveness', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });
  describe('LoginPage.vue Password Visibility Toggle', () => {
    it('defaults password input to type="password" and toggles on click', async () => {
      const wrapper = mount(LoginPage, {
        global: {
          stubs: {
            SocialAuthButtons: true,
            BrandWordmark: true,
            RouterLink: true,
          },
        },
      });

      const passwordInput = wrapper.find('input#password');
      expect(passwordInput.attributes('type')).toBe('password');

      const toggleBtn = wrapper.find('button[aria-label="Show password"]');
      expect(toggleBtn.exists()).toBe(true);
      expect(toggleBtn.classes()).toContain('touch-manipulation');

      // Click to toggle to text
      await toggleBtn.trigger('click');
      expect(wrapper.find('input#password').attributes('type')).toBe('text');
      expect(wrapper.find('button[aria-label="Hide password"]').exists()).toBe(true);

      // Click again to toggle back
      await wrapper.find('button[aria-label="Hide password"]').trigger('click');
      expect(wrapper.find('input#password').attributes('type')).toBe('password');
    });

    it('renders improved Google sign-in button with "Sign in with Google"', () => {
      const wrapper = mount(LoginPage, {
        global: {
          stubs: {
            BrandWordmark: true,
            RouterLink: true,
          },
        },
      });

      const googleBtn = wrapper.find('[data-testid="google-signin-btn"]');
      expect(googleBtn.exists()).toBe(true);
      expect(googleBtn.text()).toContain('Sign in with Google');
      expect(googleBtn.classes()).toContain('touch-manipulation');
      expect(wrapper.text()).not.toContain('Apple');
    });
  });

  describe('RegisterPage.vue Password Visibility & Strength Meter', () => {
    it('renders password and confirm password inputs with independent eye toggles', async () => {
      const wrapper = mount(RegisterPage, {
        global: {
          stubs: {
            SocialAuthButtons: true,
            BrandWordmark: true,
            RouterLink: true,
          },
        },
      });

      const pwdInput = wrapper.find('input#reg-password');
      const confirmPwdInput = wrapper.find('input#reg-password-confirm');

      expect(pwdInput.attributes('type')).toBe('password');
      expect(confirmPwdInput.attributes('type')).toBe('password');

      // Find toggle buttons
      const toggleButtons = wrapper.findAll('button[aria-label="Show password"]');
      expect(toggleButtons.length).toBe(2);

      // Toggle first password input
      await toggleButtons[0].trigger('click');
      expect(wrapper.find('input#reg-password').attributes('type')).toBe('text');
      expect(wrapper.find('input#reg-password-confirm').attributes('type')).toBe('password');

      // Toggle confirm password input
      await toggleButtons[1].trigger('click');
      expect(wrapper.find('input#reg-password').attributes('type')).toBe('text');
      expect(wrapper.find('input#reg-password-confirm').attributes('type')).toBe('text');
    });

    it('renders PasswordStrengthMeter and reflects typing in password field', async () => {
      const wrapper = mount(RegisterPage, {
        global: {
          stubs: {
            SocialAuthButtons: true,
            BrandWordmark: true,
            RouterLink: true,
          },
        },
      });

      const strengthMeter = wrapper.findComponent({ name: 'PasswordStrengthMeter' });
      expect(strengthMeter.exists()).toBe(true);

      const pwdInput = wrapper.find('input#reg-password');
      await pwdInput.setValue('SuperSecret123!');

      expect(strengthMeter.props('password')).toBe('SuperSecret123!');
      expect(strengthMeter.text()).toContain('Strong');
    });

    it('shows real-time password matching status when confirm password is typed', async () => {
      const wrapper = mount(RegisterPage, {
        global: {
          stubs: {
            SocialAuthButtons: true,
            BrandWordmark: true,
            RouterLink: true,
          },
        },
      });

      const pwdInput = wrapper.find('input#reg-password');
      const confirmPwdInput = wrapper.find('input#reg-password-confirm');

      await pwdInput.setValue('SecurePassword123!');
      await confirmPwdInput.setValue('DifferentPassword');

      expect(wrapper.text()).toContain('Passwords do not match');

      await confirmPwdInput.setValue('SecurePassword123!');
      expect(wrapper.text()).toContain('Passwords match');
    });

    it('renders improved Google sign-in button with "Sign up with Google"', () => {
      const wrapper = mount(RegisterPage, {
        global: {
          stubs: {
            BrandWordmark: true,
            RouterLink: true,
            PasswordStrengthMeter: true,
          },
        },
      });

      const googleBtn = wrapper.find('[data-testid="google-signin-btn"]');
      expect(googleBtn.exists()).toBe(true);
      expect(googleBtn.text()).toContain('Sign up with Google');
      expect(googleBtn.classes()).toContain('touch-manipulation');
      expect(wrapper.text()).not.toContain('Apple');
    });
  });

  describe('Specific Login & Register Field Error Messages', () => {
    it('shows wrong password on the password field and wrong username/email on the email field across portals', async () => {
      const stubs = { SocialAuthButtons: true, BrandWordmark: true, RouterLink: true };

      for (const PageComponent of [LoginPage, BarberLoginPage, AdminLoginPage]) {
        const wrapper = mount(PageComponent, { global: { stubs } });

        await wrapper.find('#email').setValue('kefas@customer.com');
        await wrapper.find('#password').setValue('badpass');

        loginMock.mockRejectedValueOnce({
          message: 'Wrong password. Please check your password and try again.',
          details: { field_errors: { password: ['Wrong password. Please check your password and try again.'] } },
        });
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toContain('Wrong password.');
        expect(wrapper.find('#password').classes()).toContain('border-red-500');
        expect(wrapper.find('#email').classes()).not.toContain('border-red-500');

        await wrapper.find('#email').setValue('wrong_handle');
        await wrapper.find('#password').setValue('customer123');
        loginMock.mockRejectedValueOnce({
          message: 'Wrong username. No account was found with that username.',
          details: { field_errors: { identity: ['Wrong username. No account was found with that username.'] } },
        });
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[role="alert"]').text()).toContain('Wrong username.');
        expect(wrapper.find('#email').classes()).toContain('border-red-500');
        expect(wrapper.find('#password').classes()).not.toContain('border-red-500');
      }
    });

    it('shows exact invalid email, phone, and API field errors instead of generic message on RegisterPage', async () => {
      const stubs = { SocialAuthButtons: true, BrandWordmark: true, RouterLink: true, PasswordStrengthMeter: true };
      const wrapper = mount(RegisterPage, { global: { stubs } });

      // Client-side invalid email & phone before API call
      await wrapper.find('#reg-name').setValue('Jane');
      await wrapper.find('#reg-phone').setValue('abc');
      await wrapper.find('#reg-email').setValue('jane@bad');
      await wrapper.find('#reg-password').setValue('Password123!');
      await wrapper.find('#reg-password-confirm').setValue('Password123!');
      await wrapper.find('#reg-terms').setValue(true);

      await wrapper.find('form').trigger('submit');
      await flushPromises();

      expect(registerMock).not.toHaveBeenCalled();
      expect(wrapper.text()).toContain('Invalid phone number');
      expect(wrapper.text()).toContain('Invalid email address');

      // Server-side 422 field error (replacing generic 'The given data was invalid.')
      await wrapper.find('#reg-phone').setValue('08012345678');
      await wrapper.find('#reg-email').setValue('taken@example.com');
      registerMock.mockRejectedValueOnce({
        message: 'The given data was invalid.',
        details: {
          field_errors: {
            email: ['This email address is already registered. Please sign in instead.'],
          },
        },
      });

      await wrapper.find('form').trigger('submit');
      await flushPromises();

      expect(wrapper.find('[role="alert"]').text()).toBe('This email address is already registered. Please sign in instead.');
      expect(wrapper.find('#reg-email').classes()).toContain('border-red-500');
      expect(wrapper.text()).not.toContain('The given data was invalid.');
    });
  });
});
