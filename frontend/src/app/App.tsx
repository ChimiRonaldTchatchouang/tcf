import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import {
  lazy,
  Suspense,
  type ComponentType,
  type LazyExoticComponent,
  type ReactNode,
} from 'react';
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { RequireAuth } from '../features/account/RequireAuth';
import { useMe } from '../features/account/useMe';
import { Goal } from '../screens/Goal';
import { Welcome } from '../screens/Welcome';

// Écrans chargés à la demande : le premier écran reste léger en 3G (budget JS initial < 150 Ko).
const Diagnostic = lazy(() =>
  import('../screens/Diagnostic').then((m) => ({ default: m.Diagnostic })),
);
const Result = lazy(() => import('../screens/Result').then((m) => ({ default: m.Result })));
const Account = lazy(() => import('../screens/Account').then((m) => ({ default: m.Account })));
const Home = lazy(() => import('../screens/Home').then((m) => ({ default: m.Home })));
const Profile = lazy(() => import('../screens/Profile').then((m) => ({ default: m.Profile })));
const ComingSoon = lazy(() =>
  import('../screens/ComingSoon').then((m) => ({ default: m.ComingSoon })),
);
const Catalogue = lazy(() =>
  import('../screens/Catalogue').then((m) => ({ default: m.Catalogue })),
);

const blank = <div className="min-h-dvh bg-bg" />;

function page(Component: LazyExoticComponent<ComponentType>) {
  return (
    <Suspense fallback={blank}>
      <Component />
    </Suspense>
  );
}

function member(node: ReactNode) {
  return (
    <RequireAuth>
      <Suspense fallback={blank}>{node}</Suspense>
    </RequireAuth>
  );
}

/** Racine : l'accueil si un compte est connecté, sinon le parcours public. */
function RootRedirect() {
  const me = useMe();
  if (me.isPending) return blank;
  return <Navigate to={me.data ? '/accueil' : '/bienvenue'} replace />;
}

export const routes = [
  { path: '/', element: <RootRedirect /> },
  { path: '/bienvenue', element: <Welcome /> },
  { path: '/objectif', element: <Goal /> },
  { path: '/diagnostic', element: page(Diagnostic) },
  { path: '/diagnostic/resultat', element: page(Result) },
  { path: '/compte', element: page(Account) },
  { path: '/accueil', element: member(<Home />) },
  { path: '/entrainement', element: member(<ComingSoon tab="practice" />) },
  { path: '/examens', element: member(<ComingSoon tab="exams" />) },
  { path: '/profil', element: member(<Profile />) },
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
