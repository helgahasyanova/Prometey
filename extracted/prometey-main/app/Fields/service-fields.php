<?php

use App\Fields\RepeaterField;

/**
 * Группы ACF-полей для страниц услуг (`service`).
 *
 * Контент собирается здесь, в PHP, а не кликами в админке: так поля версионируются
 * вместе с темой, а порядок блоков на странице фиксирован шаблоном
 * single-service.blade.php. Каждый блок сам скрывается, если его поля пусты, —
 * поэтому услугу можно наполнить частично.
 *
 * Повторяющиеся списки (карточки услуг, тарифы, вопросы, галерея, отзывы,
 * врачи) используют собственный тип поля `prometey_repeater` — замену ACF PRO
 * Repeater, недоступную в бесплатной версии ACF.
 *
 * Скалярные изображения — родные ACF-поля типа `image` с `return_format=id`,
 * то есть в базе лежит attachment ID.
 */
if (! function_exists('prometey_service_field')) {
    /**
     * Короткая обёртка над скалярным полем ACF.
     */
    function prometey_service_field(string $key, string $label, string $type = 'text', array $extra = []): array
    {
        return array_merge([
            'key' => 'field_'.$key,
            'name' => $key,
            'label' => $label,
            'type' => $type,
        ], $extra);
    }
}

if (! function_exists('prometey_service_repeater')) {
    /**
     * Обёртка над кастомным повторителем.
     *
     * @param  array<int, array{name: string, label: string, type?: string, placeholder?: string, rows?: int}>  $subFields
     */
    function prometey_service_repeater(string $key, string $label, array $subFields, array $extra = []): array
    {
        return array_merge([
            'key' => 'field_'.$key,
            'name' => $key,
            'label' => $label,
            'type' => 'prometey_repeater',
            'sub_fields' => $subFields,
            'button_label' => __('Добавить строку', 'sage'),
        ], $extra);
    }
}

if (! function_exists('prometey_service_tab')) {
    /**
     * Вкладка админской формы (только для навигации, значения не хранит).
     */
    function prometey_service_tab(string $key, string $label): array
    {
        return [
            'key' => 'field_'.$key,
            'label' => $label,
            'type' => 'tab',
            'placement' => 'left',
        ];
    }
}

