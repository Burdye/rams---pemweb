// Mengatur interaksi antarmuka seperti menu, notifikasi, dan formulir.
document.addEventListener('DOMContentLoaded', initializeApp);

function initializeApp() {
  initializeSidebar();
  initializeAlerts();
  initializeDashboardFilters();
  initializePasswordToggles();
  initializeSubcategoryOptions();
  initializeReviewForms();
  initializeConfirmationForms();
  initializeUserMenu();
  initializeCreateStaffDialog();
}

function initializeCreateStaffDialog() {
  const dialog = document.querySelector('[data-create-staff-dialog]');
  const openButton = document.querySelector('[data-open-create-staff]');
  const closeButton = document.querySelector('[data-close-create-staff]');

  if (!dialog) return;

  function openDialog() {
    if (!dialog.open) dialog.showModal();

    const firstField = dialog.querySelector('input:not([type="hidden"])');
    if (firstField) firstField.focus();
  }

  if (openButton) {
    openButton.addEventListener('click', openDialog);
  }

  if (closeButton) {
    closeButton.addEventListener('click', function closeCreateStaffDialog() {
      dialog.close();
    });
  }

  dialog.addEventListener('click', function closeOnBackdrop(event) {
    if (event.target === dialog) dialog.close();
  });

  dialog.addEventListener('close', function returnFocusToTrigger() {
    if (openButton) openButton.focus();
  });

  if (window.location.hash === `#${dialog.id}`) openDialog();
}

function initializeSidebar() {
  const sidebar = document.querySelector('#sidebar');
  const menuToggle = document.querySelector('[data-menu-toggle]');

  if (!menuToggle) return;

  menuToggle.addEventListener('click', function toggleSidebar() {
    if (sidebar) sidebar.classList.toggle('is-open');
  });
}

function initializeAlerts() {
  document.querySelectorAll('.toast-alert').forEach(function scheduleAlertDismissal(alert) {
    window.setTimeout(function hideToast() {
      dismissToast(alert);
    }, 5500);
  });

  const dismissButtons = document.querySelectorAll('[data-dismiss]');

  dismissButtons.forEach(function addDismissHandler(button) {
    button.addEventListener('click', function handleDismissClick() {
      const alert = button.closest('.alert');
      if (alert && alert.classList.contains('toast-alert')) {
        dismissToast(alert);
      } else if (alert) {
        alert.remove();
      }
    });
  });
}

function dismissToast(alert) {
  if (!alert || alert.dataset.closing === 'true') return;

  alert.dataset.closing = 'true';
  alert.classList.add('is-hiding');
  window.setTimeout(function removeAlert() {
    alert.remove();
  }, 200);
}

function initializeDashboardFilters() {
  const filters = document.querySelectorAll('[data-submit-on-change]');

  filters.forEach(function submitDashboardFilterOnChange(select) {
    select.addEventListener('change', function submitDashboardFilter() {
      const form = select.closest('form');
      if (form) form.requestSubmit();
    });
  });
}

function initializePasswordToggles() {
  const passwordButtons = document.querySelectorAll('[data-password-toggle]');

  passwordButtons.forEach(function addPasswordHandler(button) {
    button.addEventListener('click', function togglePassword() {
      const input = button.parentElement.querySelector('input');
      if (!input) return;

      input.type = input.type === 'password' ? 'text' : 'password';
      button.textContent = input.type === 'password' ? 'lihat' : 'sembunyi';
    });
  });
}

function initializeSubcategoryOptions() {
  const categories = {
    akademik: [
      'Kompetisi pemrograman',
      'Karya tulis ilmiah',
      'Olimpiade',
      'Desain UI/UX',
      'Penghargaan makalah terbaik',
      'Inovasi',
    ],
    nonakademik: [
      'Olahraga',
      'Seni dan budaya',
      'Kewirausahaan',
      'Kepemimpinan',
      'Minat dan bakat',
    ],
  };

  const category = document.querySelector('#category');
  const subcategory = document.querySelector('#subcategory');

  function updateSubcategory() {
    if (!category || !subcategory) return;

    const selected = subcategory.dataset.current || subcategory.value;
    subcategory.replaceChildren(new Option('Pilih subkategori', ''));

    const options = categories[category.value] || [];
    options.forEach(function addSubcategory(item) {
      const option = new Option(item, item, false, item === selected);
      subcategory.add(option);
    });

    subcategory.dataset.current = '';
  }

  if (category) category.addEventListener('change', updateSubcategory);
  if (category && subcategory) updateSubcategory();
}

function initializeReviewForms() {
  const reviewForms = document.querySelectorAll('[data-review-form]');

  reviewForms.forEach(function initializeReviewForm(form) {
    const publications = form.querySelector('[data-publication-fields]');
    const rejectionField = form.querySelector('[data-rejection-field]');
    const rejectionNote = form.querySelector('[data-rejection-note]');
    const urls = Array.from(form.querySelectorAll('[data-pub-url]'));
    const date = form.querySelector('[data-pub-date]');

    function updateDecision() {
      const choice = form.querySelector('[name="keputusan"]:checked');
      const decision = choice ? choice.value : undefined;
      const isPublish = decision === 'terbit';
      const isReject = decision === 'tolak';

      if (publications) publications.hidden = !isPublish;
      if (rejectionField) rejectionField.hidden = !isReject;

      urls.forEach(function updateUrlRequirement(field) {
        field.required = isPublish && field === urls[0];
      });

      const selects = publications
        ? Array.from(publications.querySelectorAll('select'))
        : [];

      selects.forEach(function updateSelectRequirement(field) {
        field.required = isPublish && field === selects[0];
      });

      if (date) date.required = isPublish;
      if (rejectionNote) rejectionNote.required = isReject;
    }

    const decisionInputs = form.querySelectorAll('[data-decision]');
    decisionInputs.forEach(function addDecisionHandler(radio) {
      radio.addEventListener('change', updateDecision);
    });

    updateDecision();
  });
}

function initializeConfirmationForms() {
  const confirmationForms = document.querySelectorAll('form[data-confirm]');

  confirmationForms.forEach(function addConfirmationHandler(form) {
    form.addEventListener('submit', confirmFormSubmission);
  });
}

function confirmFormSubmission(event) {
  const form = event.currentTarget;

  if (!window.confirm(form.dataset.confirm)) {
    event.preventDefault();
  }
}

function initializeUserMenu() {
  const toggle = document.querySelector('[data-user-menu-toggle]');
  const menu = document.querySelector('[data-user-menu]');

  if (!toggle || !menu) return;

  function closeMenu() {
    menu.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
  }

  function toggleMenu() {
    const isOpen = toggle.getAttribute('aria-expanded') === 'true';
    menu.hidden = isOpen;
    toggle.setAttribute('aria-expanded', String(!isOpen));
  }

  function closeMenuOnOutsideClick(event) {
    if (!menu.contains(event.target) && !toggle.contains(event.target)) {
      closeMenu();
    }
  }

  function closeMenuOnEscape(event) {
    if (event.key !== 'Escape') return;

    closeMenu();
    toggle.focus();
  }

  toggle.addEventListener('click', toggleMenu);
  document.addEventListener('click', closeMenuOnOutsideClick);
  document.addEventListener('keydown', closeMenuOnEscape);
}
