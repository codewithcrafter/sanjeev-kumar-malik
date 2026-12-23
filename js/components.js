/**
 * components.js — Toast notifications, Booking Modal, 3s Auto Popup, Floating Contact Widget
 */

export function showToast(message) {
  let toast = document.getElementById('appToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'appToast';
    toast.className = 'toast-notification';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    document.body.appendChild(toast);
  }

  toast.innerHTML = `
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#be185d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <span></span>
  `;
  toast.querySelector('span').textContent = message;
  toast.classList.add('show');

  clearTimeout(toast._hideTimer);
  toast._hideTimer = setTimeout(() => {
    toast.classList.remove('show');
  }, 3400);
}

const SERVICE_OPTIONS = `
  <option value="">Select Service Scope (Optional)...</option>
  <option value="WordPress Development">WordPress Development (Custom / Headless)</option>
  <option value="E-Commerce Development">E-Commerce Websites (Shopify / WooCommerce)</option>
  <option value="Custom Web Applications">Custom Web Applications (React / Next.js / PHP)</option>
  <option value="Website Redesign & Speed">Website Redesign &amp; Speed Optimization</option>
  <option value="Landing Page CRO">Landing Page CRO &amp; Paid Funnels</option>
  <option value="UI/UX Design Services">UI/UX Design Services &amp; Frontend</option>
  <option value="Startups & SMEs">Startups &amp; SMEs MVP Sprint</option>
`;

