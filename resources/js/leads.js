import { Notyf } from 'notyf';

function notifier() {
  if (window.notyf) {
    return window.notyf;
  }

  window.notyf = new Notyf({ duration: 4000, position: { x: 'right', y: 'bottom' } });

  return window.notyf;
}

async function send(form) {
  const data = new FormData(form);
  data.set('page', window.location.href);

  if (String(data.get('phone') || '').replace(/\D/g, '').length < 11) {
    notifier().error('Укажите номер из 11 цифр');
    return;
  }

  if (data.has('name') && ! String(data.get('name')).trim()) {
    notifier().error('Укажите имя');
    return;
  }

  const button = form.querySelector('[type="submit"]');

  if (button) {
    button.disabled = true;
  }

  try {
    const response = await fetch(form.getAttribute('action') || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
    });
    const json = await response.json().catch(() => null);

    if (response.ok && json && json.success) {
      notifier().success('Заявка отправлена! Дежурный врач свяжется с вами в течение 3 минут.');
      form.reset();

      const modal = form.closest('.modal');

      if (modal && window.MicroModal) {
        window.MicroModal.close(modal.id);
      }

      return;
    }

    notifier().error((json && json.data && json.data.message) || 'Не удалось отправить. Позвоните в клинику.');
  } catch (error) {
    notifier().error('Не удалось отправить. Позвоните в клинику.');
  } finally {
    if (button) {
      button.disabled = false;
    }
  }
}

document.addEventListener('submit', (event) => {
  const form = event.target;

  if (! (form instanceof HTMLFormElement) || ! form.hasAttribute('data-lead-form')) {
    return;
  }

  event.preventDefault();
  event.stopImmediatePropagation();

  if (form.dataset.leadBusy === '1') {
    return;
  }

  form.dataset.leadBusy = '1';
  send(form).finally(() => { delete form.dataset.leadBusy; });
}, true);
