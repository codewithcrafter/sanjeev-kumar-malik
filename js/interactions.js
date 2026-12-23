/**
 * interactions.js — FAQs, Blog Filters, Manifesto Copy, TOC Scroll-Spy, Service Mockup Demos
 */
import { showToast } from './components.js';

export function initInteractions() {
  // 1. FAQ Accordion
  const faqItems = document.querySelectorAll('.faq-item');
  faqItems.forEach((item) => {
    const btn = item.querySelector('.faq-question-btn');
    if (!btn) return;
    btn.addEventListener('click', () => {
      const isActive = item.classList.contains('active');
      faqItems.forEach((other) => {
        if (other !== item) {
          other.classList.remove('active');
          other.querySelector('.faq-question-btn')?.setAttribute('aria-expanded', 'false');
        }
      });
      item.classList.toggle('active', !isActive);
      btn.setAttribute('aria-expanded', !isActive ? 'true' : 'false');
    });
  });

  // 2. About Page Manifesto Terminal Copy
  const copyBtn = document.getElementById('copyManifestoBtn');
  const codeBlock = document.getElementById('manifestoCode');
  if (copyBtn && codeBlock) {
    copyBtn.addEventListener('click', async () => {
      const text = codeBlock.innerText;
      try {
        await navigator.clipboard.writeText(text);
      } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
      }
      const orig = copyBtn.innerHTML;
      copyBtn.classList.add('copied');
      copyBtn.textContent = 'Copied!';
      showToast('TypeScript config copied to clipboard!');
      setTimeout(() => {
        copyBtn.innerHTML = orig;
        copyBtn.classList.remove('copied');
      }, 2400);
    });
  }

  // 3. Blog Category Filter Tabs
  const filterBtns = document.querySelectorAll('.filter-btn');
  const blogCards = document.querySelectorAll('.blog-card');
  if (filterBtns.length > 0 && blogCards.length > 0) {
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        const category = btn.getAttribute('data-category');
        blogCards.forEach((card) => {
          const cardCat = card.getAttribute('data-category');
          card.style.display = (category === 'all' || cardCat === category) ? 'flex' : 'none';
        });
      });
    });
  }

  // 4. Article Copy-URL Button
  document.querySelectorAll('.copy-link-btn').forEach((btn) => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      try {
        await navigator.clipboard.writeText(window.location.href);
        showToast('Article link copied to clipboard!');
      } catch {
        showToast('Copy link from your browser address bar.');
      }
    });
  });

  // 5. Article TOC Scroll-Spy
  const tocLinks = document.querySelectorAll('.toc-link');
  if (tocLinks.length > 0) {
    const headings = Array.from(tocLinks)
      .map((link) => {
        const href = link.getAttribute('href');
        return href && href.startsWith('#') ? document.getElementById(href.slice(1)) : null;
      })
      .filter(Boolean);

    window.addEventListener('scroll', () => {
      const scrollPos = window.scrollY + 150;
      let currentId = headings[0]?.id || '';
      headings.forEach((h) => {
        if (h.offsetTop <= scrollPos) currentId = h.id;
      });
      tocLinks.forEach((link) => {
        link.classList.toggle('active', link.getAttribute('href') === `#${currentId}`);
      });
    }, { passive: true });
  }

  // 6. Interactive E-Commerce Checkout Demo Button
  const ecomCartBtn = document.getElementById('ecomDemoCartBtn');
  if (ecomCartBtn) {
    ecomCartBtn.addEventListener('click', (e) => {
      e.preventDefault();
      const origHtml = ecomCartBtn.innerHTML;
      ecomCartBtn.textContent = 'Processing UPI Intent...';
      ecomCartBtn.style.backgroundColor = '#be185d';
      setTimeout(() => {
        ecomCartBtn.textContent = 'Order Verified • Delivery in 24h';
        ecomCartBtn.style.backgroundColor = '#831843';
        showToast('Instant UPI checkout intent simulation completed!');
        setTimeout(() => {
          ecomCartBtn.innerHTML = origHtml;
          ecomCartBtn.style.backgroundColor = '';
        }, 2200);
      }, 650);
    });
  }

  // 7. Interactive SaaS Role Chips Demo (Custom Web Apps page)
  const roleChips = document.querySelectorAll('#saasMockupCard .saas-role-chip');
  if (roleChips.length > 0) {
    roleChips.forEach((chip) => {
      chip.style.cursor = 'pointer';
      chip.addEventListener('click', () => {
        roleChips.forEach((c) => c.classList.remove('active'));
        chip.classList.add('active');
        showToast(`Switched preview scope to ${chip.textContent.trim()}`);
      });
    });
  }
}
