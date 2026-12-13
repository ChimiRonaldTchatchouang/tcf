import { api, ApiError } from '../lib/api';

export const VERIFY_EVENT = 'cap7:admin-verify';

/** Appel à l'API admin : une vérification expirée renvoie l'admin vers l'écran du code. */
export async function adminApi<T>(
  path: string,
  init: { method?: string; body?: unknown } = {},
): Promise<T> {
  try {
    return await api<T>(`/admin${path}`, init);
  } catch (e) {
    if (e instanceof ApiError && (e.status === 401 || reasonOf(e) === 'verify')) {
      window.dispatchEvent(new Event(VERIFY_EVENT));
    }
    throw e;
  }
}

export function reasonOf(e: unknown): string | null {
  if (!(e instanceof ApiError)) return null;
  return (e.data as { reason?: string } | null)?.reason ?? null;
}

/** Construit une chaîne de requête en ignorant les valeurs vides. */
export function query(params: Record<string, string | number | null | undefined>): string {
  const q = new URLSearchParams();
  for (const [k, v] of Object.entries(params))
    if (v !== null && v !== undefined && v !== '') q.set(k, String(v));
  const s = q.toString();
  return s ? `?${s}` : '';
}
