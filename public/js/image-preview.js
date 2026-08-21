/**
 * Live image preview for file inputs with data-preview="#selector"
 */
(() => {
  const bind = (input) => {
    const sel = input.getAttribute('data-preview');
    if (!sel) return;
    const target = document.querySelector(sel);
    if (!target) return;

    let objectUrl = null;
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (objectUrl) {
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
      }
      if (!file || !String(file.type || '').startsWith('image/')) {
        return;
      }
      objectUrl = URL.createObjectURL(file);
      target.src = objectUrl;
      target.hidden = false;
      target.classList.remove('is-empty');
      target.style.display = 'block';
    });
  };

  document.querySelectorAll('input[type="file"][data-preview]:not([data-crop="1"])').forEach(bind);
})();
