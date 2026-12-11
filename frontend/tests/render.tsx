import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render } from '@testing-library/react';
import { createMemoryRouter, RouterProvider } from 'react-router';
import { routes } from '../src/app/App';

export function renderAt(path: string) {
  const router = createMemoryRouter(routes, { initialEntries: [path] });
  const client = new QueryClient({
    defaultOptions: { queries: { retry: false }, mutations: { retry: false } },
  });
  const utils = render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  );
  return { ...utils, router };
}

type Handler = (body: unknown) => { status?: number; json: unknown };

/** Remplace fetch : une fonction par route (« POST /diagnostic/step »). */
export function mockApi(handlers: Record<string, Handler>) {
  const calls: Array<{ route: string; body: unknown }> = [];
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string, init?: RequestInit) => {
      if (url === '/sanctum/csrf-cookie') return new Response(null, { status: 204 });
      const route = `${init?.method ?? 'GET'} ${url.replace('/api/v1', '')}`;
      const body = init?.body ? JSON.parse(String(init.body)) : undefined;
      calls.push({ route, body });
      const handler = handlers[route];
      if (!handler) return new Response(JSON.stringify({ message: 'not found' }), { status: 404 });
      const { status = 200, json } = handler(body);
      if (status === 204) return new Response(null, { status });
      return new Response(JSON.stringify(json), {
        status,
        headers: { 'Content-Type': 'application/json' },
      });
    }),
  );
  return calls;
}
