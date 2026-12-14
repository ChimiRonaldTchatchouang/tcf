import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import {
  lazy,
  useEffect,
  Suspense,
  type ComponentType,
  type LazyExoticComponent,
  type ReactNode,
} from 'react';
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { RequireAuth } from '../features/account/RequireAuth';
import { useMe } from '../features/account/useMe';
import { syncPractice } from '../features/practice/store';
import { Goal } from '../screens/Goal';
import { RouteError } from './RouteError';
import { Welcome } from '../screens/Welcome';

// Écrans chargés à la demande : le premier écran reste léger en 3G (budget JS initial < 150 Ko).
const Diagnostic = lazy(() =>
  import('../screens/Diagnostic').then((m) => ({ default: m.Diagnostic })),
);
const Result = lazy(() => import('../screens/Result').then((m) => ({ default: m.Result })));
const Account = lazy(() => import('../screens/Account').then((m) => ({ default: m.Account })));
const Home = lazy(() => import('../screens/Home').then((m) => ({ default: m.Home })));
const Profile = lazy(() => import('../screens/Profile').then((m) => ({ default: m.Profile })));
const Practice = lazy(() => import('../screens/Practice').then((m) => ({ default: m.Practice })));
const PracticeSession = lazy(() =>
  import('../screens/PracticeSession').then((m) => ({ default: m.PracticeSession })),
);
const PracticeSummary = lazy(() =>
  import('../screens/PracticeSummary').then((m) => ({ default: m.PracticeSummary })),
);
const Exams = lazy(() => import('../screens/Exams').then((m) => ({ default: m.Exams })));
const ExamIntro = lazy(() =>
  import('../screens/ExamIntro').then((m) => ({ default: m.ExamIntro })),
);
const ExamRoute = lazy(() =>
  import('../screens/ExamRoute').then((m) => ({ default: m.ExamRoute })),
);
const Writing = lazy(() => import('../screens/Writing').then((m) => ({ default: m.Writing })));
const WritingTask = lazy(() =>
  import('../screens/WritingTask').then((m) => ({ default: m.WritingTask })),
);
const Speaking = lazy(() => import('../screens/Speaking').then((m) => ({ default: m.Speaking })));
const SpeakingTask = lazy(() =>
  import('../screens/SpeakingTask').then((m) => ({ default: m.SpeakingTask })),
);
const SpeakingResult = lazy(() =>
  import('../screens/SpeakingResult').then((m) => ({ default: m.SpeakingResult })),
);
const WritingResult = lazy(() =>
  import('../screens/WritingResult').then((m) => ({ default: m.WritingResult })),
);
const ExamResult = lazy(() =>
  import('../screens/ExamResult').then((m) => ({ default: m.ExamResult })),
);
const Offer = lazy(() => import('../screens/Offer').then((m) => ({ default: m.Offer })));
// Espace administrateur : son propre paquet JS, jamais chargé par les candidats.
const AdminRoot = lazy(() => import('../admin/AdminRoot'));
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
  {
    // Toute erreur d'écran (dont un fichier JS d'une ancienne version) : message clair et rechargement.
    errorElement: <RouteError />,
    children: [
      { path: '/', element: <RootRedirect /> },
      { path: '/bienvenue', element: <Welcome /> },
      { path: '/objectif', element: <Goal /> },
      { path: '/diagnostic', element: page(Diagnostic) },
      { path: '/diagnostic/resultat', element: page(Result) },
      { path: '/compte', element: page(Account) },
      { path: '/accueil', element: member(<Home />) },
      { path: '/entrainement', element: member(<Practice />) },
      { path: '/seance/:uuid', element: member(<PracticeSession />) },
      { path: '/seance/:uuid/bilan', element: member(<PracticeSummary />) },
      { path: '/examens', element: member(<Exams />) },
      { path: '/examens/:session/consignes', element: member(<ExamIntro />) },
      { path: '/examens/resultat/:uuid', element: member(<ExamResult />) },
      { path: '/examen/:uuid', element: member(<ExamRoute />) },
      { path: '/ee', element: member(<Writing />) },
      { path: '/ee/correction/:uuid', element: member(<WritingResult />) },
      { path: '/ee/:ref', element: member(<WritingTask />) },
      { path: '/eo', element: member(<Speaking />) },
      { path: '/eo/correction/:uuid', element: member(<SpeakingResult />) },
      { path: '/eo/:ref', element: member(<SpeakingTask />) },
      { path: '/offre', element: member(<Offer />) },
      { path: '/profil', element: member(<Profile />) },
      { path: '/catalogue', element: page(Catalogue) },
      { path: '/admin/*', element: page(AdminRoot) },
      { path: '*', element: <Navigate to="/bienvenue" replace /> },
    ],
  },
];

const router = createBrowserRouter(routes, { basename: '/app' });
const queryClient = new QueryClient({
  defaultOptions: { queries: { refetchOnWindowFocus: false, retry: 1 } },
});

export function App() {
  // Réponses faites hors ligne : envoyées au démarrage et à chaque retour du réseau.
  useEffect(() => {
    void syncPractice();
    const onOnline = () => void syncPractice();
    window.addEventListener('online', onOnline);
    return () => window.removeEventListener('online', onOnline);
  }, []);

  return (
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  );
}
