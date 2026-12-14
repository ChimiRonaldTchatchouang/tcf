import i18n from '../i18n';

export class ApiError extends Error {
  constructor(
    public status: number,
    public data: unknown,
  ) {
    super(`API ${status}`);
  }

  /** Premier message de validation Laravel (champ donné ou premier champ). */
  fieldMessage(field?: string): string | null {
    const errors = (this.data as { errors?: Record<string, string[]> } | null)?.errors;
    if (!errors) return null;
    const list = field ? errors[field] : Object.values(errors)[0];
    return list?.[0] ?? null;
  }
}

function xsrfToken(): string | null {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]!) : null;
}

/** Sanctum (cookie de session même domaine) : jeton CSRF requis pour toute écriture. */
async function ensureCsrf(force = false): Promise<void> {
  if (xsrfToken() && !force) return;
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
}

/** Appel JSON à l'API Laravel (même domaine : pas de CORS). */
export async function api<T>(
  path: string,
  init: { method?: string; body?: unknown } = {},
  retried = false,
): Promise<T> {
  const method = init.method ?? (init.body === undefined ? 'GET' : 'POST');
  if (method !== 'GET') await ensureCsrf();
  const token = xsrfToken();

  const response = await fetch(`/api/v1${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      'Accept-Language': i18n.language,
      ...(init.body === undefined ? {} : { 'Content-Type': 'application/json' }),
      ...(method !== 'GET' && token ? { 'X-XSRF-TOKEN': token } : {}),
    },
    credentials: 'same-origin',
    body: init.body === undefined ? undefined : JSON.stringify(init.body),
  });
  // 419 : jeton CSRF périmé (session expirée pendant que l'onglet restait ouvert) → nouveau jeton, un essai.
  if (response.status === 419 && method !== 'GET' && !retried) {
    await ensureCsrf(true);
    return api<T>(path, init, true);
  }
  if (response.status === 204) return null as T;
  const data: unknown = await response.json().catch(() => null);
  if (!response.ok) throw new ApiError(response.status, data);
  return data as T;
}
