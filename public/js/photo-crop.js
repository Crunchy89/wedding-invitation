/**
 * Crop before upload for invite couple photos.
 * Inputs: data-crop="1" data-crop-aspect="3/4|1" data-crop-shape="oval|circle"
 * Optional: data-preview="#selector"
 */
(() => {
  const modal = document.getElementById('photoCropModal');
  if (!modal || typeof Cropper === 'undefined') return;

  const imgEl = document.getElementById('photoCropImage');
  const titleEl = document.getElementById('photoCropTitle');
  const hintEl = document.getElementById('photoCropHint');
  const stageEl = modal.querySelector('.photo-crop-stage');
  const applyBtn = document.getElementById('photoCropApply');
  const cancelBtns = modal.querySelectorAll('[data-close-photo-crop]');

  let cropper = null;
  let objectUrl = null;
  let activeInput = null;
  let previewTarget = null;
  let previewObjectUrl = null;

  const parseAspect = (raw) => {
    if (!raw) return 1;
    if (raw.includes('/')) {
      const [a, b] = raw.split('/').map(Number);
      return a > 0 && b > 0 ? a / b : 1;
    }
    const n = Number(raw);
    return n > 0 ? n : 1;
  };

  const destroyCropper = () => {
    if (cropper) {
      cropper.destroy();
      cropper = null;
    }
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }
    if (imgEl) {
      imgEl.removeAttribute('src');
    }
  };

  const closeModal = () => {
    destroyCropper();
    modal.hidden = true;
    document.body.classList.remove('admin-modal-lock');
    if (stageEl) {
      stageEl.classList.remove('is-circle', 'is-oval');
    }
    activeInput = null;
    previewTarget = null;
  };

  const openModal = ({ file, input, aspect, shape, title, hint }) => {
    destroyCropper();
    activeInput = input;
    const sel = input.getAttribute('data-preview');
    previewTarget = sel ? document.querySelector(sel) : null;

    if (titleEl) titleEl.textContent = title || 'Sesuaikan foto';
    if (hintEl) {
      hintEl.textContent = hint || 'Geser dan perbesar agar wajah pas di bingkai undangan.';
    }
    if (stageEl) {
      stageEl.classList.toggle('is-circle', shape === 'circle');
      stageEl.classList.toggle('is-oval', shape === 'oval');
    }

    objectUrl = URL.createObjectURL(file);
    imgEl.src = objectUrl;
    modal.hidden = false;
    document.body.classList.add('admin-modal-lock');

    imgEl.onload = () => {
      cropper = new Cropper(imgEl, {
        aspectRatio: aspect,
        viewMode: 1,
        dragMode: 'move',
        autoCropArea: 0.92,
        responsive: true,
        background: false,
        guides: false,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
      });
    };
  };

  const applyCrop = () => {
    if (!cropper || !activeInput) return;

    const canvas = cropper.getCroppedCanvas({
      maxWidth: 1600,
      maxHeight: 1600,
      imageSmoothingEnabled: true,
      imageSmoothingQuality: 'high',
    });
    if (!canvas) return;

    const baseName = (activeInput.files && activeInput.files[0] && activeInput.files[0].name)
      ? String(activeInput.files[0].name).replace(/\.[^.]+$/, '')
      : 'photo';
    const fileName = baseName + '-crop.jpg';

    canvas.toBlob((blob) => {
      if (!blob) {
        closeModal();
        return;
      }

      const cropped = new File([blob], fileName, { type: 'image/jpeg', lastModified: Date.now() });
      const dt = new DataTransfer();
      dt.items.add(cropped);
      // Mark before replacing files — some browsers re-fire "change"
      activeInput.dataset.cropDone = '1';
      activeInput.files = dt.files;

      if (previewTarget) {
        if (previewObjectUrl) {
          URL.revokeObjectURL(previewObjectUrl);
        }
        previewObjectUrl = URL.createObjectURL(cropped);
        previewTarget.src = previewObjectUrl;
        previewTarget.hidden = false;
        previewTarget.classList.remove('is-empty');
        previewTarget.style.display = 'block';
      }

      closeModal();
    }, 'image/jpeg', 0.9);
  };

  cancelBtns.forEach((btn) => btn.addEventListener('click', () => {
    // Clear selection if user cancels before applying
    if (activeInput) {
      activeInput.value = '';
      delete activeInput.dataset.cropDone;
    }
    closeModal();
  }));

  if (applyBtn) {
    applyBtn.addEventListener('click', applyCrop);
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && !modal.hidden) {
      if (activeInput) {
        activeInput.value = '';
        delete activeInput.dataset.cropDone;
      }
      closeModal();
    }
  });

  const metaFor = (input) => {
    const role = (input.getAttribute('data-crop-role') || '').toLowerCase();
    const aspectRaw = input.getAttribute('data-crop-aspect') || (role === 'couple' ? '3/4' : '1');
    const shape = (input.getAttribute('data-crop-shape') || (role === 'couple' ? 'oval' : 'circle')).toLowerCase();
    const titles = {
      couple: 'Potong foto pasangan',
      groom: 'Potong foto mempelai pria',
      bride: 'Potong foto mempelai wanita',
    };
    const hints = {
      couple: 'Bingkai oval 3:4 seperti di undangan. Posiskan wajah di tengah.',
      groom: 'Bingkai bulat seperti foto pria di undangan.',
      bride: 'Bingkai bulat seperti foto wanita di undangan.',
    };
    return {
      aspect: parseAspect(aspectRaw),
      shape,
      title: titles[role] || 'Sesuaikan foto',
      hint: hints[role] || 'Geser dan perbesar agar wajah pas di bingkai.',
    };
  };

  document.querySelectorAll('input[type="file"][data-crop="1"]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file || !String(file.type || '').startsWith('image/')) {
        return;
      }
      // Skip if we just wrote a cropped file back into the input
      if (input.dataset.cropDone === '1') {
        delete input.dataset.cropDone;
        return;
      }
      const meta = metaFor(input);
      openModal({ file, input, ...meta });
    });
  });
})();
