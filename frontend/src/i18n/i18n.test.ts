import { parse, TYPE, type MessageFormatElement } from '@formatjs/icu-messageformat-parser';
import { describe, expect, it } from 'vitest';
import { detectLocale, LOCALES, MESSAGES } from './index';

const englishKeys = Object.keys(MESSAGES.en).sort();

function pluralOptionSets(elements: MessageFormatElement[]): string[][] {
  const sets: string[][] = [];
  for (const element of elements) {
    if (element.type === TYPE.plural) {
      sets.push(Object.keys(element.options));
      for (const option of Object.values(element.options)) {
        sets.push(...pluralOptionSets(option.value));
      }
    }
  }
  return sets;
}

describe('i18n catalogues', () => {
  it('has exactly the six UI languages', () => {
    expect([...LOCALES].sort()).toEqual(['cs', 'de', 'en', 'hu', 'pl', 'sk']);
  });

  it.each(LOCALES)('%s has the same keys as English and no empty messages', (locale) => {
    const messages = MESSAGES[locale];
    expect(Object.keys(messages).sort()).toEqual(englishKeys);
    for (const [key, text] of Object.entries(messages)) {
      expect(text.trim(), `${locale}:${key}`).not.toBe('');
    }
  });

  it.each(LOCALES)('%s messages are valid ICU with every plural category of the language', (locale) => {
    const required = new Intl.PluralRules(locale).resolvedOptions().pluralCategories;
    for (const [key, text] of Object.entries(MESSAGES[locale])) {
      const ast = parse(text);
      for (const options of pluralOptionSets(ast)) {
        for (const category of required) {
          expect(options, `${locale}:${key} lacks plural category "${category}"`).toContain(category);
        }
      }
    }
  });
});

describe('detectLocale', () => {
  it.each([
    [['de-AT', 'en'], 'de'],
    [['fr-FR', 'sk'], 'sk'],
    [['fr', 'es'], 'en'],
    [[], 'en'],
    [['PL'], 'pl'],
  ])('%j → %s', (preferred, expected) => {
    expect(detectLocale(preferred)).toBe(expected);
  });
});
