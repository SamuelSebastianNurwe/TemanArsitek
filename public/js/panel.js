// Perilaku kecil panel: drawer sidebar admin (layar sempit) dan modal <dialog>.
// Halaman tetap bisa dipakai tanpa JavaScript.
document.addEventListener('DOMContentLoaded', () => {
  const shell = document.querySelector('[data-admin-shell]');
  const toggle = document.querySelector('[data-nav-toggle]');

  if (shell && toggle) {
    const setOpen = (open) => {
      shell.classList.toggle('is-nav-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      if (open) {
        shell.querySelector('#admin-sidebar a, #admin-sidebar button')?.focus();
      }
    };

    toggle.addEventListener('click', () => setOpen(!shell.classList.contains('is-nav-open')));
    shell.querySelectorAll('[data-nav-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && shell.classList.contains('is-nav-open')) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    const dialog = document.getElementById(trigger.dataset.modalOpen);
    if (!dialog || typeof dialog.showModal !== 'function') {
      return; // tanpa dukungan <dialog>: tautan cadangan tetap berjalan
    }
    trigger.addEventListener('click', (event) => {
      event.preventDefault();
      dialog.showModal();
    });
  });

  document.querySelectorAll('dialog.modal').forEach((dialog) => {
    dialog.querySelectorAll('[data-modal-close]').forEach((btn) => btn.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        dialog.close();
      }
    });
    if (dialog.hasAttribute('data-open-on-load') && typeof dialog.showModal === 'function') {
      dialog.showModal();
    }
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  document.querySelectorAll('input[type="file"][data-file-label]').forEach((input) => {
    const label = document.getElementById(input.dataset.fileLabel);
    input.addEventListener('change', () => {
      if (label && input.files.length) {
        label.textContent = input.files[0].name;
      }
    });
  });
});
