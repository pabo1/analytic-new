// Sanctum SPA-аутентификация: Nuxt (порт 3000) и Laravel Core API (порт 8090)
// на одном хосте, но разных портах - "разный ориджин" для CORS, но "тот же
// сайт" для cookie (SameSite игнорирует порт). Laravel-сессия из Fortify-логина
// читается отсюда напрямую браузером - без прокси через Nuxt-сервер, иначе
// cookie браузера просто не участвовали бы в запросе.

export function laravelOrigin(): string {
  if (typeof window === 'undefined') return ''

  return `${window.location.protocol}//${window.location.hostname}:8090`
}

function getCookie(name: string): string | null {
  const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'))

  return match ? decodeURIComponent(match[1]) : null
}

/** Sanctum ставит XSRF-TOKEN только после захода на /sanctum/csrf-cookie. */
export async function ensureCsrfCookie(): Promise<void> {
  await fetch(`${laravelOrigin()}/sanctum/csrf-cookie`, { credentials: 'include' })
}

export class UnauthenticatedError extends Error {}

/**
 * Обёртка над fetch к Laravel: cookie-сессия + CSRF-заголовок. На 401/419
 * (не залогинен / протухший CSRF) кидает UnauthenticatedError - разбирается
 * на уровне вызывающего кода (обычно редирект на /login).
 */
export async function laravelFetch<T>(path: string, options: RequestInit = {}): Promise<T> {
  if (!getCookie('XSRF-TOKEN')) {
    await ensureCsrfCookie()
  }

  const res = await fetch(`${laravelOrigin()}${path}`, {
    ...options,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') ?? '',
      ...(options.headers as Record<string, string> | undefined),
    },
  })

  if (res.status === 401 || res.status === 419) {
    throw new UnauthenticatedError(`HTTP ${res.status}`)
  }

  if (!res.ok) {
    const body = await res.json().catch(() => ({}) as Record<string, unknown>)
    throw new Error((body.message as string) || (body.comment as string) || `HTTP ${res.status}`)
  }

  return res.json() as Promise<T>
}

/** Редирект на Fortify-логин с возвратом обратно сюда после входа. */
export function redirectToLogin(): void {
  const redirect = encodeURIComponent(window.location.href)
  window.location.href = `${laravelOrigin()}/login?redirect=${redirect}`
}

export async function logout(): Promise<void> {
  // Не через laravelFetch: /logout отвечает редиректом (HTML), не JSON.
  if (!getCookie('XSRF-TOKEN')) {
    await ensureCsrfCookie()
  }
  await fetch(`${laravelOrigin()}/logout`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') ?? '' },
  })
  redirectToLogin()
}
