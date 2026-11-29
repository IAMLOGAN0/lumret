import { createRootRoute, createRoute, createRouter, type RouterHistory } from '@tanstack/react-router';
import { EmptyState } from '../design-system/primitives/States';
import { AppShell } from './AppShell';
import { HomePage } from './HomePage';

const rootRoute = createRootRoute({
  component: AppShell,
  notFoundComponent: () => <EmptyState />,
});

const homeRoute = createRoute({ getParentRoute: () => rootRoute, path: '/', component: HomePage });

const routeTree = rootRoute.addChildren([homeRoute]);

export function createAppRouter(history?: RouterHistory) {
  return createRouter({ routeTree, ...(history !== undefined && { history }) });
}

declare module '@tanstack/react-router' {
  interface Register {
    router: ReturnType<typeof createAppRouter>;
  }
}
