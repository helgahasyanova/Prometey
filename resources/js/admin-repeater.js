/**
 * Админский UI повторителя (тип поля `prometey_repeater`).
 *
 * Добавление / удаление / перестановка строк и выбор изображения из медиатеки
 * WordPress. Значение уезжает на сервер обычным POST'ом: имена вложенных полей
 * уже содержат индекс строки, а PHP-обработчик типа поля собирает массив.
 *
 * Файл подключается только в админке (см. `input_admin_enqueue_scripts` в
 * RepeaterField.php), поэтому в Vite-сборку фронтенда не входит.
 */
(function () {
  'use strict';

  /**
   * Открывает медиатеку и отдаёт выбранный attachment в callback.
   */
  function pickImage(onSelect) {
    if (!window.wp || !window.wp.media) {
      return;
    }

    var frame = window.wp.media({
      title: 'Выберите изображение',
      button: { text: 'Использовать изображение' },
      library: { type: 'image' },
      multiple: false
    });

    frame.on('select', function () {
      var attachment = frame.state().get('selection').first().toJSON();
      onSelect(attachment);
    });

    frame.open();
  }

  /**
   * Ставит превью картинки в контейнер строки.
   */
  function setImagePreview(container, url) {
    var preview = container.querySelector('.prometey-repeater__image-preview');

    if (!preview) {
      return;
    }

    if (url) {
      preview.innerHTML = '<img src="' + url + '" alt="">';
    } else {
      preview.innerHTML = '<span class="prometey-repeater__image-empty">Нет изображения</span>';
    }
  }

  /**
   * Обработчик выбора изображения в строке.
   */
  function handleImageSelect(button) {
    var container = button.closest('.prometey-repeater__image');
    var input = container ? container.querySelector('.prometey-repeater__image-id') : null;

    if (!input) {
      return;
    }

    pickImage(function (attachment) {
      input.value = attachment.id || '';
      var sizes = attachment.sizes || {};
      var url = (sizes.medium && sizes.medium.url) || (sizes.thumbnail && sizes.thumbnail.url) || attachment.url || '';
      setImagePreview(container, url);
    });
  }

  /**
   * Очищает изображение в строке.
   */
  function handleImageClear(button) {
    var container = button.closest('.prometey-repeater__image');
    var input = container ? container.querySelector('.prometey-repeater__image-id') : null;

    if (!input) {
      return;
    }

    input.value = '';
    setImagePreview(container, '');
  }

  /**
   * Добавляет строку в конец списка.
   */
  function addRow(repeater) {
    var template = repeater.querySelector('.prometey-repeater__template');
    var rows = repeater.querySelector('.prometey-repeater__rows');

    if (!template || !rows) {
      return;
    }

    var index = parseInt(repeater.getAttribute('data-next-index') || '0', 10);
    var html = template.innerHTML.split('__INDEX__').join(String(index));

    var wrapper = document.createElement('div');
    wrapper.innerHTML = html.trim();

    var row = wrapper.firstElementChild;
    if (row) {
      rows.appendChild(row);
    }

    repeater.setAttribute('data-next-index', String(index + 1));
  }

  /**
   * Переставляет строку вверх или вниз.
   */
  function moveRow(row, direction) {
    if (direction < 0 && row.previousElementSibling) {
      row.parentNode.insertBefore(row, row.previousElementSibling);
    } else if (direction > 0 && row.nextElementSibling) {
      row.parentNode.insertBefore(row.nextElementSibling, row);
    }
  }

  /**
   * Навешивает обработчики на один повторитель.
   */
  function initRepeater(repeater) {
    var addButton = repeater.querySelector('.prometey-repeater__add');

    if (addButton) {
      addButton.addEventListener('click', function () {
        addRow(repeater);
      });
    }

    repeater.addEventListener('click', function (event) {
      var target = event.target;

      if (target.closest('.prometey-repeater__remove')) {
        var row = target.closest('.prometey-repeater__row');
        if (row) {
          row.parentNode.removeChild(row);
        }
        return;
      }

      if (target.closest('.prometey-repeater__up')) {
        moveRow(target.closest('.prometey-repeater__row'), -1);
        return;
      }

      if (target.closest('.prometey-repeater__down')) {
        moveRow(target.closest('.prometey-repeater__row'), 1);
        return;
      }

      if (target.closest('.prometey-repeater__image-select')) {
        handleImageSelect(target.closest('.prometey-repeater__image-select'));
        return;
      }

      if (target.closest('.prometey-repeater__image-clear')) {
        handleImageClear(target.closest('.prometey-repeater__image-clear'));
        return;
      }

      var toggle = target.closest('.prometey-repeater__select-toggle');
      if (toggle) {
        var wrap = toggle.closest('.prometey-repeater__select');
        var list = wrap.querySelector('.prometey-repeater__select-list');
        fillSelectList(repeater, wrap, list);
        closeSelects(repeater, list);
        list.hidden = !list.hidden;
        if (!list.hidden) {
          list.querySelector('.prometey-repeater__select-search').focus();
        }
        return;
      }

      var option = target.closest('.prometey-repeater__select-option');
      if (option) {
        var box = option.closest('.prometey-repeater__select');
        box.querySelector('input[type="hidden"]').value = option.getAttribute('data-value');
        box.querySelector('.prometey-repeater__select-label').textContent = option.getAttribute('data-label');
        box.querySelector('.prometey-repeater__select-icon').innerHTML = option.querySelector('.prometey-repeater__select-icon').innerHTML;
        box.querySelector('.prometey-repeater__select-list').hidden = true;
      }
    });

    repeater.addEventListener('input', function (event) {
      var search = event.target.closest('.prometey-repeater__select-search');

      if (!search) {
        return;
      }

      var query = search.value.trim().toLowerCase();

      search.parentElement.querySelectorAll('.prometey-repeater__select-option').forEach(function (item) {
        var hit = !query || item.getAttribute('data-value').indexOf(query) !== -1 || item.getAttribute('data-label').toLowerCase().indexOf(query) !== -1;
        item.hidden = !hit;
      });
    });
  }

  /**
   * Наполняет список иконок один раз: подписи из JSON, превью — файлы Lucide или инлайн-SVG.
   */
  function fillSelectList(repeater, wrap, list) {
    var items = list.querySelector('.prometey-repeater__select-items');

    if (items.childElementCount) {
      return;
    }

    var data = document.querySelector('.prometey-repeater__select-data[data-name="' + wrap.getAttribute('data-name') + '"]');

    if (!data) {
      return;
    }

    var payload = JSON.parse(data.textContent || '{}');
    var labels = payload.labels || {};
    var inline = payload.inline || {};
    var base = data.getAttribute('data-base');

    Object.keys(labels).forEach(function (name) {
      var option = document.createElement('button');
      option.type = 'button';
      option.className = 'prometey-repeater__select-option';
      option.setAttribute('data-value', name);
      option.setAttribute('data-label', labels[name]);

      var icon = document.createElement('span');
      icon.className = 'prometey-repeater__select-icon';

      if (inline[name]) {
        icon.innerHTML = inline[name];
      } else {
        var img = document.createElement('img');
        img.loading = 'lazy';
        img.src = base + name + '.svg';
        icon.appendChild(img);
      }

      var text = document.createElement('span');
      text.textContent = labels[name];

      option.appendChild(icon);
      option.appendChild(text);
      items.appendChild(option);
    });
  }

  /**
   * Закрывает открытые списки, кроме $keep.
   */
  function closeSelects(repeater, keep) {
    repeater.querySelectorAll('.prometey-repeater__select-list').forEach(function (list) {
      if (list !== keep) {
        list.hidden = true;
      }
    });
  }

  document.addEventListener('click', function (event) {
    if (!event.target.closest('.prometey-repeater__select')) {
      document.querySelectorAll('.prometey-repeater__select-list').forEach(function (list) {
        list.hidden = true;
      });
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.prometey-repeater').forEach(initRepeater);
  });
})();
