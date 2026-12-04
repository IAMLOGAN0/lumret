import type { MessageKey } from '../../i18n';

/** Server password-rule codes (spec S2) → messages; unknown codes fall back to `identity.password.rejected`. */
export const PASSWORD_MESSAGES: Record<string, MessageKey> = {
  'password.too_short': 'identity.password.tooShort',
  'password.too_long': 'identity.password.tooLong',
  'password.contains_email': 'identity.password.containsEmail',
  'password.too_common': 'identity.password.tooCommon',
};
