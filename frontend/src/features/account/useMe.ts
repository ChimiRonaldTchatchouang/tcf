import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api, ApiError } from '../../lib/api';
import { setFeedbackSettings } from '../../lib/feedback';
import { setLocale, type Locale } from '../../i18n';

export interface Me {
  id: number;
  first_name: string;
  email: string;
  locale: Locale;
  target_exam: string;
  target_nclc: number;
  exam_date: string | null;
  minutes_per_day: number;
  study_time: string;
  settings: { sounds: boolean; haptics: boolean; email_daily: boolean; email_reminders: boolean };
}

/** Utilisateur connecté, ou null. Aligne la langue et les sons de l'app sur le compte. */
export function useMe() {
  return useQuery({
    queryKey: ['me'],
    queryFn: async () => {
      try {
        const { user } = await api<{ user: Me }>('/me');
        setLocale(user.locale);
        setFeedbackSettings(user.settings);
        return user;
      } catch (e) {
        if (e instanceof ApiError && e.status === 401) return null;
        throw e;
      }
    },
    staleTime: 60_000,
  });
}

export function useSetMe() {
  const client = useQueryClient();
  return (user: Me | null) => client.setQueryData(['me'], user);
}
