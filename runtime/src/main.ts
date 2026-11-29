import { EnhancerRegistry } from './enhance';

/**
 * Entry of the public runtime bundle. Survey, widget and terminal enhancers are registered from Phase 10/14.
 * Phase 01 ships only the mechanism and a marker that JavaScript is available.
 */
export const registry = new EnhancerRegistry();

export function start(doc: Document): void {
  doc.documentElement.classList.remove('no-js');
  doc.documentElement.classList.add('js');
  registry.boot(doc, (name, error) => {
    console.error(`[lumret-runtime] enhancer "${name}" failed`, error);
  });
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      start(document);
    });
  } else {
    start(document);
  }
}
