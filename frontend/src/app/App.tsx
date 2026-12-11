import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { lazy, Suspense, type ComponentType, type LazyExoticComponent } from 'react';
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { Goal } from '../screens/Goal';
import { Welcome } from '../screens/Welcome';

// Écrans chargés à la demande : le premier écran reste léger en 3G (budget JS initial < 150 Ko).
const Diagnostic = lazy(() =>
  import('../screens/Diagnostic').then((m) => ({ default: m.Diagnostic })),
);
const Result = lazy(() => import('../screens/Result').then((m) => ({ default: m.Result })));
const Account = lazy(() => import('../screens/Account').then((m) => ({ default: m.Account })));
const Catalogue = lazy(() =>
  import('../screens/Catalogue').then((m) => ({ default: m.Catalogue })),
);

function page(Component: LazyExoticComponent<ComponentType>) {
  return (
    <Suspense fallback={<div className="min-h-dvh bg-bg" />}>
      <Component />
    </Suspense>
  );
}

export const routes = [
  { path: '/', element: <Navigate to="/bienvenue" replace /> },
  { path: '/bienvenue', element: <Welcome /> },
  { path: '/objectif', element: <Goal /> },
  { path: '/diagnostic', element: page(Diagnostic) },
  { path: '/diagnostic/resultat', element: page(Result) },
  { path: '/compte', element: page(Account) },
  { path: '/catalogue', element: page(Catalogue) },
  { path: '*', element: <Navigate to="/bienvenue" replace /> },
];

const router = createBrowserRouter(routes, { basename: '/app' });
const queryClient = new QueryClient({
  defaultOptions: { queries: { refetchOnWindowFocus: false, retry: 1 } },
});

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  );
}
