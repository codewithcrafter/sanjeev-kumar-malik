      </main>
    </div>
  </div>

  <!-- Reusable Delete Confirmation Modal -->
  <div class="admin-modal-overlay" id="confirmDeleteModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="admin-modal-box">
      <h3 class="admin-card-title" style="margin-bottom:0.5rem;">Confirm Deletion</h3>
      <p id="confirmDeleteMsg" style="font-size:0.88rem; color:var(--adm-body); margin-bottom:1.25rem;">Are you sure you want to delete this item? This action cannot be undone.</p>
      <div style="display:flex; justify-content:flex-end; gap:0.65rem;">
        <button type="button" class="admin-btn-ghost admin-btn-sm" id="cancelDeleteBtn">Cancel</button>
        <button type="button" class="admin-btn-danger admin-btn-sm" id="confirmDeleteBtn">Delete Permanently</button>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const shell = document.getElementById('adminShell');
      const toggle = document.getElementById('adminSidebarToggle');
      const closeBtn = document.getElementById('adminSidebarClose');
      const sidebar = document.getElementById('adminSidebar');
      const backdrop = document.getElementById('adminSidebarBackdrop');

      const setMobileSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        backdrop?.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
      };

      if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
          if (window.innerWidth <= 900) {
            setMobileSidebar(!sidebar.classList.contains('open'));
          } else {
            shell?.classList.toggle('sidebar-collapsed');
          }
        });
        closeBtn?.addEventListener('click', () => setMobileSidebar(false));
        backdrop?.addEventListener('click', () => setMobileSidebar(false));
        sidebar.querySelectorAll('.admin-nav-link').forEach((link) => {
          link.addEventListener('click', () => {
            if (window.innerWidth <= 900) setMobileSidebar(false);
          });
        });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && sidebar.classList.contains('open')) setMobileSidebar(false);
        });
        window.addEventListener('resize', () => {
          if (window.innerWidth > 900 && sidebar.classList.contains('open')) setMobileSidebar(false);
        });
      }

      // Custom delete confirmation modal handler
      const modal = document.getElementById('confirmDeleteModal');
      const cancelBtn = document.getElementById('cancelDeleteBtn');
      const confirmBtn = document.getElementById('confirmDeleteBtn');
      const msgEl = document.getElementById('confirmDeleteMsg');
      let pendingForm = null;

      document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
          e.preventDefault();
          pendingForm = form;
          if (msgEl) msgEl.textContent = form.getAttribute('data-confirm') || 'Delete this record permanently?';
          if (confirmBtn) confirmBtn.textContent = form.getAttribute('data-confirm-btn') || 'Delete Permanently';
          modal?.classList.add('open');
          modal?.setAttribute('aria-hidden', 'false');
        });
      });

      const closeModal = () => {
        modal?.classList.remove('open');
        modal?.setAttribute('aria-hidden', 'true');
        pendingForm = null;
      };
      cancelBtn?.addEventListener('click', closeModal);
      modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
      confirmBtn?.addEventListener('click', () => {
        if (pendingForm) pendingForm.submit();
      });

      // Lightweight 15-second polling for unread leads badge
      const leadsBadge = document.getElementById('leadsUnreadBadge');
      const refreshLeadsBadge = async () => {
        if (!leadsBadge || document.hidden) return;
        try {
          const res = await fetch('/admin/leads/unread-count.php', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
          });
          if (!res.ok) return;
          const data = await res.json();
          if (!data || !data.ok) return;
          const count = Number(data.unread_count || 0);
          leadsBadge.textContent = data.badge_text || (count > 99 ? '99+' : String(count));
          leadsBadge.setAttribute('aria-label', count + ' unread leads');
          leadsBadge.hidden = count <= 0;
        } catch (err) {
          // Silent network retry on next interval
        }
      };

      if (leadsBadge) {
        window.__refreshLeadsUnreadBadge = refreshLeadsBadge;
        window.setInterval(refreshLeadsBadge, 15000);
        document.addEventListener('visibilitychange', () => {
          if (!document.hidden) refreshLeadsBadge();
        });
      }
    })();
  </script>
</body>
</html>
