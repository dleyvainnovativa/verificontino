/*
 * Verification Gateway — core front-end helpers.
 * Centralized, reusable, framework-free. Imported by the flow modules.
 */

/** CSRF token from the <meta name="csrf-token"> tag. */
export function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function parse(response) {
  const text = await response.text();
  let body;
  try { body = text ? JSON.parse(text) : null; } catch { body = text; }
  if (!response.ok) {
    const err = new Error((body && body.message) || `Request failed (${response.status})`);
    err.status = response.status;
    err.body = body;
    throw err;
  }
  return body;
}

/** JSON HTTP helpers with CSRF baked in. */
export const http = {
  get: (url) =>
    fetch(url, { headers: { Accept: 'application/json' } }).then(parse),

  post: (url, data) =>
    fetch(url, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
      },
      body: JSON.stringify(data ?? {}),
    }).then(parse),

  put: (url, data) =>
    fetch(url, {
      method: 'PUT',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
      },
      body: JSON.stringify(data ?? {}),
    }).then(parse),

  del: (url) =>
    fetch(url, {
      method: 'DELETE',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
    }).then(parse),

  /** Multipart upload (files + fields). */
  postForm: (url, formData) =>
    fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
      body: formData,
    }).then(parse),
};

/** Serialize a <form> into a plain object. */
export function serialize(form) {
  return Object.fromEntries(new FormData(form).entries());
}

/** Toast notifications. */
export const toast = (() => {
  let container;
  const ensure = () => {
    if (!container) {
      container = document.createElement('div');
      container.className = 'vg-toasts';
      document.body.appendChild(container);
    }
    return container;
  };
  const show = (message, variant = '') => {
    const el = document.createElement('div');
    el.className = 'vg-toast' + (variant ? ` vg-toast--${variant}` : '');
    el.textContent = message;
    ensure().appendChild(el);
    setTimeout(() => el.remove(), 4000);
  };
  return {
    info: (m) => show(m),
    success: (m) => show(m, 'success'),
    error: (m) => show(m, 'error'),
  };
})();

/** Button loading state. */
export const loading = {
  start(button, label = 'Working…') {
    if (!button) return;
    button.dataset.label = button.textContent;
    button.disabled = true;
    button.textContent = label;
  },
  stop(button) {
    if (!button) return;
    button.disabled = false;
    if (button.dataset.label) button.textContent = button.dataset.label;
  },
};

/** Minimal modal from an existing element id (toggle .vg-hidden). */
export const modal = {
  open: (id) => document.getElementById(id)?.classList.remove('vg-hidden'),
  close: (id) => document.getElementById(id)?.classList.add('vg-hidden'),
};
