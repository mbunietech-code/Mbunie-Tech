/* ── Dialogs and toasts (SweetAlert2) ─────────────────────── */
const toast = (icon, title) => Swal.fire({
  toast: true,
  position: 'top-end',
  icon,
  titleText: title,
  showConfirmButton: false,
  showCloseButton: true,
  timer: icon === 'success' ? 3500 : 6000,
  timerProgressBar: true,
});

const confirmAction = async (text, confirmText) => (await Swal.fire({
  icon: 'warning',
  titleText: 'Please confirm',
  text,
  showCancelButton: true,
  reverseButtons: true,
  focusCancel: true,
  confirmButtonText: confirmText,
  buttonsStyling: false,
  customClass: { confirmButton: 'btn', cancelButton: 'btn alt' },
})).isConfirmed;

document.addEventListener('submit', (event) => {
  const form = event.target;
  const message = form.dataset.confirm;
  if (message && !form.dataset.confirmed) {
    event.preventDefault();
    const { submitter } = event;
    confirmAction(message, submitter?.textContent.trim() || 'Continue').then((ok) => {
      if (!ok) return;
      form.dataset.confirmed = '1';
      form.requestSubmit(submitter);
      delete form.dataset.confirmed;
    });
    return;
  }
  // Stop an accidental second click sending the form twice.
  if (form.method === 'post') {
    form.querySelectorAll('button').forEach((button) => setTimeout(() => (button.disabled = true), 0));
  }
});

/* The server's own result message, repeated as a toast so it is not missed. */
const flash = document.querySelector('.flash:not(.warn)');
if (flash) {
  const lines = flash.children.length ? [...flash.children].map((line) => line.textContent) : [flash.textContent];
  toast(flash.classList.contains('bad') ? 'error' : 'success', lines.join(' ').trim());
}

document.querySelector('.menu-toggle')?.addEventListener('click', (event) => {
  const open = document.body.classList.toggle('nav-open');
  event.currentTarget.setAttribute('aria-expanded', String(open));
});

/* Search box that narrows the website section tiles. */
document.querySelector('[data-filter]')?.addEventListener('input', (event) => {
  const term = event.target.value.trim().toLowerCase();
  document.querySelectorAll(event.target.dataset.filter).forEach((tile) => {
    tile.hidden = !tile.dataset.section.includes(term);
  });
  document.querySelectorAll('[data-section-group]').forEach((group) => {
    group.hidden = !group.querySelector('[data-section]:not([hidden])');
  });
});

/* ── Website content editor ───────────────────────────────── */
const editor = document.querySelector('form[data-dirty]');

if (editor) {
  let dirty = false;
  let added = 0;
  const bar = editor.querySelector('.savebar');

  const markDirty = () => {
    dirty = true;
    bar.classList.add('dirty');
    bar.querySelector('[data-dirty-note]').textContent = 'You have unpublished changes';
  };

  window.addEventListener('beforeunload', (event) => {
    if (dirty) event.preventDefault();
  });
  editor.addEventListener('submit', () => {
    dirty = false;
  });

  const countItems = (repeater) => {
    const list = repeater.querySelector(':scope > [data-items]');
    repeater.querySelector(':scope > .repeater-head [data-count]').textContent = String(list.children.length);
  };

  editor.addEventListener('input', (event) => {
    if (event.target.type === 'file') return;
    markDirty();

    // Keep an entry's heading in step with what is typed.
    const item = event.target.closest('[data-item]');
    const title = item?.querySelector(':scope > summary [data-title]');
    if (title && event.target.name?.endsWith(title.dataset.source)) {
      title.textContent = event.target.value.trim() || title.dataset.empty;
    }

    const preview = event.target.closest('[data-image]')?.querySelector('img');
    if (preview) {
      preview.src = event.target.value;
      preview.hidden = !event.target.value;
    }
  });

  editor.addEventListener('click', async (event) => {
    const add = event.target.closest('[data-add]');
    if (add) {
      const repeater = add.closest('[data-repeater]');
      const key = `n${Date.now()}${added++}`;
      const holder = document.createElement('div');
      holder.innerHTML = repeater.querySelector(':scope > template').innerHTML.replaceAll(repeater.dataset.token, key);
      const item = holder.firstElementChild;
      // Copies of the template need their own ids so labels keep working.
      item.querySelectorAll('[id]').forEach((field) => {
        const label = item.querySelector(`label[for="${field.id}"]`);
        field.id += key;
        if (label) label.htmlFor = field.id;
      });
      repeater.querySelector(':scope > [data-items]').append(item);
      countItems(repeater);
      markDirty();
      item.querySelector('input:not([type=hidden]):not([type=checkbox]), textarea')?.focus();
      return;
    }

    const move = event.target.closest('[data-move]');
    const remove = event.target.closest('[data-remove]');
    if (move || remove) {
      event.preventDefault(); // Do not open or close the entry.
      const item = event.target.closest('[data-item]');
      const repeater = item.closest('[data-repeater]');
      if (remove) {
        if (!(await confirmAction('Remove this entry? It takes effect when you publish.', 'Remove'))) return;
        item.remove();
        countItems(repeater);
        toast('success', 'Entry removed. Publish to update the website.');
      } else {
        const up = move.dataset.move === '-1';
        const other = up ? item.previousElementSibling : item.nextElementSibling;
        if (!other) return;
        up ? other.before(item) : other.after(item);
        move.focus();
      }
      markDirty();
      return;
    }

    const clear = event.target.closest('[data-clear]');
    if (clear) {
      const field = clear.closest('[data-image]');
      field.querySelector('input[type=text]').value = '';
      field.querySelector('img').hidden = true;
      markDirty();
    }
  });

  editor.addEventListener('change', async (event) => {
    const input = event.target.closest('[data-upload]');
    if (!input || !input.files[0]) return;

    const field = input.closest('[data-image]');
    const status = field.querySelector('[data-upload-status]');
    const body = new FormData();
    body.append('file', input.files[0]);
    status.textContent = 'Uploading…';

    try {
      const response = await fetch(editor.dataset.uploadUrl, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': editor.querySelector('[name=_token]').value },
        body,
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'The upload failed.');

      const target = field.querySelector('input[type=text]');
      target.value = result.url;
      const preview = field.querySelector('img');
      preview.src = result.url;
      preview.hidden = false;
      status.textContent = 'Uploaded. Publish to use it.';
      toast('success', 'Picture uploaded. Publish to use it.');
      markDirty();
    } catch (error) {
      status.textContent = error.message;
      toast('error', error.message);
    } finally {
      input.value = '';
    }
  });

  // Show the first entry holding an error.
  editor.querySelector('.err')?.closest('details')?.setAttribute('open', '');
}
