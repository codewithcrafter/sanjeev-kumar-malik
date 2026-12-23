/**
 * Rose Plum Section-Wise Ambient Background System (100% Section Coverage)
 * - Injects distinct BusinessDoctor-inspired Rose Plum recipes into EVERY <section>
 *   outside footer.site-footer (Hero, Shapes, Tint, Particles, Waves, Final CTA, Quiet)
 * - Zero curved line strokes / contour lines / orbital strokes
 * - Excludes footer.site-footer and protects Hero layout/portrait
 */
(function () {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;

  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const path = window.location.pathname.toLowerCase();
  const isBlogArticle = path.startsWith('/blogs/') && path !== '/blogs/' && path !== '/blogs/index.html' && path !== '/blogs/index.php';
  const WASH_VARIANTS = ['a', 'b', 'c', 'd'];

  const ABSTRACT_RECIPES = {
    homeHero:
      '<span class="rp-abs rp-abs--beam"></span>' +
      '<span class="rp-abs rp-abs--sphere-tl"></span>' +
      '<span class="rp-abs rp-abs--dots-bl"></span>',
    particles:
      '<span class="rp-abs rp-abs--particles"></span>' +
      '<span class="rp-abs rp-abs--halo-br"></span>',
    shapes:
      '<span class="rp-abs rp-abs--sphere-tl"></span>' +
      '<span class="rp-abs rp-abs--sphere-br"></span>' +
      '<span class="rp-abs rp-abs--circle-sm-3"></span>',
    tint:
      '<span class="rp-abs rp-abs--halo-tl"></span>' +
      '<span class="rp-abs rp-abs--halo-br"></span>' +
      '<span class="rp-abs rp-abs--circle-sm-1"></span>',
    waves:
      '<span class="rp-abs rp-abs--ribbon"></span>' +
      '<span class="rp-abs rp-abs--wave"></span>' +
      '<span class="rp-abs rp-abs--sphere-tr"></span>',
    blogs:
      '<span class="rp-abs rp-abs--sphere-tl"></span>' +
      '<span class="rp-abs rp-abs--dots-bl"></span>' +
      '<span class="rp-abs rp-abs--halo-br"></span>',
    article:
      '<span class="rp-abs rp-abs--halo-br"></span>',
    contact:
      '<span class="rp-abs rp-abs--sphere-tl"></span>' +
      '<span class="rp-abs rp-abs--sphere-br"></span>' +
      '<span class="rp-abs rp-abs--circle-sm-1"></span>',
    finalCta:
      '<span class="rp-abs rp-abs--cta-orb-tl"></span>' +
      '<span class="rp-abs rp-abs--cta-orb-br"></span>' +
      '<span class="rp-abs rp-abs--circle-sm-1"></span>' +
      '<span class="rp-abs rp-abs--circle-sm-2"></span>'
  };

  function isFinalCtaSection(section) {
    const cls = section.className || '';
    if (cls.includes('final-cta') || cls.includes('bottom-cta') || cls.includes('cta-section')) return true;
    return !!section.querySelector('.home-final-cta-panel, .contact-hero-banner, [class*="final-cta"], [class*="cta-banner"], [class*="cta-box"]');
  }

  function pickAbstractMarkup(section, idx) {
    const cls = section.className || '';
    if (isFinalCtaSection(section)) return ABSTRACT_RECIPES.finalCta;
    if (cls.includes('related-articles-section')) return ABSTRACT_RECIPES.tint;
    if (isBlogArticle) return ABSTRACT_RECIPES.article;
    if (cls.includes('home-hero')) return ABSTRACT_RECIPES.homeHero;
    if (cls.includes('home-stats-section')) return ABSTRACT_RECIPES.particles;
    if (path === '/' || path === '/index.html') {
      return [ABSTRACT_RECIPES.shapes, ABSTRACT_RECIPES.tint, ABSTRACT_RECIPES.waves, ABSTRACT_RECIPES.particles][idx % 4];
    }
    if (path.includes('/about-sanjeev-kumar-malik/')) {
      return [ABSTRACT_RECIPES.shapes, ABSTRACT_RECIPES.tint, ABSTRACT_RECIPES.waves, ABSTRACT_RECIPES.particles][idx % 4];
    }
    if (path.includes('/services/')) {
      return [ABSTRACT_RECIPES.tint, ABSTRACT_RECIPES.waves, ABSTRACT_RECIPES.shapes, ABSTRACT_RECIPES.particles][idx % 4];
    }
    if (path.includes('/blogs/')) return idx % 2 === 0 ? ABSTRACT_RECIPES.blogs : ABSTRACT_RECIPES.waves;
    if (path.includes('/contact-us/')) return idx % 2 === 0 ? ABSTRACT_RECIPES.contact : ABSTRACT_RECIPES.tint;
    return [ABSTRACT_RECIPES.tint, ABSTRACT_RECIPES.shapes, ABSTRACT_RECIPES.waves][idx % 3];
  }

  function injectAmbientWashes() {
    const sections = Array.from(document.querySelectorAll('section'));
    const observed = [];

    sections.forEach(function (section, idx) {
      if (section.closest('footer.site-footer')) return;
      if (section.querySelector(':scope > .rp-ambient-wash')) return;

      const cls = section.className || '';
      const isCta = isFinalCtaSection(section);
      const isHero = cls.includes('home-hero');
      const isRelated = cls.includes('related-articles-section');
      const variant = isCta
        ? 'cta'
        : isHero
          ? 'hero'
          : (isBlogArticle && !isRelated)
            ? 'quiet'
            : WASH_VARIANTS[idx % WASH_VARIANTS.length];

      const wrap = document.createElement('div');
      wrap.className = 'rp-ambient-wash rp-ambient-wash--' + variant;
      wrap.setAttribute('aria-hidden', 'true');
      wrap.innerHTML =
        '<div class="rp-wash-layer rp-wash-layer-1"></div>' +
        '<div class="rp-wash-layer rp-wash-layer-2"></div>' +
        pickAbstractMarkup(section, idx);

      section.insertBefore(wrap, section.firstChild);
      observed.push(section);
    });

    if (!reduced && 'IntersectionObserver' in window && observed.length > 0) {
      const io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          entry.target.classList.toggle('is-ambient-active', entry.isIntersecting);
        });
      }, { rootMargin: '120px 0px 120px 0px', threshold: 0.01 });

      observed.forEach(function (sec) {
        io.observe(sec);
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectAmbientWashes, { once: true });
  } else {
    injectAmbientWashes();
  }
})();
