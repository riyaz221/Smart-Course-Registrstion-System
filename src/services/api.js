export const API_BASE_URL = 'http://localhost/smartcourseregistrationsystem/backend';

async function request(path, options = {}) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      ...(options.headers || {})
    },
    ...options
  });

  const text = await response.text();
  let payload = null;

  try {
    payload = text ? JSON.parse(text) : null;
  } catch (error) {
    throw new Error(text?.slice(0, 200) || 'Invalid JSON response from server.');
  }

  if (!response.ok || !payload?.success) {
    throw new Error(payload?.message || 'API request failed.');
  }

  return payload.data;
}

export const api = {
  get(path) {
    return request(path, { method: 'GET' });
  },
  post(path, payload = {}) {
    return request(path, { method: 'POST', body: JSON.stringify(payload) });
  },
  put(path, payload = {}) {
    return request(path, { method: 'PUT', body: JSON.stringify(payload) });
  },
  patch(path, payload = {}) {
    return request(path, { method: 'PATCH', body: JSON.stringify(payload) });
  },
  delete(path, payload = null) {
    return request(path, {
      method: 'DELETE',
      body: payload ? JSON.stringify(payload) : undefined
    });
  }
};
