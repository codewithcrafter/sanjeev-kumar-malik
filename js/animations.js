/**
 * animations.js — Lightweight count-up metrics & reduced-motion-safe micro-tilt
 */

export function initAnimations() {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const metricNumbers = document.querySelectorAll('.stat-number, .about-stat-number');

  if (metricNumbers.length > 0 && !prefersReduced) {
    let counted = false;
    const countUp = (el, target, duration = 1500, isFloat = false) => {
      let start = null;
      const step = (ts) => {
        if (!start) start = ts;
        const progress = Math.min((ts - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = isFloat
          ? (eased * target).toFixed(1)
          : Math.floor(eased * target).toLocaleString();
        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          el.textContent = isFloat ? target.toFixed(1) : target.toLocaleString();
        }
      };
      requestAnimationFrame(step);
    };

    const triggerEl = document.getElementById('homeStatsStrip') || document.getElementById('founderProfile') || metricNumbers[0];
    if (triggerEl && 'IntersectionObserver' in window) {
      const obs = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting && !counted) {
            counted = true;
            triggerEl.classList.add('is-counted');
            metricNumbers.forEach((el) => {
              const targetAttr = el.getAttribute('data-target');
              if (targetAttr) {
                countUp(el, parseFloat(targetAttr), 1500, targetAttr.includes('.'));
              }
            });
          }
        });
      }, { threshold: 0.2 });
      obs.observe(triggerEl);
    }
  }

  // Subtle hover tilt on desktop pointer devices when motion is allowed
  if (!prefersReduced && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    document.querySelectorAll('.hero-profile-card, .comparison-sanjeev').forEach((card) => {
      card.addEventListener('mousemove', (e) => {
        const rect = card.getBoundingClientRect();
        const rx = (((e.clientY - rect.top) / rect.height) - 0.5) * -4;
        const ry = (((e.clientX - rect.left) / rect.width) - 0.5) * 4;
        card.style.transform = `perspective(1000px) rotateX(${rx}deg) rotateY(${ry}deg)`;
      });
      card.addEventListener('mouseleave', () => {
        card.style.transform = '';
      });
    });
  }

  initExperienceTimeline(prefersReduced);
  initScrollReveals(prefersReduced);
  initHomepageAnimations(prefersReduced);
  initAboutAnimations(prefersReduced);
  initPageSpecificAnimations(prefersReduced);
}

function initScrollReveals(prefersReduced) {
  if (prefersReduced || !('IntersectionObserver' in window)) return;
  const candidates = document.querySelectorAll(
    '.home-stat-col, .home-service-card, .home-process-card, .home-review-card, .home-hub-card, .bento-principle-card, .tech-matrix-card, .guarantee-card, .ed-vtimeline-card, .ed-quote-block, .pillar-card, .capability-card, .service-hub-card, .blog-card'
  );
  if (candidates.length === 0) return;

  const vh = window.innerHeight || document.documentElement.clientHeight;
  const toObserve = [];
  candidates.forEach((el, idx) => {
    const rect = el.getBoundingClientRect();
    if (rect.top > vh * 0.94) {
      el.style.setProperty('--reveal-delay', `${(idx % 4) * 60}ms`);
      el.classList.add('reveal-on-scroll');
      toObserve.push(el);
    }
  });
  if (toObserve.length === 0) return;

  const obs = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-revealed');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

  toObserve.forEach((el) => obs.observe(el));
}

