import { useEffect } from 'react';
import { useRouteError } from 'react-router';
import { StatusBanner } from '../components/StatusBanner';
import { isChunkError, reloadOnce } from '../lib/reload';

/** Erreur d'un écran : jamais la page technique du routeur ; un ancien fichier JS → rechargement. */
export function RouteError() {
  const error = useRouteError();
  const stale = isChunkError(error);

  useEffect(() => {
    if (stale) reloadOnce();
  }, [stale]);

  return (
    <div className="mx-auto flex min-h-dvh max-w-content flex-col gap-4 bg-bg px-5 pt-8">
      <StatusBanner kind="error" onRetry={() => window.location.reload()} />
    </div>
  );
}
