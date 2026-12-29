(() => {
  const api = `${window.location.origin}/api`;
  const token = localStorage.getItem('auth_token');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const headers = (json = false) => ({
    Accept: 'application/json',
    ...(json ? { 'Content-Type': 'application/json' } : {}),
    ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
  });
  const status = document.querySelector('#siteMediaMessage');
  const preview = document.querySelector('#siteMediaPreviews');
  const table = document.querySelector('#interactionRows');
  const feedback = (message, error = false) => {
    if (!status) return;
    status.textContent = message;
    status.className = `mt-3 text-sm ${error ? 'text-rose-700' : 'text-emerald-700'}`;
  };

  async function loadMedia() {
    const response = await fetch(`${api}/site-media`, { headers: headers(), credentials: 'same-origin' });
    if (!response.ok) throw new Error('Could not load the current site images.');
    const data = await response.json();
    preview.replaceChildren();
    for (const [slot, label] of Object.entries(data.slots || {})) {
      const image = data.media?.[slot];
      const card = document.createElement('div');
      card.className = 'rounded-xl border border-slate-200 bg-slate-50 p-3';
      const title = document.createElement('p');
      title.className = 'text-sm font-bold text-slate-800';
      title.textContent = label;
      card.append(title);
      if (image?.url) {
        const img = document.createElement('img');
        img.src = image.url;
        img.alt = `${label} current image`;
        img.className = 'mt-2 h-24 w-full rounded-lg object-cover';
        card.append(img);
      } else {
        const empty = document.createElement('p');
        empty.className = 'mt-2 text-xs text-slate-500';
        empty.textContent = 'Using the built-in creative artwork.';
        card.append(empty);
      }
      preview.append(card);
    }
  }

  async function loadActivity() {
    const role = document.querySelector('#interactionRole')?.value || 'all';
    const response = await fetch(`${api}/admin/activity?role=${encodeURIComponent(role)}`, {
      headers: headers(), credentials: 'same-origin',
    });
    if (!response.ok) throw new Error('Could not load account activity.');
    const data = await response.json();
    const rows = [
      ...(data.events?.data || []).map((event) => ({
        time: event.created_at, person: event.actor?.name || 'Account', email: event.actor?.email || '',
        role: event.actor?.role || '', action: event.action.replaceAll('_', ' '), kind: 'Activity',
      })),
      ...(data.logins?.data || []).map((event) => ({
        time: event.attempted_at, person: event.user?.name || 'Unmatched account',
        email: event.user?.email || event.email_address || '', role: event.user?.role || '',
        action: event.successful ? 'signed in' : 'failed sign in', kind: 'Sign in',
      })),
      ...(data.views?.data || []).map((event) => ({
        time: event.accessed_at, person: event.actor?.name || 'Account', email: event.actor?.email || '',
        role: event.actor?.role || '', action: event.purpose || 'viewed a restricted record', kind: 'Record access',
      })),
      ...(data.inquiries?.data || []).map((event) => ({
        time: event.created_at, person: event.company_name, email: event.email, role: 'employer',
        action: `workforce inquiry: ${event.position} · ${event.destination_country}`, kind: 'Employer inquiry',
      })),
    ].sort((left, right) => new Date(right.time) - new Date(left.time));
    table.replaceChildren();
    for (const item of rows) {
      const row = document.createElement('tr');
      row.className = 'border-t border-slate-100';
      for (const value of [new Date(item.time).toLocaleString(), item.person, item.email, item.role, item.action]) {
        const cell = document.createElement('td');
        cell.className = 'px-4 py-3 text-sm text-slate-700';
        cell.textContent = value || '—';
        row.append(cell);
      }
      table.append(row);
    }
    if (!rows.length) {
      const row = document.createElement('tr');
      const cell = document.createElement('td');
      cell.colSpan = 5;
      cell.className = 'px-4 py-8 text-center text-sm text-slate-500';
      cell.textContent = 'No recorded interactions yet.';
      row.append(cell);
      table.append(row);
    }
  }

  document.querySelectorAll('[data-site-media-upload]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const slot = form.dataset.siteMediaUpload;
      const file = form.querySelector('input[type="file"]')?.files?.[0];
      if (!file) return feedback('Choose an image first.', true);
      const body = new FormData();
      body.append('image', file);
      feedback('Uploading…');
      try {
        const response = await fetch(`${api}/admin/site-media/${encodeURIComponent(slot)}`, {
          method: 'POST', headers: headers(), credentials: 'same-origin', body,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Image upload failed.');
        feedback(`${data.media.label} updated.`);
        form.reset();
        await loadMedia();
      } catch (error) {
        feedback(error.message, true);
      }
    });
  });

  document.querySelector('#interactionRole')?.addEventListener('change', () => {
    loadActivity().catch((error) => feedback(error.message, true));
  });
  Promise.all([loadMedia(), loadActivity()]).catch((error) => feedback(error.message, true));
})();
