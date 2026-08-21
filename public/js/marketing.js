(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Scroll reveals + stagger within grids
  const reveals = document.querySelectorAll('.reveal');
  if (reduce || !('IntersectionObserver' in window)) {
    reveals.forEach((el) => el.classList.add('visible'));
  } else {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('visible');
        io.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    reveals.forEach((el) => {
      if (!el.style.getPropertyValue('--reveal-delay')) {
        const siblings = el.parentElement
          ? [...el.parentElement.children].filter((c) => c.classList.contains('reveal'))
          : [];
        const idx = siblings.indexOf(el);
        if (idx > 0) {
          el.style.setProperty('--reveal-delay', `${Math.min(idx * 90, 360)}ms`);
        }
      }
      io.observe(el);
    });
  }

  // Smooth in-page anchors
  document.querySelectorAll('a[href^="#"]').forEach((a) => {
    a.addEventListener('click', (e) => {
      const id = a.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    });
  });

  // Reviews carousel (arrows + dots + swipe)
  document.querySelectorAll('[data-review-carousel]').forEach((root) => {
    const viewport = root.querySelector('[data-review-viewport]');
    const track = root.querySelector('[data-review-track]');
    const prevBtn = root.querySelector('[data-review-prev]');
    const nextBtn = root.querySelector('[data-review-next]');
    const dotsWrap = root.querySelector('[data-review-dots]');
    const slides = [...root.querySelectorAll('.review-slide')];
    if (!viewport || !track || slides.length === 0) return;

    let index = 0;
    let perView = 1;
    let pageCount = 1;
    let dragStartX = 0;
    let dragDelta = 0;
    let dragging = false;

    const calcPerView = () => {
      if (window.matchMedia('(min-width: 1024px)').matches) return 3;
      if (window.matchMedia('(min-width: 768px)').matches) return 2;
      return 1;
    };

    const maxIndex = () => Math.max(0, slides.length - perView);

    const renderDots = () => {
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      pageCount = maxIndex() + 1;
      for (let i = 0; i < pageCount; i += 1) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'review-dot' + (i === index ? ' is-active' : '');
        btn.setAttribute('aria-label', `Ke ulasan ${i + 1}`);
        btn.addEventListener('click', () => goTo(i));
        dotsWrap.appendChild(btn);
      }
    };

    const apply = (animate = true) => {
      index = Math.max(0, Math.min(index, maxIndex()));
      if (!animate || reduce) {
        track.style.transition = 'none';
      } else {
        track.style.transition = '';
      }
      const offset = index * (100 / perView);
      track.style.transform = `translate3d(-${offset}%, 0, 0)`;
      if (prevBtn) prevBtn.disabled = index <= 0;
      if (nextBtn) nextBtn.disabled = index >= maxIndex();
      if (dotsWrap) {
        [...dotsWrap.children].forEach((dot, i) => {
          dot.classList.toggle('is-active', i === index);
        });
      }
    };

    const goTo = (i) => {
      index = i;
      apply(true);
    };

    const onResize = () => {
      perView = calcPerView();
      renderDots();
      apply(false);
    };

    prevBtn?.addEventListener('click', () => goTo(index - 1));
    nextBtn?.addEventListener('click', () => goTo(index + 1));

    const onPointerDown = (e) => {
      dragging = true;
      dragStartX = e.clientX ?? e.touches?.[0]?.clientX ?? 0;
      dragDelta = 0;
      viewport.classList.add('is-dragging');
      track.style.transition = 'none';
    };

    const onPointerMove = (e) => {
      if (!dragging) return;
      const x = e.clientX ?? e.touches?.[0]?.clientX ?? 0;
      dragDelta = x - dragStartX;
      const base = -(index * (100 / perView));
      const pct = (dragDelta / viewport.clientWidth) * 100;
      track.style.transform = `translate3d(${base + pct}%, 0, 0)`;
    };

    const onPointerUp = () => {
      if (!dragging) return;
      dragging = false;
      viewport.classList.remove('is-dragging');
      const threshold = viewport.clientWidth * 0.18;
      if (dragDelta > threshold) goTo(index - 1);
      else if (dragDelta < -threshold) goTo(index + 1);
      else apply(true);
      dragDelta = 0;
    };

    viewport.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);
    viewport.addEventListener('touchstart', onPointerDown, { passive: true });
    window.addEventListener('touchmove', onPointerMove, { passive: true });
    window.addEventListener('touchend', onPointerUp);

    window.addEventListener('resize', onResize);
    onResize();
  });
})();
