let csrfToken = '';

export async function primeCsrf() {
  const result = await request('/api/auth/csrf', { method: 'GET' });
  csrfToken = result.csrfToken;
  return csrfToken;
}

export async function request(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = new Headers(options.headers || {});
  if (options.body !== undefined) headers.set('Content-Type', 'application/json');
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method) && csrfToken) headers.set('X-CSRF-Token', csrfToken);
  const response = await fetch(path, {
    ...options,
    method,
    headers,
    credentials: 'same-origin',
    body: options.body === undefined ? undefined : JSON.stringify(options.body)
  });
  const contentType = response.headers.get('content-type') || '';
  const payload = contentType.includes('application/json') ? await response.json() : {};
  if (!response.ok) {
    const error = new Error(payload?.error?.message || 'Something went wrong. Please try again.');
    error.code = payload?.error?.code || 'request_failed';
    error.status = response.status;
    throw error;
  }
  if (payload.csrfToken) csrfToken = payload.csrfToken;
  return payload;
}

export function updateCsrf(token) {
  if (typeof token === 'string') csrfToken = token;
}

export const money = value => `Rs ${Number(value || 0).toLocaleString('en-PK', { maximumFractionDigits: 0 })}`;
