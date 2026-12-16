<?php

namespace App\Fields;

/**
 * Повторитель строк для ACF (free).
 *
 * ACF PRO Repeater/Gallery/Flexible Content в бесплатной версии недоступны, а
 * контенту страницы услуг нужны редактируемые списки (карточки, тарифы,
 * вопросы, галерея). Этот тип поля закрывает ровно эту потребность: админ
 * добавляет, удаляет и переставляет строки, а значение сохраняется одним
 * сериализованным массивом в post meta.
 *
 * Как это работает:
 *  - `sub_fields` описывают колонки строки (text | text_raw | textarea | url |
 *    number | image | true_false). Описание задаётся в PHP при регистрации
 *    группы полей, редактор в админке его не настраивает — это осознанно:
 *    типы списков фиксированы шаблонами, а не собираются мышкой.
 *  - `text_raw` отличается от `text` ОДНИМ: окружающие пробелы не срезаются.
 *    ACF-овский `sanitize_text_field()` в обычной ветке убирает пробелы по
 *    краям, а цене нужен суффикс вида « ₽/сутки» с ведущим пробелом (иначе
 *    на сайте получается «5 600₽/сутки»). Санитайз при этом остаётся: теги и
 *    управляющие символы внутри строки по-прежнему вырезаются, защищается
 *    только пробельная обвязка.
 *  - `true_false` — настоящий чекбокс (1/0) вместо текстового «1/пусто»:
 *    редактор не должен помнить, каким символом включается флаг.
 *  - Имена вложенных input'ов строятся как `acf[<field_key>][<row>][<name>]`,
 *    поэтому WordPress/ACF сохраняют всю таблицу как один вложенный массив.
 *  - `update_value()` чистит строки (текст, числа, ID изображений), выкидывает
 *    полностью пустые строки и переиндексирует массив, чтобы после удаления
 *    строки ключи остались последовательными.
 *  - JS для add/remove/reorder/выбора картинки лежит отдельным файлом
 *    `resources/js/admin-repeater.js` и подключается только в админке.
 *
 * Изображения хранятся как attachment ID — это родной формат ACF Image, и
 * шаблоны получают URL через `wp_get_attachment_image_url()`.
 */
class RepeaterField extends \acf_field
{
    /**
     * Настройка типа поля.
     */
    public function initialize(): void
    {
        $this->name = 'prometey_repeater';
        $this->label = __('Повторитель (Прометей)', 'sage');
        $this->category = 'layout';
        $this->description = __('Список строк с добавлением, удалением и перестановкой. Замена ACF PRO Repeater.', 'sage');
        $this->defaults = [
            'sub_fields' => [],
            'button_label' => __('Добавить строку', 'sage'),
            'min' => 0,
            'max' => 0,
            'layout' => 'row',
        ];
    }

    /**
     * Схема значения для REST API.
     *
     * Базовый `acf_field` объявляет значение строкой; у повторителя это массив
     * строк, поэтому без переопределения REST-валидация отклонит запись
     * (`rest_invalid_type`). Формат повторяет ACF PRO Repeater.
     */
    public function get_rest_schema(array $field)
    {
        return [
            'type' => ['array', 'null'],
            'required' => ! empty($field['required']),
        ];
    }

    /**
     * Подключаем админский JS/медиатеку только там, где рендерится поле.
     *
     * Идёт через отдельный enqueue, а не через Vite: редактору нужен именно
     * этот файл, а тема собирается для фронтенда.
     */
    public function input_admin_enqueue_scripts(): void
    {
        wp_enqueue_media();

        // Версия — по mtime файла: правка стилей/скрипта админки подхватывается
        // сразу, без хард-рефреша (жёсткое '1.0.0' оставляло бы старый файл в
        // кеше браузера, а эти два файла не проходят через Vite-хэширование).
        wp_enqueue_script(
            'prometey-repeater-admin',
            get_theme_file_uri('resources/js/admin-repeater.js'),
            ['jquery', 'acf-input'],
            (string) filemtime(get_theme_file_path('resources/js/admin-repeater.js')),
            true
        );

        wp_enqueue_style(
            'prometey-repeater-admin',
            get_theme_file_uri('resources/css/admin-repeater.css'),
            [],
            (string) filemtime(get_theme_file_path('resources/css/admin-repeater.css'))
        );
    }