function initExperienceTimeline(prefersReduced) {
  const timeline = document.getElementById('experienceTimeline');
  const progressEl = document.getElementById('experienceTimelineProgress');
  const trackEl = timeline ? timeline.querySelector('.ed-vtimeline-track') : null;
  if (!timeline || !progressEl || !trackEl) return;

  const items = Array.from(timeline.querySelectorAll('.ed-vtimeline-item'));
  if (items.length === 0) return;

  const positionTrack = () => {
    const firstMarker = items[0].querySelector('.ed-vtimeline-marker');
    const lastMarker = items[items.length - 1].querySelector('.ed-vtimeline-marker');
    if (!firstMarker || !lastMarker) return;
    const tlRect = timeline.getBoundingClientRect();
    const fRect = firstMarker.getBoundingClientRect();
    const lRect = lastMarker.getBoundingClientRect();
    const topPx = (fRect.top - tlRect.top) + (fRect.height / 2);
    const heightPx = Math.max(0, (lRect.top - tlRect.top) + (lRect.height / 2) - topPx);
    trackEl.style.top = `${topPx}px`;
    trackEl.style.height = `${heightPx}px`;
  };

  if (prefersReduced) {
    positionTrack();
    progressEl.style.transform = 'scaleY(1)';
    items.forEach((item) => item.classList.add('is-active'));
    return;
  }

  const updateProgress = () => {
    const vh = window.innerHeight || document.documentElement.clientHeight;
    const triggerY = vh * 0.62;
    const trackRect = trackEl.getBoundingClientRect();
    const total = trackRect.height || 1;
    const progress = Math.max(0, Math.min(1, (triggerY - trackRect.top) / total));

    progressEl.style.transform = `scaleY(${progress.toFixed(4)})`;

    items.forEach((item) => {
      const marker = item.querySelector('.ed-vtimeline-marker');
      if (!marker) return;
      const mRect = marker.getBoundingClientRect();
      const mCenter = mRect.top + (mRect.height / 2);
      item.classList.toggle('is-active', triggerY >= mCenter);
    });
  };

  let rafPending = false;
  let isObservedVisible = false;

  const scheduleUpdate = () => {
    if (rafPending) return;
    rafPending = true;
    requestAnimationFrame(() => {
      rafPending = false;
      updateProgress();
    });
  };

  const onScroll = () => {
    if (isObservedVisible) scheduleUpdate();
  };

  const onResize = () => {
    positionTrack();
    scheduleUpdate();
  };

  if ('IntersectionObserver' in window) {
    const obs = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        isObservedVisible = entry.isIntersecting;
        if (isObservedVisible) scheduleUpdate();
      });
    }, { rootMargin: '220px 0px 220px 0px' });
    obs.observe(timeline);
  } else {
    isObservedVisible = true;
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onResize, { passive: true });

  positionTrack();
  updateProgress();
}

/**
 * Homepage-only section animations (strictly scoped to .home-hero pages).
 */
function initHomepageAnimations(prefersReduced) {
  const hero = document.querySelector('.home-hero');
  if (!hero) return;

  const canvasPalette = {
    c1: '190, 24, 93',
    c2: '147, 51, 234',
    c3: '217, 70, 239'
  };
  hero.style.setProperty('--rose-c1', canvasPalette.c1);
  hero.style.setProperty('--rose-c2', canvasPalette.c2);
  hero.style.setProperty('--rose-c3', canvasPalette.c3);

  const isDesktopPointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // 1. Hero staggered entrance (safe: elements remain visible if JS fails)
  if (!prefersReduced) {
    hero.classList.add('home-hero--anim');
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        hero.classList.add('home-hero--entered');
      });
    });
  }

  // 3. Services cards: subtle desktop 3D tilt + cursor-following spotlight
  if (!prefersReduced && isDesktopPointer) {
    document.querySelectorAll('.home-service-card').forEach((card) => {
      let cardRaf = null;
      let lastE = null;
      card.addEventListener('pointermove', (e) => {
        lastE = e;
        if (!cardRaf) {
          cardRaf = requestAnimationFrame(() => {
            cardRaf = null;
            if (!lastE) return;
            const r = card.getBoundingClientRect();
            const px = ((lastE.clientX - r.left) / r.width) * 100;
            const py = ((lastE.clientY - r.top) / r.height) * 100;
            const rx = (((lastE.clientY - r.top) / r.height) - 0.5) * -3.5;
            const ry = (((lastE.clientX - r.left) / r.width) - 0.5) * 3.5;
            card.style.setProperty('--card-mx', `${px.toFixed(1)}%`);
            card.style.setProperty('--card-my', `${py.toFixed(1)}%`);
            card.style.transform = `perspective(900px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-2px)`;
          });
        }
      }, { passive: true });
      card.addEventListener('pointerleave', () => {
        lastE = null;
        card.style.transform = '';
      }, { passive: true });
    });
  }

  // 4. Process section: progressive connecting-path & sequential step highlight
  const processSection = document.querySelector('.home-process-section');
  const processCards = document.querySelectorAll('.home-process-card');
  if (processSection && processCards.length > 0 && 'IntersectionObserver' in window) {
    if (prefersReduced) {
      processSection.classList.add('is-path-drawn');
      processCards.forEach((c) => c.classList.add('is-step-active'));
    } else {
      const pObs = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            processSection.classList.add('is-path-drawn');
            processCards.forEach((card, i) => {
              setTimeout(() => card.classList.add('is-step-active'), i * 140);
            });
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.18 });
      pObs.observe(processSection);
    }
  }

  // 5. Subtle magnetic CTA button hover (desktop fine-pointer only)
  if (!prefersReduced && isDesktopPointer) {
    document.querySelectorAll('.home-hero .btn-primary, .home-hero .btn-secondary, .home-startup-banner .btn-primary, .home-final-cta-panel .btn-primary').forEach((btn) => {
      let btnRaf = null;
      let lastEvt = null;
      btn.addEventListener('pointermove', (e) => {
        lastEvt = e;
        if (!btnRaf) {
          btnRaf = requestAnimationFrame(() => {
            btnRaf = null;
            if (!lastEvt) return;
            const r = btn.getBoundingClientRect();
            const dx = Math.max(-4, Math.min(4, ((lastEvt.clientX - r.left) / r.width - 0.5) * 8));
            const dy = Math.max(-3, Math.min(3, ((lastEvt.clientY - r.top) / r.height - 0.5) * 6));
            btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
          });
        }
      }, { passive: true });
      btn.addEventListener('pointerleave', () => {
        lastEvt = null;
        btn.style.transform = '';
      }, { passive: true });
    });
  }
}