export function initModalsAndFloatingActions() {
  // Ensure Booking Modal exists
  let modal = document.getElementById('bookingModal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'bookingModal';
    modal.className = 'booking-modal-overlay';
    modal.setAttribute('aria-hidden', 'true');
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.innerHTML = `
      <div class="booking-modal-card">
        <button type="button" id="closeBookingModal" class="modal-close-btn" aria-label="Close modal">&times;</button>
        <div class="modal-header">
          <span class="modal-badge">
            <span class="live-radar-dot"></span>
            <span>Direct Founder Access • 15+ Yrs Experience</span>
          </span>
          <h3 class="modal-title">Plan Your Project With Sanjeev</h3>
          <p class="modal-subtitle">Direct architectural roadmap, tech stack evaluation, and fixed sprint proposal — zero sales reps.</p>
        </div>
        <form class="modal-form" id="founderBookingForm" novalidate>
          <div class="form-row">
            <div class="form-group">
              <label for="modalName">Your Name *</label>
              <input type="text" id="modalName" required placeholder="e.g. Rahul Sharma" class="form-input">
            </div>
            <div class="form-group">
              <label for="modalEmail">Work Email *</label>
              <input type="email" id="modalEmail" required placeholder="name@company.com" class="form-input">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="modalPhone">Phone / WhatsApp *</label>
              <input type="tel" id="modalPhone" required placeholder="+91 98765 43210" class="form-input">
            </div>
            <div class="form-group">
              <label for="modalService">Service Needed (Optional)</label>
              <select id="modalService" class="form-select">${SERVICE_OPTIONS}</select>
            </div>
          </div>
          <button type="submit" class="btn-submit-modal" id="modalSubmitBtn">
            <span>Confirm Architecture Session →</span>
          </button>
          <div class="modal-trust-strip">
            <span>Strict Mutual NDA</span>
            <span>•</span>
            <span>Response &lt; 4 Hours</span>
            <span>•</span>
            <span>1,700+ Delivered</span>
          </div>
        </form>
        <div class="popup-success-banner" id="bookingSuccessBanner">
          <h4>Session Request Prepared!</h4>
          <p>Thank you! Your project brief is ready. For instant scheduling, reach Sanjeev directly via WhatsApp or phone (+91 97186 04362).</p>
          <div style="display:flex; gap:0.75rem; flex-wrap:wrap; margin-top:1rem;">
            <a href="https://wa.me/919718604362?text=Hello%20Sanjeev,%20I%20would%20like%20to%20discuss%20a%20website%20project." target="_blank" rel="noopener noreferrer" class="btn-whatsapp-outline" style="flex:1;">Chat on WhatsApp</a>
            <button type="button" class="btn-primary" id="bookingSuccessCloseBtn" style="flex:1;">Back to Website</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }

  const openModal = () => {
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    setTimeout(() => {
      modal.querySelector('input')?.focus();
    }, 100);
  };

  const closeModal = () => {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    const form = modal.querySelector('form');
    const banner = modal.querySelector('.popup-success-banner');
    if (form) {
      form.reset();
      form.style.display = 'flex';
    }
    if (banner) {
      banner.style.display = 'none';
      banner.classList.remove('visible');
    }
  };

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('.open-booking-modal, #navBookCta, [data-modal="booking"]');
    if (trigger && trigger.getAttribute('type') !== 'submit') {
      e.preventDefault();
      openModal();
      return;
    }
    if (e.target === modal || e.target.closest('#closeBookingModal, .modal-close-btn, .booking-modal-close, #bookingSuccessCloseBtn')) {
      e.preventDefault();
      closeModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('open')) {
      closeModal();
    }
  });

  // Ensure Floating Contact Widget exists
  if (!document.getElementById('floatingContactWidget')) {
    const widget = document.createElement('div');
    widget.id = 'floatingContactWidget';
    widget.className = 'floating-contact-widget';
    widget.setAttribute('aria-label', 'Quick Contact Actions');
    widget.innerHTML = `
      <a href="tel:+919718604362" class="floating-action-btn fab-call" aria-label="Call Sanjeev Kumar Malik Directly" title="Call +91 97186 04362">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true">
          <path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.61 21 3 13.39 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.46.57 3.58a1 1 0 0 1-.24 1.01l-2.21 2.2z"/>
        </svg>
      </a>
      <a href="https://wa.me/919718604362?text=Hello%20Sanjeev,%20I%20would%20like%20to%20discuss%20a%20website%20project." target="_blank" rel="noopener noreferrer" class="floating-action-btn fab-whatsapp" aria-label="Chat on WhatsApp with Sanjeev Kumar Malik" title="Chat on WhatsApp">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true">
          <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.82 14.08c-.24.68-1.41 1.3-1.96 1.38-.52.08-1.18.11-1.91-.12-.44-.14-1-.33-1.72-.64-3.03-1.31-5.01-4.38-5.16-4.58-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.28-.3.61-.38.81-.38.2 0 .41 0 .59.01.19.01.44-.07.69.53.24.59.84 2.05.91 2.2.07.15.12.33.02.53-.1.2-.15.33-.3.5-.15.17-.32.38-.45.51-.15.15-.31.31-.13.61.18.3.78 1.29 1.68 2.09 1.16 1.03 2.14 1.35 2.44 1.5.3.15.48.13.66-.08.18-.2.76-.88.96-1.18.2-.3.41-.25.68-.15.28.1 1.76.83 2.06.98.3.15.5.22.58.35.08.13.08.74-.16 1.42z"/>
        </svg>
      </a>
    `;
    document.body.appendChild(widget);
  }

  // 3. Global Auto Contact Popup (5s delay per public page view, no storage suppression)
  const pathname = window.location.pathname || '/';
  if (pathname.startsWith('/admin') || pathname.startsWith('/api')) {
    return;
  }

  let popup = document.getElementById('autoPopupModal');
  if (!popup) {
    popup = document.createElement('div');
    popup.id = 'autoPopupModal';
    popup.className = 'auto-popup-overlay';
    popup.setAttribute('aria-hidden', 'true');
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-modal', 'true');
    popup.setAttribute('aria-labelledby', 'autoPopupTitle');
    popup.innerHTML = `
      <div class="auto-popup-card">
        <button type="button" class="popup-close-btn" id="closeAutoPopupBtn" aria-label="Close popup">&times;</button>
        <div class="popup-badge">
          <span class="radar-dot" aria-hidden="true"></span>
          <span>Direct Founder Access • 15+ Yrs Exp</span>
        </div>
        <h3 class="popup-title" id="autoPopupTitle">Let's Discuss Your Project</h3>
        <p class="popup-desc">Tell us what you're looking to build. Let's turn your idea into reality.</p>
        <form class="popup-form" id="autoPopupForm" novalidate>
          <div class="popup-form-row">
            <div class="form-group">
              <label for="popupName">Full Name *</label>
              <input type="text" id="popupName" name="name" class="form-input" placeholder="e.g. Rahul Sharma" required>
            </div>
            <div class="form-group">
              <label for="popupContact">Phone Number *</label>
              <input type="tel" id="popupContact" name="phone" class="form-input" placeholder="+91 98765 43210" required>
            </div>
          </div>
          <div class="popup-form-row">
            <div class="form-group">
              <label for="popupEmail">Email Address *</label>
              <input type="email" id="popupEmail" name="email" class="form-input" placeholder="name@company.com" required>
            </div>
            <div class="form-group">
              <label for="popupProject">Service Interested In</label>
              <select id="popupProject" name="service" class="form-select">${SERVICE_OPTIONS}</select>
            </div>
          </div>
          <div class="form-group">
            <label for="popupMessage">Project Message *</label>
            <textarea id="popupMessage" name="message" class="form-input" rows="3" placeholder="Briefly describe your project goals, timeline, or requirements..." required style="min-height:84px; resize:vertical;"></textarea>
          </div>
          <button type="submit" class="btn-popup-submit" id="popupSubmitBtn">
            <span>Send Project Inquiry</span>
          </button>
          <div class="modal-trust-strip">
            <span>100% Strict NDA</span>
            <span>•</span>
            <span>Direct Response &lt; 4 Hours</span>
            <span>•</span>
            <span>1,700+ Delivered</span>
          </div>
        </form>
        <div class="popup-success-banner" id="popupSuccessBanner">
          <h4>Project Inquiry Received!</h4>
          <p>Thank you! Connect directly with Sanjeev Kumar Malik on WhatsApp or phone (+91 97186 04362) for immediate review.</p>
          <div style="display:flex; gap:0.75rem; flex-wrap:wrap; margin-top:1rem;">
            <a href="https://wa.me/919718604362?text=Hello%20Sanjeev,%20I%20would%20like%20to%20discuss%20a%20website%20project." target="_blank" rel="noopener noreferrer" class="btn-whatsapp-outline" style="flex:1;">Chat on WhatsApp</a>
            <button type="button" class="btn-primary" id="popupSuccessCloseBtn" style="flex:1;">Continue Browsing</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(popup);
  }

  if (popup.dataset.initialized === '1') {
    return;
  }
  popup.dataset.initialized = '1';

  let autoPopupTimer = null;
  let autoPopupClosedInView = false;
  let prevFocusedEl = null;

  const openPopup = () => {
    if (autoPopupClosedInView || modal.classList.contains('open')) return;
    prevFocusedEl = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    popup.classList.add('open');
    popup.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.getElementById('popupName')?.focus();
  };

  const closePopup = () => {
    autoPopupClosedInView = true;
    if (autoPopupTimer) {
      clearTimeout(autoPopupTimer);
      autoPopupTimer = null;
    }
    popup.classList.remove('open');
    popup.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (prevFocusedEl && typeof prevFocusedEl.focus === 'function') {
      prevFocusedEl.focus();
    }
  };

  popup.querySelector('#closeAutoPopupBtn')?.addEventListener('click', closePopup);
  popup.querySelector('#popupSuccessCloseBtn')?.addEventListener('click', closePopup);
  popup.addEventListener('click', (e) => {
    if (e.target === popup) closePopup();
  });
  popup.addEventListener('focusin', (e) => {
    const target = e.target;
    if (target instanceof HTMLElement && target.matches('input, select, textarea')) {
      setTimeout(() => target.scrollIntoView({ block: 'nearest' }), 120);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && popup.classList.contains('open')) closePopup();
  });

  autoPopupTimer = setTimeout(openPopup, 5000);
}
