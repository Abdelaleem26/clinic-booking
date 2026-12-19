const BASE = '/api';

export const currentUser = () => {
  try { return JSON.parse(localStorage.getItem('user')); } catch { return null; }
};
export const isLoggedIn = () => !!localStorage.getItem('token');
export const saveLogin = ({ token, user }) => {
  localStorage.setItem('token', token);
  localStorage.setItem('user', JSON.stringify(user));
};
export const clearLogin = () => {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
};

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };
  if (body) headers['Content-Type'] = 'application/json';
  const token = localStorage.getItem('token');
  if (token) headers.Authorization = `Bearer ${token}`;

  const res = await fetch(BASE + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
  const data = res.status === 204 ? null : await res.json().catch(() => null);

  if (!res.ok) {
    const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
    const err = new Error(firstError || data?.message || 'حصل خطأ، حاول تاني.');
    err.status = res.status;
    err.errors = data?.errors || {};
    throw err;
  }
  return data;
}
