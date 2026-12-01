import { beforeEach, describe, expect, it, vi } from 'vitest';
import { EnhancerRegistry } from './enhance';

function page(html: string): HTMLElement {
  const root = document.createElement('div');
  root.innerHTML = html;
  return root;
}

describe('EnhancerRegistry', () => {
  let registry: EnhancerRegistry;

  beforeEach(() => {
    registry = new EnhancerRegistry();
  });

  it('enhances opted-in elements and marks them', () => {
    registry.register('greeting', (el) => {
      el.textContent = 'enhanced';
    });
    const root = page('<p data-enhance="greeting">plain</p><p>untouched</p>');

    const result = registry.boot(root);

    expect(result).toEqual({ enhanced: 1, failed: 0, unknown: [] });
    expect(root.textContent).toBe('enhanceduntouched');
    expect(root.querySelector('p')?.dataset.enhanced).toBe('true');
  });

  it('enhances each element only once across repeated boots', () => {
    const enhancer = vi.fn();
    registry.register('once', enhancer);
    const root = page('<div data-enhance="once"></div>');

    registry.boot(root);
    registry.boot(root);

    expect(enhancer).toHaveBeenCalledOnce();
  });

  it('isolates a failing enhancer: the page keeps its server-rendered content and others still run', () => {
    const report = vi.fn();
    registry.register('broken', () => {
      throw new Error('boom');
    });
    registry.register('fine', (el) => {
      el.textContent = 'ok';
    });
    const root = page('<form data-enhance="broken"><button>Send</button></form><span data-enhance="fine"></span>');

    const result = registry.boot(root, report);

    expect(result.failed).toBe(1);
    expect(result.enhanced).toBe(1);
    expect(report).toHaveBeenCalledWith('broken', expect.any(Error));
    expect(root.querySelector('button')?.textContent).toBe('Send');
    expect(root.querySelector('form')?.dataset.enhanced).toBeUndefined();
  });

  it('reports unknown enhancer names without failing', () => {
    const result = registry.boot(page('<div data-enhance="missing"></div>'));

    expect(result).toEqual({ enhanced: 0, failed: 0, unknown: ['missing'] });
  });

  it.each(['', 'Upper', '1digit', 'with space', 'semi;colon'])('rejects invalid name %j', (name) => {
    expect(() => {
      registry.register(name, () => undefined);
    }).toThrow();
  });

  it('rejects duplicate registration', () => {
    registry.register('dup', () => undefined);
    expect(() => {
      registry.register('dup', () => undefined);
    }).toThrow(/already registered/);
  });
});

describe('start', () => {
  it('switches the document from no-js to js', async () => {
    document.documentElement.className = 'no-js';
    const { start } = await import('./main');

    start(document);

    expect(document.documentElement.classList.contains('js')).toBe(true);
    expect(document.documentElement.classList.contains('no-js')).toBe(false);
  });
});