/**
 * About-page-only editorial animations (strictly scoped to .about-ed-hero).
 */
function initAboutAnimations(prefersReduced) {
  const aboutHero = document.querySelector('.about-ed-hero');
  if (!aboutHero) return;

  if (!prefersReduced) {
    aboutHero.classList.add('about-ed-hero--anim');
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        aboutHero.classList.add('about-ed-hero--entered');
      });
    });
  }
}

/**
 * Page-specific interactive enhancements for Services, Blogs, Articles & Contact.
 */
function initPageSpecificAnimations(prefersReduced) {
  const isDesktopPointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // Services & Case Study cards: subtle cursor spotlight on desktop
  if (!prefersReduced && isDesktopPointer) {
    document.querySelectorAll('.service-hub-card, .pillar-card, .capability-card, .service-case-study-card').forEach((card) => {
      let rafId = null;
      let lastEvt = null;
      card.addEventListener('pointermove', (e) => {
        lastEvt = e;
        if (!rafId) {
          rafId = requestAnimationFrame(() => {
            rafId = null;
            if (!lastEvt) return;
            const r = card.getBoundingClientRect();
            const px = ((lastEvt.clientX - r.left) / r.width) * 100;
            const py = ((lastEvt.clientY - r.top) / r.height) * 100;
            card.style.setProperty('--card-mx', `${px.toFixed(1)}%`);
            card.style.setProperty('--card-my', `${py.toFixed(1)}%`);
          });
        }
      }, { passive: true });
    });
  }

  // Blog article / service process items: subtle reveal on scroll
  if (!prefersReduced && 'IntersectionObserver' in window) {
    const items = document.querySelectorAll('.process-card, .deliverable-item, .article-prose blockquote, .article-prose .key-takeaway');
    if (items.length > 0) {
      const vh = window.innerHeight || document.documentElement.clientHeight;
      const toWatch = [];
      items.forEach((el, idx) => {
        if (el.getBoundingClientRect().top > vh * 0.94) {
          el.style.setProperty('--reveal-delay', `${(idx % 4) * 55}ms`);
          el.classList.add('reveal-on-scroll');
          toWatch.push(el);
        }
      });
      if (toWatch.length > 0) {
        const obs = new IntersectionObserver((entries, observer) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-revealed');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.08 });
        toWatch.forEach((el) => obs.observe(el));
      }
    }
  }

  // Contact & sidebar forms: tactile Rose Plum focus/filled state
  document.querySelectorAll('.contact-form-card .form-input, .contact-form-card .form-textarea, .contact-form-card .form-select, .sidebar-lead-form .form-input').forEach((field) => {
    const syncFilled = () => {
      field.classList.toggle('is-filled', Boolean(field.value && field.value.trim().length > 0));
    };
    field.addEventListener('focus', () => field.classList.add('is-focused'));
    field.addEventListener('blur', () => {
      field.classList.remove('is-focused');
      syncFilled();
    });
    syncFilled();
  });
}