    /**
     * Разметка одной строки в административной панели.
     *
     * `$field['name']` уже подготовлен ACF и выглядит как `acf[field_key]`,
     * поэтому вложенные имена собираются обычной конкатенацией.
     */
    public function render_field($field): void
    {
        $value = is_array($field['value']) ? array_values($field['value']) : [];
        $subFields = $this->normalizeSubFields($field['sub_fields'] ?? []);
        $name = $field['name'];

        printf(
            '<div class="prometey-repeater" data-name="%s" data-next-index="%d">',
            esc_attr($name),
            count($value)
        );

        echo '<div class="prometey-repeater__rows">';

        foreach ($value as $index => $row) {
            echo $this->renderRow($name, (int) $index, is_array($row) ? $row : [], $subFields); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup собран и экранирован внутри.
        }

        echo '</div>';

        printf(
            '<button type="button" class="button button-primary prometey-repeater__add">%s</button>',
            esc_html($field['button_label'] ?: __('Добавить строку', 'sage'))
        );

        // Шаблон новой строки: браузер не разбирает содержимое <script type="text/html">,
        // поэтому вложенные input'ы не попадают в DOM до клонирования.
        printf(
            '<script type="text/html" class="prometey-repeater__template">%s</script>',
            $this->renderRow($name, '__INDEX__', [], $subFields) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup собран и экранирован внутри.
        );

        foreach ($subFields as $sub) {
            if (($sub['type'] ?? '') === 'select') {
                echo $this->selectDataScript($sub); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON собран и экранирован внутри.
            }
        }

        echo '</div>';
    }

    /**
     * Строка повторителя.
     *
     * @param  string  $name  Базовое имя (`acf[field_key]`).
     * @param  int|string  $index  Индекс строки или плейсхолдер `__INDEX__`.
     * @param  array  $row  Значения строки.
     * @param  array  $subFields  Описание колонок.
     */
    protected function renderRow(string $name, $index, array $row, array $subFields): string
    {
        $html = '<div class="prometey-repeater__row"><div class="prometey-repeater__fields">';

        foreach ($subFields as $sub) {
            $html .= $this->renderSubField($name, $index, $row, $sub);
        }

        $html .= '</div><div class="prometey-repeater__actions">';
        $html .= '<button type="button" class="button-link prometey-repeater__up" title="'.esc_attr__('Выше', 'sage').'">↑</button>';
        $html .= '<button type="button" class="button-link prometey-repeater__down" title="'.esc_attr__('Ниже', 'sage').'">↓</button>';
        $html .= '<button type="button" class="button-link prometey-repeater__remove" title="'.esc_attr__('Удалить строку', 'sage').'">✕</button>';
        $html .= '</div></div>';

        return $html;
    }

    /**
     * Одно поле строки.
     */
    protected function renderSubField(string $name, $index, array $row, array $sub): string
    {
        $subName = $sub['name'];
        $inputName = sprintf('%s[%s][%s]', $name, $index, $subName);
        $inputId = sprintf('pr-%s-%s', sanitize_html_class($subName), $index);
        $value = $row[$subName] ?? '';
        $label = $sub['label'] ?? $subName;
        $type = $sub['type'] ?? 'text';

        $html = '<div class="prometey-repeater__field prometey-repeater__field--'.esc_attr($type).'">';
        $html .= '<label class="prometey-repeater__label" for="'.esc_attr($inputId).'">'.esc_html($label).'</label>';

        switch ($type) {
            case 'textarea':
                $html .= sprintf(
                    '<textarea id="%s" name="%s" rows="%d" placeholder="%s">%s</textarea>',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    (int) ($sub['rows'] ?? 3),
                    esc_attr($sub['placeholder'] ?? ''),
                    esc_textarea((string) $value)
                );
                break;

            case 'image':
                $id = (int) $value;
                $url = $id ? (string) wp_get_attachment_image_url($id, 'medium') : '';
                $html .= '<span class="prometey-repeater__image">';
                $html .= sprintf(
                    '<input type="hidden" class="prometey-repeater__image-id" id="%s" name="%s" value="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $id)
                );
                $html .= '<span class="prometey-repeater__image-preview">';
                $html .= $url
                    ? '<img src="'.esc_url($url).'" alt="">'
                    : '<span class="prometey-repeater__image-empty">'.esc_html__('Нет изображения', 'sage').'</span>';
                $html .= '</span>';
                $html .= '<span class="prometey-repeater__image-buttons">';
                $html .= '<button type="button" class="button prometey-repeater__image-select">'.esc_html__('Выбрать', 'sage').'</button>';
                $html .= '<button type="button" class="button-link prometey-repeater__image-clear">'.esc_html__('Убрать', 'sage').'</button>';
                $html .= '</span></span>';
                break;

            case 'number':
                $html .= sprintf(
                    '<input type="number" id="%s" name="%s" value="%s" placeholder="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $value),
                    esc_attr($sub['placeholder'] ?? '')
                );
                break;

            case 'url':
                $html .= sprintf(
                    '<input type="text" id="%s" name="%s" value="%s" placeholder="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $value),
                    esc_attr($sub['placeholder'] ?? '')
                );
                break;

            case 'text_raw':
                // Разметка как у `text`: разница только в санитайзе при
                // сохранении (см. update_value()).
                $html .= sprintf(
                    '<input type="text" id="%s" name="%s" value="%s" placeholder="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $value),
                    esc_attr($sub['placeholder'] ?? '')
                );
                break;

            case 'select':
                $choices = $sub['choices'] ?? [];

                // Сохранённое значение вне списка оставляем в опциях, иначе редактор потеряет его.
                if ((string) $value !== '' && ! array_key_exists((string) $value, $choices)) {
                    $choices = [(string) $value => (string) $value] + $choices;
                }

                $html .= '<div class="prometey-repeater__select" data-name="'.esc_attr($subName).'">';
                $html .= sprintf(
                    '<input type="hidden" id="%s" name="%s" value="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $value)
                );
                $html .= '<button type="button" class="prometey-repeater__select-toggle">'
                    .'<span class="prometey-repeater__select-icon">'.$this->selectPreview((string) $value).'</span>'
                    .'<span class="prometey-repeater__select-label">'.esc_html((string) ($choices[(string) $value] ?? '—')).'</span>'
                    .'<span class="prometey-repeater__select-arrow">▾</span>'
                    .'</button>';
                $html .= '<div class="prometey-repeater__select-list" hidden>'
                    .'<input type="text" class="prometey-repeater__select-search" placeholder="'.esc_attr__('Поиск иконки…', 'sage').'">'
                    .'<div class="prometey-repeater__select-items"></div>'
                    .'</div>';
                $html .= '</div>';
                break;

            case 'true_false':
                // Чекбокс: ACF не присылает выключенный чекбокс, а
                // update_value() читает отсутствие ключа как «нет» — поэтому
                // скрытое поле-компаньон не нужно.
                $html .= sprintf(
                    '<span class="prometey-repeater__checkbox"><input type="checkbox" id="%s" name="%s" value="1"%s></span>',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    filter_var($value, FILTER_VALIDATE_BOOLEAN) ? ' checked' : ''
                );
                break;

            default: // text
                $html .= sprintf(
                    '<input type="text" id="%s" name="%s" value="%s" placeholder="%s">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $value),
                    esc_attr($sub['placeholder'] ?? '')
                );
                break;
        }

        return $html.'</div>';
    }

