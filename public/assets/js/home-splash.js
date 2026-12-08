(() => {
  'use strict';

  const splash = document.querySelector('[data-home-splash]');
  const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
  const navigation = performance.getEntriesByType('navigation')[0];
  if (preference.matches || location.hash || window.scrollY > 8 || navigation?.type === 'back_forward'
    || typeof splash?.showModal !== 'function' || document.activeElement !== document.body) return;

  try {
    splash.showModal();
  } catch {
    return;
  }

  const root = document.documentElement;
  root.classList.add('home-splash-open');
  const finish = () => splash.close('complete');
  const onPreference = event => {
    if (event.matches && splash.open) finish();
  };
  const timeout = window.setTimeout(finish, 2900);
  preference.addEventListener('change', onPreference);
  splash.addEventListener('animationend', event => {
    if (event.target === splash && splash.open) finish();
  });
  splash.addEventListener('cancel', event => {
    event.preventDefault();
    splash.close('skip');
  });
  splash.addEventListener('close', () => {
    window.clearTimeout(timeout);
    root.classList.remove('home-splash-open');
    preference.removeEventListener('change', onPreference);
    if (splash.returnValue === 'skip') {
      document.getElementById('beranda-utama')?.focus({ preventScroll: true });
    }
  }, { once: true });
})();
