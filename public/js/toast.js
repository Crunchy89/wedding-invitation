(() => {
  const stackId = 'toast-stack';

  function ensureStack() {
    let stack = document.getElementById(stackId);
    if (stack) return stack;
    stack = document.createElement('div');
    stack.id = stackId;
    stack.className = 'toast-stack';
    stack.setAttribute('aria-live', 'polite');
    stack.setAttribute('aria-relevant', 'additions');
    document.body.appendChild(stack);
    return stack;
  }

  function dismiss(el) {
    if (!el || el.classList.contains('is-out')) return;
    el.classList.remove('is-in');
    el.classList.add('is-out');
    window.setTimeout(() => el.remove(), 250);
  }

  function show(message, type = 'success', duration = 4200) {
    if (!message) return;

    const stack = ensureStack();
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const dot = document.createElement('span');
    dot.className = 'toast-dot';
    dot.setAttribute('aria-hidden', 'true');

    const body = document.createElement('div');
    body.className = 'toast-body';
    if (Array.isArray(message)) {
      const list = document.createElement('ul');
      message.forEach((item) => {
        const li = document.createElement('li');
        li.textContent = String(item);
        list.appendChild(li);
      });
      body.appendChild(list);
    } else {
      body.textContent = String(message);
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Tutup');
    close.textContent = '×';
    close.addEventListener('click', () => dismiss(toast));

    toast.append(dot, body, close);
    stack.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('is-in'));

    if (duration > 0) {
      window.setTimeout(() => dismiss(toast), duration);
    }

    return toast;
  }

  window.Toast = { show, dismiss };

  function bootFromFlash() {
    const items = Array.isArray(window.__FLASH_TOASTS) ? window.__FLASH_TOASTS : [];
    items.forEach((item, index) => {
      window.setTimeout(() => {
        show(item.message, item.type || 'info', item.duration ?? 4200);
      }, index * 120);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootFromFlash);
  } else {
    bootFromFlash();
  }
})();
