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
}

function initScrollReveals(prefersReduced) {
  if (prefersReduced || !('IntersectionObserver' in window)) return;
  const candidates = document.querySelectorAll(
    '.home-service-card, .home-process-card, .home-review-card, .home-hub-card, .pillar-card, .capability-card, .service-hub-card, .blog-card'
  );
  if (candidates.length === 0) return;

  const vh = window.innerHeight || document.documentElement.clientHeight;
  const toObserve = [];
  candidates.forEach((el) => {
    const rect = el.getBoundingClientRect();
    if (rect.top > vh * 0.94) {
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
