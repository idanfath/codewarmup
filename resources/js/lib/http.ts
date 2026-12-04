/** Laravel's CSRF cookie, for requests made with `fetch` instead of Inertia. */
export function xsrfToken(): string {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

  return match ? decodeURIComponent(match[1]) : '';
}

/** Headers for a same-origin JSON call to a Laravel route. */
export function jsonHeaders(): Record<string, string> {
  return {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-XSRF-TOKEN': xsrfToken(),
  };
}
