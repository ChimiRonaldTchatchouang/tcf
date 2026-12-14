import { render, screen, waitFor } from '@testing-library/react';
import { createMemoryRouter, RouterProvider } from 'react-router';
import { RouteError } from '../src/app/RouteError';
import '../src/i18n';

function renderFailing(error: Error) {
  const router = createMemoryRouter(
    [
      {
        errorElement: <RouteError />,
        children: [
          {
            path: '/profil',
            loader: () => {
              throw error;
            },
            element: <p>Profil</p>,
          },
        ],
      },
    ],
    { initialEntries: ['/profil'] },
  );
  return render(<RouterProvider router={router} />);
}

describe('Erreur d’écran', () => {
  const reload = vi.fn();
  beforeEach(() => {
    sessionStorage.clear();
    reload.mockReset();
    vi.stubGlobal('location', { ...window.location, reload });
  });
  afterEach(() => vi.unstubAllGlobals());

  it('recharge une fois la page quand un fichier JS d’une ancienne version manque', async () => {
    renderFailing(
      new TypeError('Failed to fetch dynamically imported module: /app/assets/Profile-old.js'),
    );
    expect(await screen.findByRole('alert')).toBeInTheDocument();
    await waitFor(() => expect(reload).toHaveBeenCalledTimes(1));
  });

  it('affiche un message clair, sans boucle de rechargement, pour une autre erreur', async () => {
    renderFailing(new Error('boom'));
    expect(await screen.findByRole('alert')).toBeInTheDocument();
    expect(reload).not.toHaveBeenCalled();
  });
});
