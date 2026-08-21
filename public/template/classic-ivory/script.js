(() => {
  const phone = document.getElementById('invitePhone');
  const scroller = document.getElementById('invitePhoneScroll') || phone || document.documentElement;
  const cover = document.getElementById('inviteCover');
  const shell = document.getElementById('inviteShell');
  const dock = document.getElementById('inviteDock');
  const openBtn = document.getElementById('openCover');
  const music = document.getElementById('inviteMusic');
  const musicBtn = document.getElementById('toggleMusic');
  const scrollBtn = document.getElementById('toggleAutoScroll');

  let musicOn = false;
  let autoScrollOn = false;
  let scrollTimer = null;
  let userPausedScroll = false;

  const setMusicUi = (on) => {
    musicOn = on;
    if (!musicBtn) return;
    musicBtn.classList.toggle('is-active', on);
    musicBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    const icon = musicBtn.querySelector('.icon-music');
    if (icon) icon.textContent = on ? 'music_note' : 'music_off';
  };

  const playMusic = async () => {
    if (!music) return;
    try {
      music.volume = 0.55;
      await music.play();
      setMusicUi(true);
    } catch (_) {
      setMusicUi(false);
    }
  };

  const pauseMusic = () => {
    if (!music) return;
    music.pause();
    setMusicUi(false);
  };

  const setScrollUi = (on) => {
    autoScrollOn = on;
    if (!scrollBtn) return;
    scrollBtn.classList.toggle('is-active', on);
    scrollBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    document.body.classList.toggle('is-autoscroll', on);
  };

  const stopAutoScroll = () => {
    if (scrollTimer) {
      window.clearInterval(scrollTimer);
      scrollTimer = null;
    }
    setScrollUi(false);
  };

  const startAutoScroll = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }
    userPausedScroll = false;
    stopAutoScroll();
    setScrollUi(true);
    scrollTimer = window.setInterval(() => {
      if (!autoScrollOn || userPausedScroll) return;
      const max = scroller.scrollHeight - scroller.clientHeight;
      if (scroller.scrollTop >= max - 2) {
        stopAutoScroll();
        return;
      }
      scroller.scrollTop += 1;
    }, 28);
  };

  const scrollToHash = (hash) => {
    if (!hash || hash === '#') return;
    const target = document.querySelector(hash);
    if (!target) return;
    const top = target.getBoundingClientRect().top
      - scroller.getBoundingClientRect().top
      + scroller.scrollTop
      - 8;
    scroller.scrollTo({ top, behavior: 'smooth' });
  };

  const unlock = () => {
    if (!cover || !shell) return;
    cover.classList.add('is-opening');
    shell.hidden = false;
    shell.classList.add('is-visible');
    if (dock) dock.hidden = false;
    document.body.classList.remove('is-locked');
    playMusic();
    window.setTimeout(() => {
      cover.remove();
      scroller.scrollTo({ top: 0, behavior: 'smooth' });
      if (window.location.hash) {
        window.setTimeout(() => scrollToHash(window.location.hash), 200);
      }
      window.setTimeout(() => {
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
          startAutoScroll();
        }
      }, 1200);
    }, 720);
  };

  if (openBtn) {
    openBtn.addEventListener('click', unlock);
  }

  // Alternate layouts (ivory/dusk/sakura/midnight) have no cover — unlock immediately.
  if (!cover) {
    document.body.classList.remove('is-locked');
    if (shell) {
      shell.hidden = false;
      shell.classList.add('is-visible');
    }
    if (dock) dock.hidden = false;
  } else if (window.location.hash && shell) {
    unlock();
  }

  if (musicBtn) {
    musicBtn.addEventListener('click', () => {
      if (musicOn) pauseMusic();
      else playMusic();
    });
  }

  if (scrollBtn) {
    scrollBtn.addEventListener('click', () => {
      if (autoScrollOn) stopAutoScroll();
      else startAutoScroll();
    });
  }

  let touchPause;
  const pauseScrollBriefly = () => {
    if (!autoScrollOn) return;
    userPausedScroll = true;
    window.clearTimeout(touchPause);
    touchPause = window.setTimeout(() => {
      userPausedScroll = false;
    }, 1800);
  };
  ['wheel', 'touchstart', 'pointerdown'].forEach((evt) => {
    scroller.addEventListener(evt, pauseScrollBriefly, { passive: true });
  });

  const countdown = document.querySelector('.countdown');
  if (countdown) {
    const target = new Date(countdown.dataset.date).getTime();
    const days = countdown.querySelector('[data-days]');
    const hours = countdown.querySelector('[data-hours]');
    const mins = countdown.querySelector('[data-mins]');
    const secs = countdown.querySelector('[data-secs]');

    const tick = () => {
      const diff = Math.max(0, target - Date.now());
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      days.textContent = String(d);
      hours.textContent = String(h).padStart(2, '0');
      mins.textContent = String(m).padStart(2, '0');
      secs.textContent = String(s).padStart(2, '0');
    };
    tick();
    setInterval(tick, 1000);
  }

  const reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          io.unobserve(entry.target);
        }
      });
    }, { root: scroller === document.documentElement ? null : scroller, threshold: 0.12 });
    reveals.forEach((el) => io.observe(el));
  } else {
    reveals.forEach((el) => el.classList.add('visible'));
  }

  const revealBanks = document.getElementById('revealBanks');
  const bankList = document.getElementById('bankList');
  if (revealBanks && bankList) {
    revealBanks.addEventListener('click', () => {
      bankList.classList.remove('is-hidden');
      revealBanks.hidden = true;
      bankList.querySelectorAll('.reveal').forEach((el) => el.classList.add('visible'));
    });
  }

  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const value = btn.getAttribute('data-copy') || '';
      try {
        await navigator.clipboard.writeText(value);
        const prev = btn.textContent;
        btn.textContent = 'Tersalin';
        window.setTimeout(() => { btn.textContent = prev; }, 1600);
      } catch (_) {
        btn.textContent = 'Gagal salin';
      }
    });
  });

  if (dock) {
    dock.querySelectorAll('a[href^="#"]').forEach((a) => {
      a.addEventListener('click', (e) => {
        e.preventDefault();
        scrollToHash(a.getAttribute('href'));
      });
    });
  }

  if (dock && 'IntersectionObserver' in window) {
    const sections = [
      ['#top', 'home'],
      ['#couple', 'couple'],
      ['#events', 'events'],
      ['#rsvp', 'rsvp'],
      ['#gift', 'gift'],
      ['#story', 'story'],
    ];
    const map = new Map();
    sections.forEach(([sel, key]) => {
      const el = document.querySelector(sel);
      if (el) map.set(el, key);
    });
    const dio = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const key = map.get(entry.target);
        if (!key) return;
        dock.querySelectorAll('.dock-item[data-dock]').forEach((item) => {
          item.classList.toggle('is-current', item.getAttribute('data-dock') === key);
        });
      });
    }, {
      root: scroller === document.documentElement ? null : scroller,
      rootMargin: '-40% 0px -45% 0px',
      threshold: 0.01,
    });
    map.forEach((_, el) => dio.observe(el));
  }

  const wishCarousel = document.querySelector('[data-wish-carousel]');
  if (wishCarousel) {
    const track = wishCarousel.querySelector('.wish-carousel-track');
    const slides = [...wishCarousel.querySelectorAll('.wish-slide')];
    const dotsWrap = wishCarousel.querySelector('[data-wish-dots]');
    const prevBtn = wishCarousel.querySelector('[data-wish-prev]');
    const nextBtn = wishCarousel.querySelector('[data-wish-next]');
    let index = 0;

    const goTo = (i, smooth = true) => {
      if (!track || !slides.length) return;
      index = Math.max(0, Math.min(slides.length - 1, i));
      track.scrollTo({ left: slides[index].offsetLeft, behavior: smooth ? 'smooth' : 'auto' });
      syncUi();
    };

    const syncUi = () => {
      if (dotsWrap) {
        dotsWrap.querySelectorAll('.wish-dot').forEach((dot, i) => {
          const on = i === index;
          dot.classList.toggle('is-active', on);
          dot.setAttribute('aria-selected', on ? 'true' : 'false');
        });
      }
      if (prevBtn) prevBtn.disabled = index <= 0;
      if (nextBtn) nextBtn.disabled = index >= slides.length - 1;
    };

    const nearestIndex = () => {
      if (!track || !slides.length) return 0;
      const left = track.scrollLeft;
      let best = 0;
      let dist = Infinity;
      slides.forEach((slide, i) => {
        const d = Math.abs(slide.offsetLeft - left);
        if (d < dist) {
          dist = d;
          best = i;
        }
      });
      return best;
    };

    if (dotsWrap && slides.length > 1) {
      slides.forEach((_, i) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'wish-dot' + (i === 0 ? ' is-active' : '');
        dot.setAttribute('role', 'tab');
        dot.setAttribute('aria-label', 'Ucapan ' + (i + 1));
        dot.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
        dot.addEventListener('click', () => goTo(i));
        dotsWrap.appendChild(dot);
      });
    }

    if (prevBtn) prevBtn.addEventListener('click', () => goTo(index - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => goTo(index + 1));

    if (track) {
      let scrollEnd;
      track.addEventListener('scroll', () => {
        window.clearTimeout(scrollEnd);
        scrollEnd = window.setTimeout(() => {
          index = nearestIndex();
          syncUi();
        }, 60);
      }, { passive: true });

      track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
          e.preventDefault();
          goTo(index - 1);
        } else if (e.key === 'ArrowRight') {
          e.preventDefault();
          goTo(index + 1);
        }
      });

      // Mouse drag; touch uses native scroll-snap swipe
      let drag = null;
      const onPointerDown = (e) => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        drag = {
          id: e.pointerId,
          startX: e.clientX,
          startScroll: track.scrollLeft,
          moved: false,
        };
        track.setPointerCapture(e.pointerId);
        track.style.scrollBehavior = 'auto';
        track.style.scrollSnapType = 'none';
      };
      const onPointerMove = (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.startX;
        if (Math.abs(dx) > 4) drag.moved = true;
        track.scrollLeft = drag.startScroll - dx;
      };
      const onPointerUp = (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.startX;
        const moved = drag.moved;
        track.style.scrollBehavior = '';
        track.style.scrollSnapType = '';
        drag = null;
        if (Math.abs(dx) > 48) {
          goTo(index + (dx < 0 ? 1 : -1));
        } else {
          goTo(nearestIndex());
        }
        if (moved) {
          const blockClick = (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            track.removeEventListener('click', blockClick, true);
          };
          track.addEventListener('click', blockClick, true);
        }
      };
      track.addEventListener('pointerdown', onPointerDown);
      track.addEventListener('pointermove', onPointerMove);
      track.addEventListener('pointerup', onPointerUp);
      track.addEventListener('pointercancel', onPointerUp);
    }

    syncUi();
  }
})();
