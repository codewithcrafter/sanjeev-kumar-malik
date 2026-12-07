(function () {
  'use strict';

  function initReadingProgress() {
    var bar = document.getElementById('readingProgressBar');
    var article = document.querySelector('.article-prose');
    if (!bar || !article) return;

    function update() {
      var rect = article.getBoundingClientRect();
      var total = Math.max(1, article.offsetHeight - window.innerHeight * 0.55);
      var passed = Math.max(0, -rect.top + window.innerHeight * 0.15);
      var pct = Math.min(100, Math.max(0, (passed / total) * 100));
      bar.style.width = pct.toFixed(1) + '%';
    }

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    update();
  }

  function slugifyHeading(text, used) {
    var base = (text || 'section')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '') || 'section';
    var slug = base;
    var i = 2;
    while (used[slug]) {
      slug = base + '-' + i;
      i++;
    }
    used[slug] = true;
    return slug;
  }

  function initTableOfContents() {
    var article = document.querySelector('.article-prose');
    var desktopList = document.getElementById('articleTocList');
    var mobileList = document.getElementById('mobileTocList');
    if (!article) return;

    var headings = Array.prototype.slice.call(article.querySelectorAll('h2, h3'));
    if (!headings.length) {
      var tocCard = document.getElementById('articleTocCard');
      var mobileWrap = document.getElementById('mobileFloatingToc');
      if (tocCard) tocCard.style.display = 'none';
      if (mobileWrap) mobileWrap.style.display = 'none';
      return;
    }

    var used = {};
    headings.forEach(function (h) {
      if (!h.id) {
        h.id = slugifyHeading(h.textContent, used);
      } else {
        used[h.id] = true;
      }
    });

    function populateList(ul) {
      if (!ul) return;
      ul.innerHTML = '';
      headings.forEach(function (h) {
        var li = document.createElement('li');
        li.className = 'toc-item' + (h.tagName === 'H3' ? ' toc-item--sub' : '');
        var a = document.createElement('a');
        a.href = '#' + h.id;
        a.className = 'toc-link';
        a.textContent = h.textContent.trim();
        a.addEventListener('click', function () {
          var mobileDrawer = document.getElementById('mobileTocPanel');
          var mobileBtn = document.getElementById('mobileTocToggle');
          if (mobileDrawer && mobileDrawer.classList.contains('is-open')) {
            mobileDrawer.classList.remove('is-open');
            if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
          }
        });
        li.appendChild(a);
        ul.appendChild(li);
      });
    }

    populateList(desktopList);
    populateList(mobileList);

    if ('IntersectionObserver' in window) {
      var allLinks = document.querySelectorAll('#articleTocList .toc-link, #mobileTocList .toc-link');
      if (allLinks.length) {
        allLinks.forEach(function (lnk) {
          lnk.classList.toggle('active', lnk.getAttribute('href') === '#' + headings[0].id);
        });
      }
      var obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var id = entry.target.id;
            allLinks.forEach(function (lnk) {
              lnk.classList.toggle('active', lnk.getAttribute('href') === '#' + id);
            });
          }
        });
      }, { rootMargin: '-18% 0px -70% 0px', threshold: 0.05 });

      headings.forEach(function (h) { obs.observe(h); });
    }
  }

  function initMobileTocToggle() {
    var btn = document.getElementById('mobileTocToggle');
    var panel = document.getElementById('mobileTocPanel');
    var closeBtn = document.getElementById('mobileTocClose');
    if (!btn || !panel) return;

    btn.addEventListener('click', function () {
      var open = panel.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        panel.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
      });
    }
  }

  function initCopyLink() {
    var btns = document.querySelectorAll('.copy-link-btn');
    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(window.location.href).then(function () {
          var orig = btn.innerHTML;
          btn.textContent = '✓';
          setTimeout(function () { btn.innerHTML = orig; }, 1600);
        });
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initReadingProgress();
    initTableOfContents();
    initMobileTocToggle();
    initCopyLink();
  });
})();


  function initSidebarLeadForm() {
    var form = document.getElementById('blogSidebarLeadForm');
    var statusEl = document.getElementById('sbFormStatus');
    var btn = document.getElementById('sbSubmitBtn');
    if (!form || !statusEl) return;

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      var origLabel = btn ? btn.textContent : 'Submit';
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Sending...';
      }
      statusEl.className = 'sidebar-form-status';
      statusEl.textContent = '';

      var payload = {};
      new FormData(form).forEach(function (val, key) {
        payload[key] = String(val);
      });

      try {
        var res = await fetch('/api/submit-inquiry.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        var data = await res.json();
        if (res.ok && data.ok) {
          statusEl.className = 'sidebar-form-status is-success';
          statusEl.textContent = data.message || 'Thank you! Your inquiry has been received.';
          form.reset();
        } else {
          statusEl.className = 'sidebar-form-status is-error';
          statusEl.textContent = data.error || 'Please check your details and try again.';
        }
      } catch (err) {
        statusEl.className = 'sidebar-form-status is-error';
        statusEl.textContent = 'Network error. Please try again or contact via WhatsApp.';
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.textContent = origLabel;
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', initSidebarLeadForm);