    /**
     * SVG иконки из компонента для превью в админке ('' если не отрисовать).
     */
    protected function iconSvg(string $name): string
    {
        static $cache = [];

        if ($name === '' || ! function_exists('Roots\view')) {
            return '';
        }

        if (! isset($cache[$name])) {
            try {
                $cache[$name] = (string) \Roots\view('components.icon', ['name' => $name])->render();
            } catch (\Throwable $e) {
                $cache[$name] = '';
            }
        }

        return $cache[$name];
    }

    /**
     * Превью иконки в админке: файл Lucide картинкой, алиасы — инлайном.
     */
    protected function selectPreview(string $name): string
    {
        if ($name === '') {
            return '';
        }

        if (is_file(get_theme_file_path('resources/icons/lucide/'.$name.'.svg'))) {
            return '<img loading="lazy" src="'.esc_url(get_theme_file_uri('resources/icons/lucide/'.$name.'.svg')).'" alt="">';
        }

        return $this->iconSvg($name);
    }

    /**
     * Данные для списка иконок (один JSON на страницу): подписи и алиасы без файлов.
     */
    protected function selectDataScript(array $sub): string
    {
        static $emitted = [];

        $name = (string) $sub['name'];

        if (isset($emitted[$name])) {
            return '';
        }

        $emitted[$name] = true;

        $labels = [];
        $inline = [];

        foreach ($sub['choices'] ?? [] as $key => $label) {
            if (is_int($key)) {
                $key = $label;
            }

            $key = (string) $key;
            $labels[$key] = (string) $label;

            if (! is_file(get_theme_file_path('resources/icons/lucide/'.$key.'.svg'))) {
                $inline[$key] = $this->iconSvg($key);
            }
        }

        return sprintf(
            '<script type="application/json" class="prometey-repeater__select-data" data-name="%s" data-base="%s">%s</script>',
            esc_attr($name),
            esc_url(get_theme_file_uri('resources/icons/lucide/')),
            (string) wp_json_encode(
                ['labels' => $labels, 'inline' => $inline],
                JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            )
        );
    }

    /**
     * Нормализуем описание колонок и отбрасываем мусор.
     */
    protected function normalizeSubFields($subFields): array
    {
        if (! is_array($subFields)) {
            return [];
        }

        $normalized = [];

        foreach ($subFields as $sub) {
            if (! is_array($sub) || empty($sub['name'])) {
                continue;
            }

            $normalized[] = [
                'name' => (string) $sub['name'],
                'label' => (string) ($sub['label'] ?? $sub['name']),
                'type' => (string) ($sub['type'] ?? 'text'),
                'placeholder' => (string) ($sub['placeholder'] ?? ''),
                'rows' => (int) ($sub['rows'] ?? 3),
                'choices' => is_array($sub['choices'] ?? null) ? $sub['choices'] : [],
            ];
        }

        return $normalized;
    }

