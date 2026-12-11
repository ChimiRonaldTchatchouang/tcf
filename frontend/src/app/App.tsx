import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { Catalogue } from '../screens/Catalogue';

// Jalon J0 : seul le catalogue existe. Les écrans du diagnostic arrivent au jalon J1.
const router = createBrowserRouter(
  [
    { path: '/', element: <Navigate to="/catalogue" replace /> },
    { path: '/catalogue', element: <Catalogue /> },
    { path: '*', element: <Navigate to="/catalogue" replace /> },
  ],
  { basename: '/app' },
);

export function App() {
  return <RouterProvider router={router} />;
}