if (! function_exists('prometey_register_service_field_group')) {
    /**
     * Регистрирует одну группу полей на все страницы услуг.
     */
    function prometey_register_service_field_group(): void
    {
        acf_add_local_field_group([
            'key' => 'group_service_page',
            'title' => __('Содержимое услуги', 'sage'),
            'location' => [
                [
                    [
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'service',
                    ],
                ],
            ],
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
            // Поля доступны в REST (`acf` в /wp-json/wp/v2/service): миграция
            // страниц услуг с prometey.clinic идёт через API, а без флага
            // группа в REST не отдаётся и запись молча пропадает.
            'show_in_rest' => true,
            'fields' => [
                // ---- Hero -------------------------------------------------------
                prometey_service_tab('service_tab_hero', __('Главный баннер', 'sage')),
                prometey_service_field('service_hero_title', __('Заголовок H1 (необязательно)', 'sage'), 'text', [
                    'instructions' => __('Если пусто — берётся название услуги.', 'sage'),
                ]),
                prometey_service_field('service_hero_lead', __('Вводный текст', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_field('service_hero_price', __('Цена (бейдж)', 'sage'), 'text', [
                    'instructions' => __('Например: от 1350 руб/сутки.', 'sage'),
                ]),
                prometey_service_field('service_hero_image', __('Изображение', 'sage'), 'image', [
                    'return_format' => 'id',
                    'preview_size' => 'medium',
                ]),
                prometey_service_repeater('service_hero_odds', __('Преимущества под баннером', 'sage'), [
                    ['name' => 'number', 'label' => __('Номер', 'sage'), 'type' => 'text', 'placeholder' => '01'],
                    ['name' => 'text', 'label' => __('Текст', 'sage'), 'type' => 'textarea', 'rows' => 2],
                ]),

                // ---- Intro ------------------------------------------------------
                prometey_service_tab('service_tab_intro', __('Вступление', 'sage')),
                // Необязательный заголовок блока. Его может не быть: тогда блок
                // выглядит ровно как раньше — две колонки без шапки. Отдельного
                // поля-надзаголовка (eyebrow) здесь нет намеренно: у блока
                // вступления его никогда не было, и добавлять его — уже другое
                // решение, а не «необязательный заголовок».
                prometey_service_field('service_intro_title', __('Заголовок блока', 'sage'), 'text', [
                    'instructions' => __('Необязательно. Пусто — блок выводится без заголовка, как раньше.', 'sage'),
                ]),
                prometey_service_field('service_intro_image', __('Изображение', 'sage'), 'image', [
                    'return_format' => 'id',
                    'preview_size' => 'medium',
                ]),
                prometey_service_field('service_intro_image_alt', __('Alt изображения', 'sage'), 'text'),
                // Один визуальный редактор вместо трёх структурированных полей
                // (абзацы + подводка + повторитель чек-листа): текст вступления
                // пишется как обычная статья — абзацы, подводка, маркированный
                // список. Шаблон печатает это как есть, поэтому разметка списка
                // и подводки больше не зашита в Blade.
                //
                // `toolbar => basic` — базовый набор TinyMCE (полужирный, курсив,
                // списки, цитата, выравнивание, ссылка) без инструментов, которые
                // на этом сайте всё равно некуда применять. `media_upload => 0`
                // убирает кнопку «Добавить медиафайл»: фото у блока своё, поле
                // `service_intro_image`.
                prometey_service_field('service_intro_content', __('Текст вступления', 'sage'), 'wysiwyg', [
                    'instructions' => __('Абзацы, подводка и список — как в обычной статье. Подводка «Почему обращаются к нам:» — отдельным абзацем, пункты — маркированным списком. Пусто — блок покажет только фото.', 'sage'),
                    'toolbar' => 'basic',
                    'media_upload' => 0,
                ]),

                prometey_service_field('service_intro_link_text', __('Текст ссылки', 'sage'), 'text', [
                    'instructions' => __('Например: Узнать подробнее.', 'sage'),
                ]),
                prometey_service_field('service_intro_link_url', __('Ссылка', 'sage'), 'text', [
                    'instructions' => __('Например: /about/ или https://… Относительный путь дополняется до home_url().', 'sage'),
                ]),

                // ---- Offers -----------------------------------------------------
                prometey_service_tab('service_tab_offers', __('Услуги клиники', 'sage')),
                prometey_service_field('service_offers_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_offers_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_field('service_offers_description', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_field('service_offers_button_text', __('Кнопка — текст', 'sage'), 'text'),
                prometey_service_field('service_offers_button_url', __('Кнопка — ссылка', 'sage'), 'text'),
                prometey_service_repeater('service_offers_items', __('Карточки услуг', 'sage'), [
                    ['name' => 'image', 'label' => __('Изображение', 'sage'), 'type' => 'image'],
                    ['name' => 'title', 'label' => __('Название', 'sage'), 'type' => 'text'],
                    ['name' => 'price', 'label' => __('Цена', 'sage'), 'type' => 'text'],
                    ['name' => 'url', 'label' => __('Ссылка', 'sage'), 'type' => 'text'],
                ]),

                // ---- Process ----------------------------------------------------
                prometey_service_tab('service_tab_process', __('Этапы', 'sage')),
                prometey_service_field('service_process_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_process_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_field('service_process_text', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_repeater('service_process_items', __('Этапы', 'sage'), [
                    ['name' => 'number', 'label' => __('Номер', 'sage'), 'type' => 'text', 'placeholder' => '01'],
                    ['name' => 'title', 'label' => __('Заголовок', 'sage'), 'type' => 'text'],
                    ['name' => 'description', 'label' => __('Описание', 'sage'), 'type' => 'textarea', 'rows' => 3],
                    ['name' => 'image', 'label' => __('Изображение', 'sage'), 'type' => 'image'],
                ]),

                // ---- Appointment -------------------------------------------------
                prometey_service_tab('service_tab_appointment', __('Форма записи', 'sage')),
                prometey_service_field('service_appointment_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_field('service_appointment_description', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_field('service_appointment_button_text', __('Кнопка — текст', 'sage'), 'text', [
                    'instructions' => __('Пусто — текст из общей формы записи («Глобальные блоки» → «Форма записи»).', 'sage'),
                ]),
                prometey_service_field('service_appointment_image', __('Изображение', 'sage'), 'image', [
                    'return_format' => 'id',
                    'preview_size' => 'medium',
                ]),

                // ---- Tariffs ----------------------------------------------------
                prometey_service_tab('service_tab_tariffs', __('Тарифы', 'sage')),
                prometey_service_field('service_tariffs_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_tariffs_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_repeater('service_tariffs_items', __('Тарифы', 'sage'), [
                    ['name' => 'title', 'label' => __('Название', 'sage'), 'type' => 'text'],
                    // Отдельная ссылка заголовка: не связана с ссылкой кнопки
                    // (у карточки их две, и заполняются они независимо).
                    ['name' => 'title_url', 'label' => __('Название — ссылка', 'sage'), 'type' => 'text', 'placeholder' => '/uslugi/…'],
                    ['name' => 'price', 'label' => __('Цена', 'sage'), 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => __('Подзаголовок', 'sage'), 'type' => 'text'],
                    ['name' => 'features', 'label' => __('Что входит (по одному пункту в строке)', 'sage'), 'type' => 'textarea', 'rows' => 6],
                    ['name' => 'button_text', 'label' => __('Кнопка — текст', 'sage'), 'type' => 'text'],
                    ['name' => 'button_url', 'label' => __('Кнопка — ссылка', 'sage'), 'type' => 'text'],
                ]),

                // ---- Gallery ----------------------------------------------------
                prometey_service_tab('service_tab_gallery', __('Галерея', 'sage')),
                prometey_service_field('service_gallery_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_gallery_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_repeater('service_gallery_items', __('Фотографии', 'sage'), [
                    ['name' => 'image', 'label' => __('Изображение', 'sage'), 'type' => 'image'],
                    ['name' => 'alt', 'label' => __('Alt', 'sage'), 'type' => 'text'],
                ]),

                // ---- Reviews ----------------------------------------------------
                prometey_service_tab('service_tab_reviews', __('Отзывы', 'sage')),
                prometey_service_field('service_reviews_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_reviews_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_repeater('service_reviews_items', __('Отзывы', 'sage'), [
                    ['name' => 'quote', 'label' => __('Текст отзыва', 'sage'), 'type' => 'textarea', 'rows' => 4],
                    ['name' => 'author', 'label' => __('Автор', 'sage'), 'type' => 'text'],
                    ['name' => 'date', 'label' => __('Дата', 'sage'), 'type' => 'text', 'placeholder' => '02.03.2025'],
                    ['name' => 'avatar', 'label' => __('Фото (необязательно)', 'sage'), 'type' => 'image'],
                ]),

                // ---- Team -------------------------------------------------------
                prometey_service_tab('service_tab_team', __('Врачи', 'sage')),
                prometey_service_field('service_team_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_team_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_field('service_team_text', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_repeater('service_team_items', __('Специалисты', 'sage'), [
                    ['name' => 'name', 'label' => __('Имя', 'sage'), 'type' => 'text'],
                    ['name' => 'role', 'label' => __('Должность', 'sage'), 'type' => 'text'],
                    ['name' => 'photo', 'label' => __('Фото', 'sage'), 'type' => 'image'],
                    ['name' => 'url', 'label' => __('Ссылка', 'sage'), 'type' => 'text'],
                    ['name' => 'experience', 'label' => __('Стаж, лет', 'sage'), 'type' => 'number'],
                    ['name' => 'specializations', 'label' => __('Специализации (через запятую)', 'sage'), 'type' => 'text'],
                ]),

                // ---- FAQ --------------------------------------------------------
                prometey_service_tab('service_tab_faq', __('Вопрос-ответ', 'sage')),
                prometey_service_field('service_faq_tag', __('Надзаголовок', 'sage'), 'text'),
                prometey_service_field('service_faq_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_repeater('service_faq_items', __('Вопросы', 'sage'), [
                    ['name' => 'question', 'label' => __('Вопрос', 'sage'), 'type' => 'text'],
                    ['name' => 'answer', 'label' => __('Ответ', 'sage'), 'type' => 'textarea', 'rows' => 4],
                ]),

                // ---- SEO-текст ----------------------------------------------------
                prometey_service_tab('service_tab_seo', __('SEO-текст', 'sage')),
                prometey_service_field('service_seo_title', __('Заголовок блока', 'sage'), 'text', [
                    'instructions' => __('Необязательно. Пусто — блок выводится без заголовка.', 'sage'),
                ]),
                // Тот же базовый набор TinyMCE, что у вступления (`toolbar =>
                // basic`, без медиафайлов): длинному SEO-тексту хватает абзацев,
                // полужирного, списков, цитаты и ссылок.
                prometey_service_field('service_seo_content', __('Текст', 'sage'), 'wysiwyg', [
                    'instructions' => __('Длинный SEO-текст: абзацы, подзаголовки, списки, ссылки. На сайте показывается свёрнутым; кнопка «Показать текст» появляется, только если текст выше блока. Пусто — блок скрыт.', 'sage'),
                    'toolbar' => 'basic',
                    'media_upload' => 0,
                ]),

                // ---- Banner -----------------------------------------------------
                prometey_service_tab('service_tab_banner', __('Финальный баннер', 'sage')),
                prometey_service_field('service_banner_title', __('Заголовок', 'sage'), 'text'),
                prometey_service_field('service_banner_text', __('Текст', 'sage'), 'textarea', ['rows' => 3]),
                prometey_service_field('service_banner_button_text', __('Кнопка — текст', 'sage'), 'text'),
                prometey_service_field('service_banner_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                    'instructions' => __('Если пусто — открывается форма записи (#appointment).', 'sage'),
                ]),
                prometey_service_field('service_banner_image', __('Фоновое изображение', 'sage'), 'image', [
                    'return_format' => 'id',
                    'preview_size' => 'medium',
                ]),
            ],
        ]);
    }
}

// Регистрация типа поля и группы — на `acf/init`, когда ACF уже загружен.
add_action('acf/init', function () {
    if (! function_exists('acf_register_field_type') || ! class_exists('acf_field')) {
        return;
    }

    require_once __DIR__.'/RepeaterField.php';
    acf_register_field_type(RepeaterField::class);
}, 5);

add_action('acf/init', function () {
    if (function_exists('acf_add_local_field_group') && function_exists('prometey_register_service_field_group')) {
        prometey_register_service_field_group();
    }
}, 10);
