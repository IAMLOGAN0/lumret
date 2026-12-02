import { createRootRoute, createRoute, createRouter, Outlet, type RouterHistory } from '@tanstack/react-router';
import { EmptyState } from '../design-system/primitives/States';
import { InvitationPage } from '../modules/identity/InvitationPage';
import { AppShell } from './AppShell';
import { HomePage } from './HomePage';
import { PublicLayout } from './PublicLayout';

const rootRoute = createRootRoute({ component: Outlet });

// Signed-in staff area: shell with navigation.
const staffLayout = createRoute({ getParentRoute: () => rootRoute, id: 'staff', component: AppShell, notFoundComponent: () => <EmptyState /> });
const homeRoute = createRoute({ getParentRoute: () => staffLayout, path: '/', component: HomePage });

// Public pages (no sign-in): invitation acceptance; sign-in and password reset follow in 03-T4.
const publicLayout = createRoute({ getParentRoute: () => rootRoute, id: 'public', component: PublicLayout });
const invitationRoute = createRoute({ getParentRoute: () => publicLayout, path: '/invitations/$token', component: InvitationPage });

const routeTree = rootRoute.addChildren([staffLayout.addChildren([homeRoute]), publicLayout.addChildren([invitationRoute])]);

export function createAppRouter(history?: RouterHistory) {
  return createRouter({ routeTree, defaultNotFoundComponent: () => <EmptyState />, ...(history !== undefined && { history }) });
}

declare module '@tanstack/react-router' {
  interface Register {
    router: ReturnType<typeof createAppRouter>;
  }
}
