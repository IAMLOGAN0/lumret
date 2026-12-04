import type { QueryClient } from '@tanstack/react-query';
import { createRootRouteWithContext, createRoute, createRouter, Outlet, redirect, type RouterHistory } from '@tanstack/react-router';
import { EmptyState } from '../design-system/primitives/States';
import { ForgotPasswordPage } from '../modules/identity/ForgotPasswordPage';
import { InvitationPage } from '../modules/identity/InvitationPage';
import { LoginPage } from '../modules/identity/LoginPage';
import { ResetPasswordPage } from '../modules/identity/ResetPasswordPage';
import { sessionQuery } from '../modules/identity/session';
import { AppShell } from './AppShell';
import { HomePage } from './HomePage';
import { PublicLayout } from './PublicLayout';

interface RouterContext {
  queryClient: QueryClient;
}

const rootRoute = createRootRouteWithContext<RouterContext>()({ component: Outlet });

// Signed-in staff area: shell with navigation. Without a session → /login (the server enforces it too).
const staffLayout = createRoute({
  getParentRoute: () => rootRoute,
  id: 'staff',
  component: AppShell,
  notFoundComponent: () => <EmptyState />,
  beforeLoad: async ({ context }) => {
    const session = await context.queryClient.query(sessionQuery);
    if (session.kind !== 'authenticated') {
      // eslint-disable-next-line @typescript-eslint/only-throw-error -- TanStack Router's redirect protocol
      throw redirect({ to: '/login' });
    }
    return { user: session.user };
  },
});
const homeRoute = createRoute({ getParentRoute: () => staffLayout, path: '/', component: HomePage });

// Public pages (no sign-in).
const publicLayout = createRoute({ getParentRoute: () => rootRoute, id: 'public', component: PublicLayout });
const loginRoute = createRoute({ getParentRoute: () => publicLayout, path: '/login', component: LoginPage });
const forgotRoute = createRoute({ getParentRoute: () => publicLayout, path: '/forgot-password', component: ForgotPasswordPage });
const resetRoute = createRoute({ getParentRoute: () => publicLayout, path: '/reset-password', component: ResetPasswordPage });
const invitationRoute = createRoute({ getParentRoute: () => publicLayout, path: '/invitations/$token', component: InvitationPage });

const routeTree = rootRoute.addChildren([
  staffLayout.addChildren([homeRoute]),
  publicLayout.addChildren([loginRoute, forgotRoute, resetRoute, invitationRoute]),
]);

export function createAppRouter(queryClient: QueryClient, history?: RouterHistory) {
  return createRouter({
    routeTree,
    context: { queryClient },
    defaultNotFoundComponent: () => <EmptyState />,
    ...(history !== undefined && { history }),
  });
}

declare module '@tanstack/react-router' {
  interface Register {
    router: ReturnType<typeof createAppRouter>;
  }
}
