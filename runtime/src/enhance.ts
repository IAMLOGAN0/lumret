/**
 * Progressive enhancement for server-rendered public pages.
 *
 * Pages work without JavaScript. Elements opt in with `data-enhance="<name>"`; registered enhancers upgrade them.
 * A failing enhancer never breaks the page: the element stays in its server-rendered state and the error is reported.
 */

export type Enhancer = (element: HTMLElement) => void;
export type ErrorReporter = (name: string, error: unknown) => void;

export interface BootResult {
  enhanced: number;
  failed: number;
  unknown: string[];
}

const ATTRIBUTE = 'data-enhance';
const DONE = 'enhanced';

export class EnhancerRegistry {
  private readonly enhancers = new Map<string, Enhancer>();

  register(name: string, enhancer: Enhancer): void {
    if (!/^[a-z][a-z0-9-]*$/.test(name)) {
      throw new Error(`Invalid enhancer name "${name}"`);
    }
    if (this.enhancers.has(name)) {
      throw new Error(`Enhancer "${name}" is already registered`);
    }
    this.enhancers.set(name, enhancer);
  }

  /** Enhances every opted-in element under `root` exactly once (safe to call again after DOM updates). */
  boot(root: ParentNode, report: ErrorReporter = () => undefined): BootResult {
    const result: BootResult = { enhanced: 0, failed: 0, unknown: [] };

    for (const element of root.querySelectorAll<HTMLElement>(`[${ATTRIBUTE}]`)) {
      if (element.dataset[DONE] === 'true') {
        continue;
      }
      const name = element.getAttribute(ATTRIBUTE) ?? '';
      const enhancer = this.enhancers.get(name);
      if (enhancer === undefined) {
        result.unknown.push(name);
        continue;
      }
      try {
        enhancer(element);
        element.dataset[DONE] = 'true';
        result.enhanced += 1;
      } catch (error) {
        result.failed += 1;
        report(name, error);
      }
    }

    return result;
  }
}
