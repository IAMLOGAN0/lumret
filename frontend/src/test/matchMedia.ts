// jsdom has no matchMedia; this controllable stand-in models the operating-system colour scheme.

type Listener = (event: MediaQueryListEvent) => void;

let dark = false;
const listeners = new Set<Listener>();

function mediaQueryList(query: string): MediaQueryList {
  const isDarkQuery = query.includes('prefers-color-scheme: dark');
  return {
    get matches() {
      return isDarkQuery && dark;
    },
    media: query,
    onchange: null,
    addEventListener: (_type: string, listener: Listener) => {
      if (isDarkQuery) listeners.add(listener);
    },
    removeEventListener: (_type: string, listener: Listener) => {
      listeners.delete(listener);
    },
    addListener: () => undefined,
    removeListener: () => undefined,
    dispatchEvent: () => true,
  } as unknown as MediaQueryList;
}

Object.defineProperty(window, 'matchMedia', { writable: true, value: mediaQueryList });

/** Sets the simulated OS preference and notifies subscribers, like a real `change` event. */
export function setSystemDark(value: boolean): void {
  dark = value;
  for (const listener of listeners) {
    listener({ matches: value } as MediaQueryListEvent);
  }
}

export function subscriberCount(): number {
  return listeners.size;
}
