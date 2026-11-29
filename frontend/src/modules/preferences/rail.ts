// F-008 — collapsible menu rail preference.

export const RAIL_STORAGE_KEY = 'lumret.ui.rail';

export type RailState = 'expanded' | 'collapsed';

export function readRailState(storage: Pick<Storage, 'getItem'>): RailState {
  try {
    return storage.getItem(RAIL_STORAGE_KEY) === 'collapsed' ? 'collapsed' : 'expanded';
  } catch {
    return 'expanded';
  }
}

export function writeRailState(storage: Pick<Storage, 'setItem'>, state: RailState): void {
  try {
    storage.setItem(RAIL_STORAGE_KEY, state);
  } catch {
    // See writeThemePreference.
  }
}
