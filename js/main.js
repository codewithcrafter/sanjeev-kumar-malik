/**
 * main.js — Application Entry Point
 */
import './ambient.js';
import { initModalsAndFloatingActions } from './components.js';
import { initNavigation } from './navigation.js';
import { initAnimations } from './animations.js';
import { initInteractions } from './interactions.js';
import { initForms } from './forms.js';

function boot() {
  initNavigation();
  initModalsAndFloatingActions();
  initAnimations();
  initInteractions();
  initForms();

  const yearEl = document.getElementById('currentYear');
  if (yearEl) {
    yearEl.textContent = String(new Date().getFullYear());
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot);
} else {
  boot();
}
