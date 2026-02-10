const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000';

function getToken() {
  return localStorage.getItem('token');
}

export async function api(endpoint, options = {}) {
  const token = getToken();
  const headers = {
    Accept: 'application/json',
    ...options.headers,
  };
  if (token) headers['Authorization'] = `Bearer ${token}`;
  if (!(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }

  const res = await fetch(`${API_URL}${endpoint}`, { ...options, headers });
  const data = await res.json().catch(() => ({}));

  if (!res.ok) {
    throw { status: res.status, message: data.message || 'Request failed', data };
  }
  return data;
}

export const auth = {
  register: (body) => api('/auth/register', { method: 'POST', body: JSON.stringify(body) }),
  login: (body) => api('/auth/login', { method: 'POST', body: JSON.stringify(body) }),
  me: () => api('/auth/me'),
};

export const magicLinks = {
  list: () => api('/magic-links'),
  create: (body) => api('/magic-links', { method: 'POST', body: JSON.stringify(body) }),
  get: (id) => api(`/magic-links/${id}`),
  delete: (id) => api(`/magic-links/${id}`, { method: 'DELETE' }),
};

export const reports = {
  list: () => api('/reports'),
  get: (id) => api(`/reports/${id}`),
  updateStatus: (id, status) =>
    api(`/reports/${id}/status`, { method: 'PATCH', body: JSON.stringify({ status }) }),
  linkInfo: (token) => api(`/report/link/${token}`),
  submit: (body) =>
    api('/report/submit', {
      method: 'POST',
      body: body instanceof FormData ? body : JSON.stringify(body),
    }),
  /** Download attachment (manager): fetches with auth and triggers browser download */
  async downloadAttachment(id, filename) {
    const token = getToken();
    const res = await fetch(`${API_URL}/reports/${id}/attachment`, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
    if (!res.ok) throw new Error('Download failed');
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'attachment';
    a.click();
    URL.revokeObjectURL(url);
  },
};
