import { useIntl } from 'react-intl';
import type { MessageKey } from './index';

type Values = Record<string, string | number>;

/** Typed translation helper: only keys that exist in the English source compile. */
export function useT(): (key: MessageKey, values?: Values) => string {
  const intl = useIntl();
  return (key, values) => intl.formatMessage({ id: key }, values);
}