    /**
     * Готовим значение для админской формы: всегда массив строк.
     */
    public function load_value($value, $post_id, $field)
    {
        return is_array($value) ? array_values($value) : [];
    }

    /**
     * Значение для шаблонов: всегда массив.
     */
    public function format_value($value, $post_id, $field, $format)
    {
        return is_array($value) ? array_values($value) : [];
    }

    /**
     * Санитайз перед сохранением.
     *
     * ACF отдаёт сырой массив из $_POST; чистим каждую колонку по её типу,
     * выбрасываем полностью пустые строки и переиндексируем.
     */
    public function update_value($value, $post_id, $field)
    {
        if (! is_array($value)) {
            return [];
        }

        $subFields = $this->normalizeSubFields($field['sub_fields'] ?? []);
        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $clean = [];
            $hasContent = false;

            foreach ($subFields as $sub) {
                $raw = $row[$sub['name']] ?? '';

                switch ($sub['type']) {
                    case 'image':
                        $clean[$sub['name']] = (int) $raw;
                        $hasContent = $hasContent || (int) $raw > 0;
                        break;

                    case 'number':
                        $clean[$sub['name']] = is_numeric($raw) ? (int) $raw : '';
                        $hasContent = $hasContent || $clean[$sub['name']] !== '';
                        break;

                    case 'true_false':
                        // Старое текстовое «1» и новое булево значение равны:
                        // оба проходят FILTER_VALIDATE_BOOLEAN, поэтому уже
                        // сохранённые строки читаются без миграции.
                        $checked = filter_var($raw, FILTER_VALIDATE_BOOLEAN);
                        $clean[$sub['name']] = $checked ? 1 : 0;
                        $hasContent = $hasContent || $checked;
                        break;

                    case 'text_raw':
                        $clean[$sub['name']] = $this->sanitizePreservingWhitespace((string) $raw);
                        $hasContent = $hasContent || trim($clean[$sub['name']]) !== '';
                        break;

                    case 'textarea':
                        // Списки/абзацы: сохраняем разметку в пределах поста (без скриптов).
                        $clean[$sub['name']] = wp_kses_post(wp_unslash((string) $raw));
                        $hasContent = $hasContent || trim(wp_strip_all_tags($clean[$sub['name']])) !== '';
                        break;

                    default:
                        $clean[$sub['name']] = sanitize_text_field(wp_unslash((string) $raw));
                        $hasContent = $hasContent || $clean[$sub['name']] !== '';
                        break;
                }
            }

            if ($hasContent) {
                $rows[] = $clean;
            }
        }

        return $rows;
    }

    /**
     * Санитайз текста с сохранением окружающих пробелов.
     *
     * `sanitize_text_field()` срезает пробелы по краям — для цен это ломает
     * суффикс « ₽/сутки». Здесь пробельная обвязка отделяется ДО санитайза и
     * возвращается ПОСЛЕ, а середина чистится тем же `sanitize_text_field()`,
     * то есть теги и управляющие символы по-прежнему вырезаются. Пробелы
     * тегами быть не могут, поэтому сохранять их безопасно.
     */
    protected function sanitizePreservingWhitespace(string $raw): string
    {
        $raw = wp_unslash($raw);

        // `\s` не захватывает неразрывный пробел, а редактор вполне может
        // вставить именно его (например, «5 600 ₽»).
        if (preg_match('/^([\s\x{00A0}]*)(.*?)([\s\x{00A0}]*)$/us', $raw, $parts) !== 1) {
            return sanitize_text_field($raw);
        }

        return $parts[1].sanitize_text_field($parts[2]).$parts[3];
    }

    /**
     * Поле нельзя собрать в ACF UI — колонки задаются в PHP.
     */
    public function render_field_settings($field): void
    {
        acf_render_field_setting($field, [
            'label' => __('Колонки', 'sage'),
            'instructions' => __('Список колонок задаётся в PHP при регистрации группы полей.', 'sage'),
            'type' => 'message',
            'message' => $this->describeSubFields($field['sub_fields'] ?? []),
        ]);
    }

    /**
     * Человекочитаемое описание колонок для настроек поля.
     */
    protected function describeSubFields($subFields): string
    {
        $labels = [];

        foreach ($this->normalizeSubFields($subFields) as $sub) {
            $labels[] = sprintf('%s (%s)', $sub['label'], $sub['type']);
        }

        return $labels ? implode(', ', array_map('esc_html', $labels)) : esc_html__('Пока не заданы', 'sage');
    }
}
