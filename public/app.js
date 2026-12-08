'use strict';
document.addEventListener('click', event => {
  const show = event.target.closest('[data-show]');
  if (show) {
    const el = document.getElementById(show.dataset.show);
    if (!el) return;
    el.hidden = false;
    if (show.hasAttribute('data-hide-self')) show.hidden = true;
    const menu = show.closest('details');
    if (menu) menu.open = false;
    el.querySelector('input, textarea')?.focus();
    return;
  }
  const hide = event.target.closest('[data-hide]');
  if (hide) {
    const el = hide.closest('.inline-fields, .reveal, .edit-project');
    if (el) {
      el.hidden = true;
      document.querySelectorAll('[data-show][data-hide-self]').forEach(btn => {
        if (btn.dataset.show === el.id) btn.hidden = false;
      });
    }
    return;
  }
  const confirm = event.target.closest('[data-confirm]');
  if (confirm && !window.confirm(confirm.dataset.confirm)) event.preventDefault();
  const close = event.target.closest('[data-close]');
  if (close) close.closest('.toast')?.remove();
  document.querySelectorAll('details.menu[open]').forEach(menu => {
    if (!menu.contains(event.target)) menu.open = false;
  });
});
