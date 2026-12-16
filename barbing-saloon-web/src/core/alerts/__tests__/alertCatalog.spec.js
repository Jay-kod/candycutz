import { describe, it, expect } from 'vitest';
import {
  inferAlertCategory,
  inferConfirmCategory,
  resolveAlertPresentation,
} from '../alertCatalog';

describe('alertCatalog', () => {
  it('infers CandyCutz domain categories from plain messages', () => {
    expect(inferAlertCategory('Booking confirmed for 2:00 PM', 'success')).toBe('booking');
    expect(inferAlertCategory('Payment receipt verified', 'success')).toBe('payment');
    expect(inferAlertCategory('Home hero published to website', 'success')).toBe('publish');
    expect(inferAlertCategory('6-digit OTP sent to your email', 'success')).toBe('email');
    expect(inferAlertCategory('Session expired. Please log in again.', 'error')).toBe('auth');
    expect(inferAlertCategory('Profile updated successfully', 'success')).toBe('profile');
    expect(inferAlertCategory('Bulk service PDF import failed', 'error')).toBe('upload');
    expect(inferAlertCategory('Please ensure you are connected to the internet', 'error')).toBe('network');
    expect(inferAlertCategory('Shop pin coordinates updated', 'success')).toBe('location');
    expect(inferAlertCategory('Database snapshot backup created', 'success')).toBe('backup');
    expect(inferAlertCategory('Service permanently deleted', 'success')).toBe('destructive');
    expect(inferAlertCategory('Signed out successfully', 'info')).toBe('signout');
  });

  it('respects explicit category overrides', () => {
    expect(inferAlertCategory('All done!', 'success', 'booking')).toBe('booking');
    expect(inferAlertCategory('Saved!', 'success', 'publish')).toBe('publish');
  });

  it('resolves loading, success with CTA, and error with retry presentation models', () => {
    const loading = resolveAlertPresentation({
      type: 'loading',
      category: 'publish',
      message: 'Publishing changes...',
    });
    expect(loading.isInteractive).toBe(true);
    expect(loading.primaryLabel).toBe('Publishing...');

    const success = resolveAlertPresentation({
      type: 'success',
      category: 'publish',
      title: 'We are live!',
      message: 'The changes are live.',
      actionLabel: 'View live',
      actionHref: '/',
    });
    expect(success.isInteractive).toBe(true);
    expect(success.primaryLabel).toBe('View live');
    expect(success.primaryExternal).toBe(true);

    const problem = resolveAlertPresentation({
      type: 'error',
      message: 'Connection timed out',
      onRetry: () => {},
    });
    expect(problem.tone).toBe('problem');
    expect(problem.primaryLabel).toBe('Try again');
    expect(problem.isInteractive).toBe(true);
  });

  it('infers confirm modal categories cleanly', () => {
    expect(inferConfirmCategory('Sign Out', 'Are you sure you want to sign out?', 'primary')).toBe('signout');
    expect(inferConfirmCategory('Cancel Appointment', 'Free the barber slot?', 'danger')).toBe('booking');
    expect(inferConfirmCategory('Delete Gallery Item', 'Remove permanently?', 'danger')).toBe('destructive');
    expect(inferConfirmCategory('Restore Backup', 'Replace current database?', 'warning')).toBe('backup');
  });
});
