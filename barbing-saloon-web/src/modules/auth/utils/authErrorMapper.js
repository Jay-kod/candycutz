const GENERIC_API_MESSAGES = new Set([
  'the given data was invalid.',
  'the submitted data was invalid.',
  'validation failed.',
  'credentials not correct, either the password or the email.',
]);

/**
 * Populate form field errors from an ApiError / Axios error and return the most specific user-facing message.
 *
 * @param {any} error
 * @param {Record<string, string>} errors
 * @param {Object} [options={}]
 * @param {Record<string, string>} [options.fieldAliases]
 * @param {(message: string) => void|null} [options.onTermsError]
 * @param {string} [options.fallback]
 * @returns {string}
 */
export function applyAuthFieldErrors(
  error,
  errors,
  {
    fieldAliases = { identity: 'email', password_confirmation: 'passwordConfirmation' },
    onTermsError = null,
    fallback = 'Please check your input and try again.',
  } = {}
) {
  const rawFieldErrors =
    error?.details?.field_errors ||
    (error?.fieldErrors && Object.keys(error.fieldErrors).length > 0 ? error.fieldErrors : null) ||
    error?.response?.data?.errors ||
    {};

  const extractedMessages = [];

  if (rawFieldErrors && typeof rawFieldErrors === 'object') {
    Object.entries(rawFieldErrors).forEach(([rawKey, rawVal]) => {
      const rawText = Array.isArray(rawVal) ? rawVal[0] : rawVal;
      if (typeof rawText !== 'string' || !rawText.trim()) return;

      const cleanMsg = rawText.trim();
      extractedMessages.push(cleanMsg);

      if ((rawKey === 'terms_accepted' || rawKey === 'terms_version') && typeof onTermsError === 'function') {
        onTermsError(cleanMsg);
        return;
      }

      const mappedKey = errors[rawKey] !== undefined ? rawKey : fieldAliases[rawKey];
      if (mappedKey && errors[mappedKey] !== undefined && !errors[mappedKey]) {
        errors[mappedKey] = cleanMsg;
      }
    });
  }

  const rawMessage = String(error?.message || error?.response?.data?.message || '').trim();
  const normalized = rawMessage.toLowerCase();
  const isGeneric =
    !rawMessage ||
    GENERIC_API_MESSAGES.has(normalized) ||
    normalized.startsWith('request failed with status code');

  if (!isGeneric) {
    return rawMessage;
  }

  if (extractedMessages.length > 0) {
    return extractedMessages[0];
  }

  return fallback;
}
