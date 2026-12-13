import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect } from 'react';
import { Route, Routes } from 'react-router';
import { ApiError } from '../lib/api';
import { adminApi, VERIFY_EVENT } from './api';
import './i18n';
import { Gate } from './Gate';
import { AdminsScreen } from './screens/Admins';
import { AiScreen } from './screens/Ai';
import { ContentScreen } from './screens/Content';
import { ComposeScreen } from './screens/Compose';
import { EmailsScreen } from './screens/Emails';
import { FinancesScreen } from './screens/Finances';
import { OverviewScreen } from './screens/Overview';
import { RequestsScreen } from './screens/Requests';
import { SessionScreen } from './screens/Session';
import { SystemScreen } from './screens/System';
import { UserScreen } from './screens/User';
import { UsersScreen } from './screens/Users';
import { Shell } from './Shell';
import type { AdminSession } from './types';
import { ErrorState, PageSkeleton } from './ui/States';

/** Espace administrateur (/app/admin) : chargé à la demande, hors du JS initial de l'app candidat. */
export default function AdminRoot() {
  const client = useQueryClient();
  const session = useQuery({
    queryKey: ['admin', 'session'],
    queryFn: async () => {
      try {
        return await adminApi<AdminSession>('/session');
      } catch (e) {
        if (e instanceof ApiError && e.status === 401) return null;
        throw e;
      }
    },
    staleTime: 60_000,
  });

  // Vérification expirée pendant la navigation : retour à l'écran du code.
  useEffect(() => {
    const onVerify = () => void client.invalidateQueries({ queryKey: ['admin', 'session'] });
    window.addEventListener(VERIFY_EVENT, onVerify);
    return () => window.removeEventListener(VERIFY_EVENT, onVerify);
  }, [client]);

  const refresh = () => {
    void client.invalidateQueries({ queryKey: ['admin'] });
    void client.invalidateQueries({ queryKey: ['me'] });
  };

  if (session.isPending) {
    return (
      <div className="min-h-dvh bg-surface p-5">
        <PageSkeleton />
      </div>
    );
  }
  if (session.isError) {
    return (
      <div className="min-h-dvh bg-surface p-5">
        <ErrorState onRetry={() => void session.refetch()} />
      </div>
    );
  }
  if (!session.data || !session.data.admin || !session.data.verified) {
    return <Gate session={session.data} onDone={refresh} />;
  }

  const lock = async () => {
    await adminApi('/auth/lock', { method: 'POST' }).catch(() => null);
    refresh();
  };

  return (
    <Shell name={session.data.first_name} onLock={() => void lock()}>
      <Routes>
        <Route index element={<OverviewScreen name={session.data.first_name} />} />
        <Route path="candidats" element={<UsersScreen />} />
        <Route path="candidats/:id" element={<UserScreen selfEmail={session.data.email} />} />
        <Route path="demandes" element={<RequestsScreen />} />
        <Route path="finances" element={<FinancesScreen />} />
        <Route path="emails/ecrire" element={<ComposeScreen />} />
        <Route path="contenu" element={<ContentScreen />} />
        <Route path="contenu/:id" element={<SessionScreen />} />
        <Route path="ia" element={<AiScreen />} />
        <Route path="emails" element={<EmailsScreen />} />
        <Route path="systeme" element={<SystemScreen />} />
        <Route path="acces" element={<AdminsScreen selfEmail={session.data.email} />} />
        <Route path="*" element={<OverviewScreen name={session.data.first_name} />} />
      </Routes>
    </Shell>
  );
}
