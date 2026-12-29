(() => {
  const configuredBackend = document.querySelector('meta[name="auth-base-url"]')?.content?.trim();
  const apiUrl = `${(configuredBackend || window.location.origin).replace(/\/+$/, '')}/api/site-media`;
  const labels = {
    'brand-mark': 'KensGlobal brand mark',
    'home-hero': 'Home hero creative mark',
    'home-feature': 'Home creative mark feature',
    'about-hero': 'About hero creative mark',
    'jobs-hero': 'Opportunities hero image',
  };

  fetch(apiUrl, { headers: { Accept: 'application/json' } })
    .then((response) => response.ok ? response.json() : Promise.reject())
    .then(({ media = {} }) => {
      for (const [slot, item] of Object.entries(media)) {
        if (!labels[slot] || !item.url) continue;
        document.querySelectorAll(`[data-site-media-slot="${slot}"]`).forEach((target) => {
          if (target instanceof HTMLIFrameElement) {
            target.src = item.url;
            return;
          }
          const image = document.createElement('img');
          image.src = item.url;
          image.alt = labels[slot];
          image.decoding = 'async';
          image.style.cssText = 'display:block;width:100%;height:100%;object-fit:cover;border-radius:inherit';
          target.replaceChildren(image);
          target.classList.add('has-managed-media');
          if (slot === 'brand-mark') {
            target.style.overflow = 'hidden';
            target.style.padding = '0';
            target.style.color = 'transparent';
          }
        });
      }
      if (document.querySelector('.home-brand-mark.has-managed-media')) {
        const style = document.createElement('style');
        style.textContent = '.home-brand-mark.has-managed-media::after{display:none!important}';
        document.head.append(style);
      }
    })
    .catch(() => {});
})();
