import type { ReactNode } from 'react';
import { Navigate } from 'react-router';
import { Skeleton } from '../../components/Skeleton';
import { StatusBanner } from '../../components/StatusBanner';
import { useMe } from './useMe';

/** Écran réservé aux comptes : sinon retour à l'accueil public (diagnostic). */
export function RequireAuth({ children }: { children: ReactNode }) {
  const me = useMe();
  if (me.isPending) {
    return (
      <div className="mx-auto flex max-w-content flex-col gap-4 px-5 pt-8">
        <Skeleton className="h-10 w-1/2" />
        <Skeleton className="h-32 w-full" />
      </div>
    );
  }
  if (me.isError) {
    return (
      <div className="mx-auto max-w-content px-5 pt-8">
        <StatusBanner kind="error" onRetry={() => void me.refetch()} />
      </div>
    );
  }
  if (!me.data) return <Navigate to="/bienvenue" replace />;
  return <>{children}</>;
}
