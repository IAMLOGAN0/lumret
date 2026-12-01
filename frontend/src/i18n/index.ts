import cs from './messages/cs.json';
import de from './messages/de.json';
import en from './messages/en.json';
import hu from './messages/hu.json';
import pl from './messages/pl.json';
import sk from './messages/sk.json';

/** The six UI languages (docs/PROJECT_OVERVIEW.md §5). English is the source and fallback. */
export const LOCALES = ['cs', 'sk', 'de', 'hu', 'pl', 'en'] as const;
export type Locale = (typeof LOCALES)[number];
export const DEFAULT_LOCALE: Locale = 'en';

export type MessageKey = keyof typeof en;
export type Messages = Record<MessageKey, string>;

export const MESSAGES: Record<Locale, Messages> = { cs, sk, de, hu, pl, en };

export function isLocale(value: string): value is Locale {
  return (LOCALES as readonly string[]).includes(value);
}

/** First supported language among the browser's preferences ("de-AT" → "de"), else English. */
export function detectLocale(preferred: readonly string[]): Locale {
  for (const tag of preferred) {
    const base = tag.toLowerCase().split('-')[0] ?? '';
    if (isLocale(base)) {
      return base;
    }
  }
  return DEFAULT_LOCALE;
}
