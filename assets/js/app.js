document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('#sidebar');
  document.querySelector('[data-menu-toggle]')?.addEventListener('click', () => sidebar?.classList.toggle('is-open'));
  document.querySelectorAll('[data-dismiss]').forEach((button) => button.addEventListener('click', () => button.closest('.alert')?.remove()));
  document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
    const input = button.parentElement.querySelector('input');
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    button.textContent = input.type === 'password' ? 'lihat' : 'sembunyi';
  }));

  const categories = {
    akademik: ['Kompetisi pemrograman', 'Karya tulis ilmiah', 'Olimpiade', 'Desain UI/UX', 'Penghargaan makalah terbaik', 'Inovasi'],
    nonakademik: ['Olahraga', 'Seni dan budaya', 'Kewirausahaan', 'Kepemimpinan', 'Minat dan bakat'],
  };
  const category = document.querySelector('#category');
  const subcategory = document.querySelector('#subcategory');
  const updateSubcategory = () => {
    if (!category || !subcategory) return;
    const selected = subcategory.dataset.current || subcategory.value;
    subcategory.replaceChildren(new Option('Pilih subkategori', ''));
    (categories[category.value] || []).forEach((item) => subcategory.add(new Option(item, item, false, item === selected)));
    subcategory.dataset.current = '';
  };
  category?.addEventListener('change', updateSubcategory);
  if (category && subcategory) updateSubcategory();

  document.querySelectorAll('[data-review-form]').forEach((form) => {
    const pubs = form.querySelector('[data-publication-fields]');
    const reject = form.querySelector('[data-rejection-field]');
    const note = form.querySelector('[data-rejection-note]');
    const urls = [...form.querySelectorAll('[data-pub-url]')];
    const date = form.querySelector('[data-pub-date]');
    const updateDecision = () => {
      const choice = form.querySelector('[name="keputusan"]:checked')?.value;
      const isPublish = choice === 'terbit';
      const isReject = choice === 'tolak';
      if (pubs) pubs.hidden = !isPublish;
      if (reject) reject.hidden = !isReject;
      urls.forEach((field) => field.required = isPublish && field === urls[0]);
      const selects = [...(pubs?.querySelectorAll('select') || [])];
      selects.forEach((field) => field.required = isPublish && field === selects[0]);
      if (date) date.required = isPublish;
      if (note) note.required = isReject;
    };
    form.querySelectorAll('[data-decision]').forEach((radio) => radio.addEventListener('change', updateDecision));
    updateDecision();
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  }));
});
