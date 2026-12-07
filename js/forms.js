/**
 * forms.js — Client-side validation, API submission & enquiry handoff across all forms
 */
import { showToast } from './components.js';

function validateForm(form) {
  let valid = true;
  form.querySelectorAll('.form-error-msg').forEach((el) => el.remove());
  form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

  const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
  inputs.forEach((input) => {
    const val = input.value.trim();
    let msg = '';
    if (!val) {
      msg = 'This field is required.';
    } else if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
      msg = 'Please enter a valid email address.';
    } else if (input.type === 'tel' && val.replace(/\D/g, '').length < 7) {
      msg = 'Please enter a valid phone or WhatsApp number.';
    }

    if (msg) {
      valid = false;
      input.classList.add('is-invalid');
      const err = document.createElement('span');
      err.className = 'form-error-msg';
      err.textContent = msg;
      input.parentElement?.appendChild(err);
    }
  });

  return valid;
}

function getFormType(form) {
  if (form.id === 'mainContactForm') return 'contact_page';
  if (form.id === 'founderBookingForm') return 'booking_modal';
  if (form.id === 'autoPopupForm') return 'global_auto_popup';
  if (form.classList.contains('blog-sidebar-form')) return 'blog_sidebar';
  if (form.classList.contains('service-form')) return 'services_hub';
  return 'general_inquiry';
}

function extractFormData(form) {
  const name = form.querySelector('input[type="text"]')?.value.trim() || '';
  const email = form.querySelector('input[type="email"]')?.value.trim() || '';
  const phone = form.querySelector('input[type="tel"]')?.value.trim() || '';
  const service = form.querySelector('select')?.value.trim() || '';
  const textarea = form.querySelector('textarea')?.value.trim() || '';
  const message = textarea
    ? (service ? `${service} — ${textarea}` : textarea)
    : (service || 'General Web Architecture');
  return {
    name,
    email,
    phone,
    message,
    source_url: window.location.href,
    form_type: getFormType(form),
  };
}

function buildWhatsAppHref(data) {
  const text = `Hello Sanjeev, I am ${data.name} (${data.phone}, ${data.email}). I want to discuss: ${data.message}.`;
  return `https://wa.me/919718604362?text=${encodeURIComponent(text)}`;
}

export function initForms() {
  const forms = document.querySelectorAll('#founderBookingForm, #autoPopupForm, .service-form, #mainContactForm, .blog-sidebar-form, .popup-form');
  forms.forEach((form) => {
    form.setAttribute('novalidate', 'novalidate');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (form.dataset.submitting === '1') return;
      if (!validateForm(form)) {
        showToast('Please fill in all required fields accurately.');
        return;
      }

      form.dataset.submitting = '1';
      const submitBtn = form.querySelector('button[type="submit"]');
      const origHtml = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';
      }

      const payload = extractFormData(form);
      const waUrl = buildWhatsAppHref(payload);

      try {
        const res = await fetch('/api/submit-inquiry.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const result = await res.json().catch(() => ({ ok: false, error: 'Unexpected server response.' }));

        if (!res.ok || !result.ok) {
          throw new Error(result.error || 'Could not submit inquiry.');
        }

        // Case 1: Contact Page Main Form
        if (form.id === 'mainContactForm') {
          const success = document.getElementById('contactFormSuccess');
          if (success) {
            form.style.display = 'none';
            success.style.display = 'block';
            const waBtn = success.querySelector('.wa-direct-handoff');
            if (waBtn) waBtn.setAttribute('href', waUrl);
          }
          showToast(result.message || 'Requirements received!');
          return;
        }

        // Case 2: Booking Modal or Auto Popup
        const modalSuccess = form.parentElement?.querySelector('.popup-success-banner');
        if (modalSuccess) {
          form.style.display = 'none';
          modalSuccess.style.display = 'block';
          modalSuccess.classList.add('visible');
          const waBtn = modalSuccess.querySelector('a[href*="wa.me"]');
          if (waBtn) waBtn.setAttribute('href', waUrl);
          showToast(result.message || 'Session request received!');
          return;
        }

        // Case 3: Service Page / Inline Success Container
        const serviceSuccess = form.parentElement?.querySelector('.service-form-success');
        if (serviceSuccess) {
          form.style.display = 'none';
          serviceSuccess.style.display = 'block';
          const waLink = serviceSuccess.querySelector('a[href*="wa.me"]');
          if (waLink) waLink.setAttribute('href', waUrl);
          showToast(result.message || 'Requirements received!');
          return;
        }

        // Case 4: Blog Sidebar or Services Hub Inline Form
        form.innerHTML = `
          <div style="text-align:center; padding:1.5rem 0.9rem; color:var(--color-heading); background:var(--color-card); border:1px solid var(--accent-primary-border); border-radius:12px;">
            <h4 style="font-weight:800; margin-bottom:0.4rem; color:var(--color-heading);">Inquiry Received!</h4>
            <p style="font-size:0.88rem; margin-bottom:0.9rem; color:var(--color-body);">Your brief has been logged for Sanjeev Kumar Malik. You can also connect immediately on WhatsApp:</p>
            <a href="${waUrl}" target="_blank" rel="noopener noreferrer" class="btn-primary" style="width:100%;">Chat on WhatsApp →</a>
          </div>
        `;
        showToast(result.message || 'Inquiry submitted!');
      } catch (err) {
        showToast(err.message || 'Submission failed. Please try WhatsApp or phone.');
      } finally {
        form.dataset.submitting = '0';
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origHtml;
        }
      }
    });
  });

  // Contact page "Submit Another Inquiry" reset button
  const resetContactBtn = document.getElementById('resetContactFormBtn');
  if (resetContactBtn) {
    resetContactBtn.addEventListener('click', () => {
      const form = document.getElementById('mainContactForm');
      const success = document.getElementById('contactFormSuccess');
      if (success) success.style.display = 'none';
      if (form) {
        form.reset();
        form.style.display = 'flex';
      }
    });
  }
}
