(() => {
  'use strict';

  const select = (selector, scope = document) => scope.querySelector(selector);
  const all = (selector, scope = document) => [...scope.querySelectorAll(selector)];
  const csrf = select('meta[name="csrf-token"]')?.content;
  const pageUrl = () => location.pathname + location.search;
  const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full', timeZone: 'Asia/Jakarta' });
  const monthFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' });
  const dateDisplay = date => dateFormat.format(new Date(date + 'T00:00:00+07:00'));
  const minutesInDay = time => {
    const [hours, minutes] = time.split(':').map(Number);
    return hours * 60 + minutes;
  };
  const formatClock = minutes => String(Math.floor(minutes / 60)).padStart(2, '0') + '.' + String(minutes % 60).padStart(2, '0');

  const menu = select('.menu-toggle');
  const mobileNav = select('#mobile-nav');
  if (menu && mobileNav) {
    const setMenu = open => {
      menu.setAttribute('aria-expanded', String(open));
      menu.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
      mobileNav.hidden = !open;
    };
    menu.addEventListener('click', () => setMenu(mobileNav.hidden));
    mobileNav.addEventListener('click', event => { if (event.target.closest('a')) setMenu(false); });
    window.addEventListener('keydown', event => { if (event.key === 'Escape' && !mobileNav.hidden) { setMenu(false); menu.focus(); } });
  }

  const sidebarToggle = select('[data-sidebar-toggle]');
  const sidebarNav = select('[data-sidebar-nav]');
  sidebarToggle?.addEventListener('click', () => {
    const open = sidebarToggle.getAttribute('aria-expanded') !== 'true';
    sidebarToggle.setAttribute('aria-expanded', String(open));
    sidebarNav?.classList.toggle('is-open', open);
  });

  all('[data-password-toggle]').forEach(button => button.addEventListener('click', () => {
    const field = document.getElementById(button.dataset.passwordToggle);
    if (!field) return;
    const show = field.type === 'password';
    field.type = show ? 'text' : 'password';
    button.textContent = show ? 'Sembunyikan' : 'Lihat';
    button.setAttribute('aria-pressed', String(show));
  }));
  const register = select('[data-register-form]');
  register?.addEventListener('change', event => {
    if (event.target.name === 'role') {
      select('[data-register-submit]', register).textContent = event.target.value === 'pemilik_toko'
        ? 'Daftar sebagai pemilik usaha' : 'Daftar sebagai pembeli';
    }
  });
  all('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
  all('[data-catalog-filter] form select, form[data-catalog-filter] select, [data-booking-status-filter]').forEach(f => {
    f.addEventListener('change', () => f.form.requestSubmit());
  });
  all('input[type="file"][data-upload-preview]').forEach(field => {
    const preview = select('[data-image-preview]', field.closest('.field') || field.parentElement);
    if (!preview) return;
    const original = [...preview.childNodes];
    let lastUrl;
    field.addEventListener('change', () => {
      if (lastUrl) URL.revokeObjectURL(lastUrl);
      lastUrl = null;
      const file = field.files[0];
      if (!file) {
        preview.replaceChildren(...original);
        preview.classList.toggle('has-image', Boolean(select('img', preview)));
        field.setCustomValidity('');
        return;
      }
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        preview.replaceChildren(...original);
        preview.classList.toggle('has-image', Boolean(select('img', preview)));
        field.setCustomValidity('Gunakan JPG, PNG, atau WebP maksimal 5 MB.');
        field.reportValidity();
        return;
      }
      field.setCustomValidity('');
      lastUrl = URL.createObjectURL(file);
      const image = document.createElement('img');
      image.src = lastUrl;
      image.alt = 'Pratinjau foto yang dipilih';
      preview.replaceChildren(image);
      preview.classList.add('has-image');
    });
  });

  const dialog = select('#confirm-dialog');
  const dialogForm = dialog && select('form', dialog);
  const confirmButton = select('#dialog-confirm');
  let confirmAction = null;
  if (dialogForm && typeof dialog.showModal === 'function') {
    dialogForm.addEventListener('submit', event => {
      if (event.submitter !== confirmButton) return;
      event.preventDefault();
      confirmAction?.(confirmButton);
    });
    dialog.addEventListener('close', () => {
      confirmAction = null;
      window.LapakBaeMotion?.resumeScroll();
    });
    dialog.addEventListener('cancel', event => {
      if (dialog.getAttribute('aria-busy') === 'true') event.preventDefault();
    });
  }

  function ask(title, content, label, action, rows = []) {
    if (!dialog || typeof dialog.showModal !== 'function') {
      if (window.confirm(title + '\n' + content)) action(null);
      return;
    }
    select('#dialog-title').textContent = title;
    const body = select('#dialog-description');
    body.replaceChildren();
    if (rows.length) {
      const list = document.createElement('dl');
      list.className = 'dialog-order';
      for (const [key, value] of rows) {
        const row = document.createElement('div');
        const term = document.createElement('dt');
        const definition = document.createElement('dd');
        term.textContent = key;
        definition.textContent = value;
        row.append(term, definition);
        list.append(row);
      }
      body.append(list);
    }
    const paragraph = document.createElement('p');
    paragraph.textContent = content;
    body.append(paragraph);
    confirmButton.textContent = label;
    confirmAction = action;
    window.LapakBaeMotion?.pauseScroll();
    dialog.showModal();
  }

  function flagBusy(button, label) {
    if (!button) return () => {};
    const contents = [...button.childNodes];
    const indicator = document.createElement('span');
    const message = document.createElement('span');
    indicator.className = 'canopy-mark busy-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    indicator.append(...Array.from({ length: 3 }, () => document.createElement('i')));
    message.textContent = label;
    message.setAttribute('role', 'status');
    button.replaceChildren(indicator, message);
    button.disabled = true;
    button.classList.add('is-busy');
    return () => {
      button.replaceChildren(...contents);
      button.disabled = false;
      button.classList.remove('is-busy');
    };
  }

  function announceFailure(message, host) {
    const feedback = document.createElement('p');
    feedback.className = 'alert alert-danger';
    feedback.dataset.submitError = '';
    feedback.setAttribute('role', 'alert');
    feedback.tabIndex = -1;
    feedback.textContent = message;
    select('[data-submit-error]', host)?.remove();
    host.prepend(feedback);
    feedback.focus();
  }

  async function submit(form, button, submitter = null) {
    if (form.dataset.submitting === 'true') return;
    const inDialog = button && dialog?.contains(button);
    const busyScope = inDialog ? dialog : form;
    const data = submitter ? new FormData(form, submitter) : new FormData(form);
    form.dataset.submitting = 'true';
    busyScope.setAttribute('aria-busy', 'true');
    const recover = flagBusy(button, form.dataset.busyLabel || 'Menyimpan…');
    const otherControls = inDialog ? all('button:not(:disabled)', dialogForm) : [];
    otherControls.forEach(control => { control.disabled = true; });
    const reset = () => {
      delete form.dataset.submitting;
      busyScope.removeAttribute('aria-busy');
      recover();
      otherControls.forEach(control => { control.disabled = false; });
    };
    window.addEventListener('pagehide', reset, { once: true });
    try {
      const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      const result = await response.json();
      if (!response.ok || typeof result.location !== 'string' || !/^\/app\/views\//.test(result.location)) {
        throw new Error('Respons tidak valid.');
      }
      location.assign(result.location);
    } catch {
      window.removeEventListener('pagehide', reset);
      reset();
      const host = inDialog ? dialogForm : (form.isConnected ? form : select('main'));
      if (host) announceFailure('Belum dapat memastikan hasilnya. Muat ulang untuk memeriksa status, atau coba lagi.', host);
    }
  }

  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method !== 'post'
      || event.submitter?.getAttribute('formmethod') === 'get' || event.defaultPrevented) return;
    event.preventDefault();
    if (form.hasAttribute('data-booking-form')) {
      const data = new FormData(form);
      if (!data.get('tanggal_booking') || !data.get('jam_mulai')) {
        announceFailure('Pilih tanggal dan jam layanan yang tersedia.', form);
        return;
      }
      const label = dateDisplay(data.get('tanggal_booking'));
      const startTime = minutesInDay(String(data.get('jam_mulai')));
      const finishTime = startTime + Number(form.dataset.duration);
      ask('Tinjau pesanan', 'Bayar tunai langsung ke penyedia setelah jasa selesai.', 'Kirim pesanan',
        button => submit(form, button ?? event.submitter, event.submitter), [
          ['Jasa', form.dataset.serviceName],
          ['Penyedia', form.dataset.storeName],
          ['Jadwal', label + ' · ' + formatClock(startTime) + '–' + formatClock(finishTime) + ' WIB'],
          ['Pemesan', data.get('nama_pemesan') + ' · ' + data.get('no_telepon')],
          ['Alamat', String(data.get('alamat_layanan'))],
          ['Total jasa', form.dataset.priceLabel],
        ]);
      return;
    }
    submit(form, event.submitter, event.submitter);
  });
  all('[data-booking-button-label]').forEach(label => { label.textContent = 'Tinjau pesanan'; });

  document.addEventListener('click', event => {
    const button = event.target.closest('button[data-status-action], button[data-next-record-status]');
    if (!button || button.disabled || button.hidden) return;
    const row = button.closest('[data-record-id], [data-booking-id]');
    let data;
    let action;
    if (button.dataset.nextStatus && row?.dataset.bookingId) {
      action = '/actions/booking-status';
      data = { id: row.dataset.bookingId, status: button.dataset.nextStatus };
    } else if (button.dataset.nextRecordStatus && row?.dataset.recordId) {
      const record = row.dataset.recordId.match(/^([a-z_]+)-(\d+)$/);
      if (!record) return;
      action = '/actions/record-status';
      data = { type: record[1], id: record[2], status: button.dataset.nextRecordStatus };
    }
    if (!action) return;
    const form = document.createElement('form');
    form.method = 'post';
    form.action = action;
    form.dataset.busyLabel = 'Memperbarui status…';
    for (const [key, value] of Object.entries({ ...data, csrf_token: csrf, return_to: pageUrl() })) {
      const field = document.createElement('input');
      field.type = 'hidden';
      field.name = key;
      field.value = value;
      form.append(field);
    }
    ask(button.dataset.title || 'Ubah status?', button.dataset.confirm || 'Simpan perubahan status ini?',
      button.dataset.confirmLabel || 'Konfirmasi', control => submit(form, control ?? button));
  });

  function updateSummary(form) {
    const selected = select('[name="jam_mulai"]:checked, [name="jam_mulai"][type="hidden"]', form);
    const finish = select('[data-summary-end]', document);
    if (!finish) return;
    const estimate = finish.closest('[data-finish-estimate]');
    if (estimate) estimate.hidden = !selected;
    if (!selected) {
      finish.textContent = 'Belum dipilih';
      return;
    }
    finish.textContent = formatClock(minutesInDay(selected.value) + Number(form.dataset.duration || 0));
  }

  all('form[data-slot-form]').forEach(form => {
    const date = select('input[type="date"][name="tanggal_booking"]', form);
    const grid = select('[data-slot-grid]', form);
    if (!date || !grid) return;
    const note = select('[data-slot-message]', form);
    const month = select('[data-slot-month]', form);
    const submitButton = select('[data-booking-entry-button]', form);
    let request;
    function activateDay(day) {
      all('[data-quick-dates] [data-date]', form).forEach(chip => {
        const active = chip.dataset.date === day;
        chip.classList.toggle('is-selected', active);
        if (active) chip.setAttribute('aria-current', 'date');
        else chip.removeAttribute('aria-current');
      });
    }
    async function quote(day) {
      if (!day || !date.validity.valid) return;
      request?.abort();
      request = new AbortController();
      const signal = request.signal;
      activateDay(day);
      if (month) month.textContent = monthFormat.format(new Date(day + 'T00:00:00+07:00'));
      grid.setAttribute('aria-busy', 'true');
      all('input', grid).forEach(input => { input.disabled = true; input.checked = false; });
      if (submitButton) submitButton.disabled = true;
      if (note) note.textContent = 'Memeriksa jadwal…';
      try {
        const parameters = new URLSearchParams({ service_id: form.dataset.serviceId, date: day });
        const response = await fetch('/api/slots?' + parameters, { signal });
        const result = await response.json();
        if (signal.aborted) return;
        grid.replaceChildren();
        for (const slot of result.slots) {
          const label = document.createElement('label');
          const input = document.createElement('input');
          const time = document.createElement('span');
          label.className = 'slot-option';
          input.type = 'radio';
          input.name = 'jam_mulai';
          input.value = slot.time;
          input.required = slot.available;
          input.disabled = !slot.available;
          time.textContent = slot.time.replace(':', '.');
          label.append(input, time);
          grid.append(label);
        }
        if (note) note.textContent = result.message || dateDisplay(day) + ' · WIB';
      } catch (error) {
        if (error.name !== 'AbortError' && note) note.textContent = 'Jadwal tidak dapat dimuat. Pilih tanggal lagi untuk mencoba ulang.';
      } finally {
        if (!signal.aborted) { grid.removeAttribute('aria-busy'); updateSummary(form); }
      }
    }
    date.addEventListener('change', () => quote(date.value));
    all('[data-quick-dates] [data-date]', form).forEach(link => link.addEventListener('click', event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      date.value = link.dataset.date;
      quote(date.value);
    }));
    form.addEventListener('change', event => {
      if (event.target.name === 'jam_mulai') {
        if (submitButton) submitButton.disabled = false;
        updateSummary(form);
      }
    });
    updateSummary(form);
  });

  function pagedItems(items, options) {
    const { size, nav, status, empty, matches } = options;
    let page = 1;
    function paint() {
      const shown = items.filter(matches);
      const count = Math.max(1, Math.ceil(shown.length / size));
      page = Math.min(page, count);
      const start = (page - 1) * size;
      const visible = new Set(shown.slice(start, start + size));
      items.forEach(item => { item.hidden = !visible.has(item); });
      if (empty) empty.hidden = shown.length > 0;
      if (status) status.textContent = shown.length ? (start + 1) + '–' + Math.min(shown.length, start + size) + ' dari ' + shown.length : '0 hasil';
      if (!nav) return;
      nav.replaceChildren();
      if (count <= 1) return;
      const list = document.createElement('ul');
      list.className = 'pagination';
      nav.append(list);
      function control(label, destination, options = {}) {
        const li = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'page-link';
        button.textContent = label;
        button.disabled = options.disabled ?? false;
        if (options.current) { li.classList.add('active'); button.setAttribute('aria-current', 'page'); }
        button.addEventListener('click', () => { page = destination; paint(); select('[aria-current="page"]', nav)?.focus(); });
        li.append(button);
        list.append(li);
      }
      control('Sebelumnya', page - 1, { disabled: page === 1 });
      for (let i = Math.max(1, page - 2); i <= Math.min(count, page + 2); ++i) control(String(i), i, { current: i === page });
      control('Berikutnya', page + 1, { disabled: page === count });
    }
    return () => { page = 1; paint(); };
  }

  const normalized = value => String(value ?? '').toLocaleLowerCase('id').trim();
  all('.table-panel').forEach(panel => {
    const search = select('[data-table-search]', panel);
    const filter = select('[data-table-status-filter]', panel);
    const rows = all('tbody tr', panel);
    if (!rows.length) return;
    if (search) search.value = new URLSearchParams(location.search).get('q') || '';
    const render = pagedItems(rows, {
      size: 10, nav: select('[data-table-pagination]', panel), status: select('[data-table-count]', panel),
      empty: select('[data-table-empty]', panel),
      matches: row => normalized(row.textContent).includes(normalized(search?.value))
        && (!filter?.value || row.dataset.status === filter.value),
    });
    search?.addEventListener('input', render);
    filter?.addEventListener('change', render);
    render();
  });

  all('[data-booking-list]').forEach(list => {
    const scope = list.closest('section');
    const filter = select('[data-filter-status]', scope);
    const render = pagedItems(all('[data-booking-id]', list), {
      size: 10, nav: select('[data-pagination]', scope), empty: select('[data-empty]', scope),
      matches: card => !filter?.value || card.dataset.status === filter.value,
    });
    filter?.addEventListener('change', render);
    render();
  });
})();
