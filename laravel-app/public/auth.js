// Keep browser auth calls on the page's origin so Laravel receives the same
// session cookie that minted the Blade CSRF token (localhost and 127.0.0.1
// are different cookie origins).
const API_BASE_URL = `${window.location.origin}/api`;

function authHeaders(authenticated = false) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
  if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
  const token = localStorage.getItem('auth_token');
  if (authenticated && token) headers.Authorization = `Bearer ${token}`;
  return headers;
}

async function authRequest(path, body, authenticated = false) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: authHeaders(authenticated),
    body: JSON.stringify(body),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(data.message || 'The request could not be completed.');
    error.status = response.status;
    error.errors = data.errors || {};
    throw error;
  }
  return data;
}

function showAuthFeedback(form, message, isError = true, fieldErrors = {}) {
  const container = form.querySelector('[role="alert"], [role="status"]')
    || document.querySelector('[role="alert"], [role="status"]');
  let feedback = container;
  if (!feedback) {
    feedback = document.createElement('div');
    feedback.setAttribute('role', isError ? 'alert' : 'status');
    feedback.className = 'auth-api-feedback';
    form.prepend(feedback);
  }
  feedback.textContent = message;
  feedback.setAttribute('role', isError ? 'alert' : 'status');
  feedback.setAttribute('aria-live', 'polite');

  if (Object.keys(fieldErrors).length) {
    const list = document.createElement('ul');
    Object.values(fieldErrors).flat().forEach((error) => {
      const item = document.createElement('li');
      item.textContent = error;
      list.append(item);
    });
    feedback.append(list);
  }
}

function formValues(form) {
  return Object.fromEntries(new FormData(form).entries());
}

function dashboardUrl(user) {
  const role = user?.role;
  const fallback = role === 'admin' ? '/admin/dashboard'
    : role === 'employer' ? '/employer/dashboard' : '/candidate/dashboard';
  const requested = new URLSearchParams(window.location.search).get('redirect');
  if (!requested) return fallback;
  try {
    const target = new URL(requested, window.location.origin);
    return target.origin === window.location.origin ? `${target.pathname}${target.search}${target.hash}` : fallback;
  } catch {
    return fallback;
  }
}

function saveAuth(data) {
  localStorage.setItem('auth_token', data.token);
  localStorage.setItem('user', JSON.stringify(data.user));
  if (!data.user?.role) {
    window.location.assign(`${window.location.origin}/select-role.html?token=${encodeURIComponent(data.token)}`);
    return;
  }
  window.location.assign(dashboardUrl(data.user));
}

function formsForPath(path) {
  return [...document.querySelectorAll('form[action]')].filter((form) => {
    try {
      return new URL(form.action, window.location.href).pathname.replace(/\/$/, '') === path;
    } catch {
      return false;
    }
  });
}

function bindAuthForm(action, endpoint, onSuccess) {
  formsForPath(action).forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      try {
        onSuccess(await authRequest(endpoint, formValues(form)));
      } catch (error) {
        const message = error.status === 401
          ? 'Invalid email or password'
          : Object.values(error.errors || {}).flat().join(' ') || error.message;
        showAuthFeedback(form, message, true, error.status === 422 ? error.errors : {});
      }
    });
  });
}

bindAuthForm('/register', '/register', saveAuth);
bindAuthForm('/login', '/login', saveAuth);
bindAuthForm('/forgot-password', '/forgot-password', (data) => {
  const form = formsForPath('/forgot-password')[0];
  if (form) showAuthFeedback(form, data.message, false);
});

function addGoogleSignInButton(form) {
  if (form.dataset.googleButtonAdded) return;
  form.dataset.googleButtonAdded = 'true';
  const wrapper = document.createElement('div');
  wrapper.style.cssText = 'margin-top:1rem;display:grid;gap:.75rem';
  const divider = document.createElement('p');
  divider.textContent = 'or continue with';
  divider.style.cssText = 'margin:0;text-align:center;color:#64748b;font-size:.875rem';
  const link = document.createElement('a');
  link.href = `${API_BASE_URL}/auth/google`;
  link.setAttribute('aria-label', 'Continue with Google');
  link.style.cssText = 'display:flex;min-height:3rem;align-items:center;justify-content:center;gap:.75rem;border:1px solid #cbd5e1;border-radius:.75rem;background:white;padding:.75rem 1rem;color:#0f172a;font-weight:700;text-decoration:none';
  const mark = document.createElement('span');
  mark.textContent = 'G';
  mark.style.cssText = 'font-size:1.2rem;font-weight:800;color:#4285f4';
  const label = document.createElement('span');
  label.textContent = 'Continue with Google';
  link.append(mark, label);
  wrapper.append(divider, link);
  form.insertAdjacentElement('afterend', wrapper);
}

[...formsForPath('/login'), ...formsForPath('/register')].forEach(addGoogleSignInButton);

const googleError = new URLSearchParams(window.location.search).get('error');
if (googleError) {
  const form = formsForPath('/login')[0] || formsForPath('/register')[0];
  if (form) showAuthFeedback(form, 'Google sign-in could not be completed. Please try again or use email and password.');
  window.history.replaceState({}, document.title, window.location.pathname);
}

formsForPath('/reset-password').forEach((form) => {
  const params = new URLSearchParams(window.location.search);
  const tokenInput = form.querySelector('[name="token"]');
  const emailInput = form.querySelector('[name="email"]');
  if (tokenInput && params.has('token')) tokenInput.value = params.get('token');
  if (emailInput && params.has('email') && !emailInput.value) emailInput.value = params.get('email');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const data = await authRequest('/reset-password', formValues(form));
      showAuthFeedback(form, data.message, false);
    } catch (error) {
      showAuthFeedback(form, Object.values(error.errors || {}).flat().join(' ') || error.message, true, error.errors);
    }
  });
});

[
  ...document.querySelectorAll('[data-logout], a[href="/logout"]'),
].forEach((element) => {
  element.addEventListener('click', async (event) => {
    event.preventDefault();
    const token = localStorage.getItem('auth_token');
    try {
      if (token) {
        await authRequest('/logout', {}, true);
      } else {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        await fetch(`${window.location.origin}/logout`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json',
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
          },
        });
      }
    } catch {
      // Local logout still completes if the token is expired or the API is unavailable.
    } finally {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
      window.location.assign('/login');
    }
  });
});

function requireAuth() {
  const page = window.location.pathname.toLowerCase();
  if (/\/(login|register|forgot-password|reset-password)(\/|$)/.test(page)) return true;
  if (localStorage.getItem('auth_token')) return true;
  const redirect = encodeURIComponent(`${window.location.pathname}${window.location.search}${window.location.hash}`);
  window.location.assign(`/login?redirect=${redirect}`);
  return false;
}

window.requireAuth = requireAuth;

// Verify the signed-in user on protected Laravel pages so roleless Google accounts
// always complete role selection before reaching a dashboard.
if (/^\/(candidate|employer|admin)(\/|$)/i.test(window.location.pathname)) {
  const token = localStorage.getItem('auth_token');
  if (token) {
    fetch(`${window.location.origin}/api/user`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
    }).then(async (response) => {
      if (!response.ok) throw new Error('Authentication expired');
      const data = await response.json();
      const user = data.user || data;
      localStorage.setItem('user', JSON.stringify(user));
      if (!user.role) {
        window.location.assign(`${window.location.origin}/select-role.html?token=${encodeURIComponent(token)}`);
      }
    }).catch(() => {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
      window.location.assign('/login');
    });
  }
}
