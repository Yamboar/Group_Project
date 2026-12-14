// Lawsubel Enterprise Admin JavaScript
(function() {
  'use strict';

  // ── Delete confirmation ───────────────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
      if (!confirm(this.dataset.confirm || 'Are you sure you want to delete this item?')) {
        e.preventDefault();
      }
    });
  });

  // ── Image preview on file input change ───────────────────────────────────
  document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    input.addEventListener('change', function() {
      const previewId = this.dataset.preview;
      const preview = document.getElementById(previewId);
      if (!preview) return;
      const file = this.files[0];
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(file);
      }
    });
  });

  // ── Auto-dismiss flash messages ───────────────────────────────────────────
  document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }, 6000);
  });

  // ── Sidebar toggle on mobile ──────────────────────────────────────────────
  const sidebarToggle = document.querySelector('.admin-sidebar-toggle');
  const sidebar = document.querySelector('.admin-sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('admin-sidebar--open');
    });
  }

  // ── Slug auto-generation from name input ─────────────────────────────────
  const nameInput = document.getElementById('input-name');
  const slugInput = document.getElementById('input-slug');
  if (nameInput && slugInput) {
    let slugManuallyEdited = slugInput.value.length > 0;
    slugInput.addEventListener('input', () => { slugManuallyEdited = true; });
    nameInput.addEventListener('input', function() {
      if (!slugManuallyEdited) {
        slugInput.value = this.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9\s-]/g, '')
          .replace(/[\s]+/g, '-')
          .replace(/-+/g, '-')
          .substring(0, 100);
      }
    });
  }

  // ── Settings tabs ─────────────────────────────────────────────────────────
  const settingsTabs = document.querySelectorAll('.settings-tab');
  if (settingsTabs.length) {
    settingsTabs.forEach(tab => {
      tab.addEventListener('click', function() {
        settingsTabs.forEach(t => t.classList.remove('settings-tab--active'));
        this.classList.add('settings-tab--active');
        const target = this.dataset.group;
        document.querySelectorAll('.settings-group').forEach(g => {
          g.classList.toggle('settings-group--active', g.dataset.group === target);
        });
      });
    });
    // Activate first tab
    settingsTabs[0].click();
  }

})();
