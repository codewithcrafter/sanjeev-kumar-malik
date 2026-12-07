/**
 * navigation.js — Sticky header, active route highlighting, mega-menu, mobile drawer & accordion
 */

export function initNavigation() {
  const siteHeader = document.getElementById('siteHeader') || document.querySelector('.site-header');
  const onScroll = () => {
    if (window.scrollY > 20) {
      siteHeader?.classList.add('scrolled');
    } else {
      siteHeader?.classList.remove('scrolled');
    }
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Active Route Highlighting
  const normPath = (p) => {
    if (!p) return '/';
    let clean = p.split('?')[0].split('#')[0].replace(/\.html$/, '').replace(/\/index$/, '');
    if (clean.endsWith('/') && clean.length > 1) clean = clean.slice(0, -1);
    return clean || '/';
  };

  const currentClean = normPath(window.location.pathname);
  document.querySelectorAll('.nav-link, .mega-item, .mobile-nav-drawer a, .mobile-services-link').forEach((link) => {
    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('http')) return;
    const linkClean = normPath(href);
    link.classList.remove('active');
    if (linkClean === currentClean || (linkClean !== '/' && currentClean.startsWith(linkClean + '/'))) {
      link.classList.add('active');
    } else if (currentClean === '/' && linkClean === '/') {
      link.classList.add('active');
    }
  });

  // Services Mega-Menu (Instant CSS Hover + Desktop Click-Lock)
  const dropdownItems = Array.from(document.querySelectorAll('.nav-dropdown')).filter((item) =>
    item.querySelector('.nav-mega-menu')
  );

  dropdownItems.forEach((dropdown) => {
    const trigger = dropdown.querySelector('.nav-link');
    const menu = dropdown.querySelector('.nav-mega-menu');

    trigger?.addEventListener('click', (e) => {
      if (window.innerWidth > 992) {
        const isLocked = dropdown.classList.contains('is-locked');
        if (!isLocked) {
          e.preventDefault();
          dropdown.classList.add('is-open', 'is-locked');
          trigger.setAttribute('aria-expanded', 'true');
        } else {
          dropdown.classList.remove('is-open', 'is-locked');
          trigger.setAttribute('aria-expanded', 'false');
        }
      }
    });

    menu.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        dropdown.classList.remove('is-open', 'is-locked');
        trigger?.setAttribute('aria-expanded', 'false');
      });
    });
  });

  document.addEventListener('click', (e) => {
    dropdownItems.forEach((dropdown) => {
      if (!dropdown.contains(e.target)) {
        dropdown.classList.remove('is-open', 'is-locked');
        dropdown.querySelector('.nav-link')?.setAttribute('aria-expanded', 'false');
      }
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      dropdownItems.forEach((dropdown) => {
        dropdown.classList.remove('is-open', 'is-locked');
        dropdown.querySelector('.nav-link')?.setAttribute('aria-expanded', 'false');
      });
    }
  });

  // Mobile Drawer Toggle
  const toggleBtn = document.getElementById('mobileNavToggle');
  const drawer = document.getElementById('mobileNavDrawer');
  const mobileServicesToggle = document.getElementById('mobileServicesToggle');
  const mobileServicesAccordion = document.getElementById('mobileServicesAccordion');

  const setDrawer = (open) => {
    if (!drawer || !toggleBtn) return;
    drawer.classList.toggle('open', open);
    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggleBtn.classList.toggle('active', open);
    document.body.classList.toggle('mobile-nav-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (!open && mobileServicesAccordion && mobileServicesToggle) {
      mobileServicesAccordion.classList.remove('is-open');
      mobileServicesToggle.setAttribute('aria-expanded', 'false');
    }
  };

  toggleBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    setDrawer(!drawer.classList.contains('open'));
  });

  drawer?.addEventListener('click', (e) => {
    if (e.target.closest('a') && !e.target.closest('#mobileServicesToggle')) {
      setDrawer(false);
    }
  });

  document.addEventListener('click', (e) => {
    if (
      drawer?.classList.contains('open') &&
      !drawer.contains(e.target) &&
      !toggleBtn?.contains(e.target)
    ) {
      setDrawer(false);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer?.classList.contains('open')) {
      setDrawer(false);
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 992 && drawer?.classList.contains('open')) {
      setDrawer(false);
    }
  });

  // Mobile Services Accordion (always collapsed by default)
  if (mobileServicesToggle && mobileServicesAccordion) {
    mobileServicesAccordion.classList.remove('is-open');
    mobileServicesToggle.setAttribute('aria-expanded', 'false');
    mobileServicesToggle.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const isOpen = mobileServicesAccordion.classList.toggle('is-open');
      mobileServicesToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }
}
