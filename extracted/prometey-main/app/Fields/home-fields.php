<?php

/**
 * Группа ACF-полей «Блоки главной» (статическая главная страница) и её
 * переопределения на странице и в городе.
 *
 * До этих фаз контент главной был зашит в PHP-массивы композера
 * (app/View/Composers/App.php). Здесь те же тексты и картинки становятся
 * редактируемыми: каждому блоку — своя ЛЕВАЯ вкладка, имена полей — с
 * префиксом `home_`, чтобы не столкнуться с группами `service` и `city`.
 *
 * ПОЧЕМУ БЛОКИ — ОТДЕЛЬНЫЕ ФУНКЦИИ, А НЕ ОДИН МАССИВ.
 * Каждый блок описан маленькой функцией `prometey_home_block_*()`, которая
 * возвращает ТОЛЬКО поля и ничего не знает ни про вкладки, ни про группу.
 * Это и есть механизм переиспользования: из этих же определений собираются
 * ТРИ группы — сама главная (app/Fields/home-fields.php), переопределение на
 * странице и переопределение в городе (обе — в
 * app/Fields/global-block-fields.php), без единой скопированной строки. Поэтому
 * внутри блоков НЕТ полей типа `tab` — вкладку добавляет сборщик группы, а
 * `name` полей везде остаётся общим (`home_*`), ведь именно по нему
 * `App\Blocks` находит значение на любом уровне.
 *
 * ГЛАВНАЯ — НЕ ПЕРЕОПРЕДЕЛЕНИЕ, А БАЗА. Она одна на все города, поэтому её
 * поля не конкурируют с городом «на равных», а служат запасным уровнем: город
 * переопределяет главную, главная — hardcoded-массив композера. Цепочка:
 * город → главная → hardcoded (см. App\Blocks::levels()). На глобальной записи
 * `home_*` намеренно НЕ регистрируются: она была бы третьей копией ровно того
 * уровня, который уже занят главной.
 *
 * ПОВТОРЯЮЩИЕСЯ СПИСКИ — кастомный `prometey_repeater` (в бесплатном ACF нет
 * Repeater/Flexible Content). Скалярные изображения — родные ACF-поля `image`
 * с `return_format=id`, то есть в базе лежит attachment ID; размер превью в
 * админке — `medium` (так же, как в группе услуг).
 *
 * ГАЛЕРЕЯ, ФОРМА ЗАПИСИ, ОТЗЫВЫ, CTA-БАННЕР, КОНТАКТНАЯ СТРОКА И КАРТА сюда
 * НАМЕРЕННО не входят: это сквозные блоки со своей цепочкой переопределений
 * (страница → город → глобально), см. app/Fields/global-block-fields.php.
 */
if (! function_exists('prometey_home_field')) {
    /**
     * Короткая обёртка над скалярным полем ACF.
     */
    function prometey_home_field(string $key, string $label, string $type = 'text', array $extra = []): array
    {
        return array_merge([
            'key' => 'field_'.$key,
            'name' => $key,
            'label' => $label,
            'type' => $type,
        ], $extra);
    }
}

if (! function_exists('prometey_home_icon_subfield')) {
    /**
     * Колонка «Иконка» повторителя: выбор из всех иконок компонента.
     */
    function prometey_home_icon_subfield(): array
    {
        return [
            'name' => 'icon',
            'label' => __('Иконка', 'sage'),
            'type' => 'select',
            'choices' => prometey_home_icon_choices(),
        ];
    }
}

if (! function_exists('prometey_home_repeater')) {
    /**
     * Обёртка над кастомным повторителем.
     *
     * @param  array<int, array{name: string, label: string, type?: string, placeholder?: string, rows?: int}>  $subFields
     */
    function prometey_home_repeater(string $key, string $label, array $subFields, array $extra = []): array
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

if (! function_exists('prometey_home_tab')) {
    /**
     * Вкладка админской формы (только для навигации, значений не хранит).
     *
     * `placement => left` — боковой список вкладок, как в группе услуг.
     */
    function prometey_home_tab(string $key, string $label): array
    {
        return [
            'key' => 'field_'.$key,
            'label' => $label,
            'type' => 'tab',
            'placement' => 'left',
        ];
    }
}

if (! function_exists('prometey_home_icon_choices')) {
    /**
     * Все иконки: папка Lucide + локализованные подписи + алиасы компонента.
     *
     * @return array<string, string>
     */
    function prometey_home_icon_choices(): array
    {
        static $choices = null;

        if ($choices !== null) {
            return $choices;
        }

        $choices = [
            'heart-pulse' => __('Сердце с пульсом', 'sage'),
            'therapy-brain' => __('Терапия (мозг)', 'sage'),
            'medical-detox' => __('Детоксикация', 'sage'),
            'service-inpatient' => __('Стационар', 'sage'),
            'service-therapy' => __('Терапия (сетка)', 'sage'),
            'service-dual-diagnosis' => __('Двойной диагноз', 'sage'),
            'support-24-7' => __('Поддержка 24/7', 'sage'),
            'plan-custom' => __('План лечения', 'sage'),
            'step-plan' => __('Этап плана', 'sage'),
            'headset' => __('Гарнитура (связь)', 'sage'),
        ];

        foreach (glob(get_theme_file_path('resources/icons/lucide').'/*.svg') ?: [] as $file) {
            $name = basename($file, '.svg');
            $choices[$name] ??= $name;
        }

        // Алиасы из компонента (phone-cta, service-inpatient…), которых нет файлами.
        $blade = (string) file_get_contents(get_theme_file_path('resources/views/components/icon.blade.php'));
        preg_match_all("/@case\('([a-z0-9-]+)'\)/", $blade, $matches);

        foreach (array_unique($matches[1]) as $name) {
            $choices[$name] ??= $name;
        }

        return $choices;
    }
}

if (! function_exists('prometey_home_image_field')) {
    /**
     * Скалярное изображение: в базе attachment ID, превью в админке — medium.
     */
    function prometey_home_image_field(string $key, string $label, array $extra = []): array
    {
        return prometey_home_field($key, $label, 'image', array_merge([
            'return_format' => 'id',
            'preview_size' => 'medium',
        ], $extra));
    }
}

/**
 * ---- Блок «Главный баннер» -------------------------------------------------
 * Отражает hero* геттеры композера и resources/views/sections/hero.blade.php.
 */
if (! function_exists('prometey_home_block_hero')) {
    function prometey_home_block_hero(): array
    {
        return [
            prometey_home_field('home_hero_title', __('Заголовок H1', 'sage'), 'textarea', [
                'rows' => 2,
                'instructions' => __('Можно писать HTML и токены [city_im] / [city_pred].', 'sage'),
            ]),
            prometey_home_field('home_hero_description', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
            prometey_home_field('home_hero_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_hero_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: tel:+7…, #appointment или /kontakty/. Пусто — телефон текущего города.', 'sage'),
            ]),
            prometey_home_image_field('home_hero_image', __('Изображение', 'sage')),
        ];
    }
}

/**
 * ---- Блок «О клинике» ------------------------------------------------------
 * aboutData() и resources/views/sections/about.blade.php.
 */
if (! function_exists('prometey_home_block_about')) {
    function prometey_home_block_about(): array
    {
        return [
            prometey_home_field('home_about_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_about_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_about_description_1', __('Первый абзац', 'sage'), 'textarea', ['rows' => 4]),
            prometey_home_field('home_about_description_2', __('Второй абзац', 'sage'), 'textarea', ['rows' => 5]),
            prometey_home_repeater('home_about_features', __('Преимущества', 'sage'), [
                prometey_home_icon_subfield(),
                ['name' => 'title', 'label' => __('Текст', 'sage'), 'type' => 'text'],
            ]),
            prometey_home_field('home_about_counter_number', __('Счётчик — число', 'sage'), 'text'),
            prometey_home_field('home_about_counter_suffix', __('Счётчик — суффикс', 'sage'), 'text', [
                'instructions' => __('Например: + или %.', 'sage'),
            ]),
            prometey_home_field('home_about_counter_text', __('Счётчик — подпись', 'sage'), 'text'),
            prometey_home_field('home_about_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_about_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: #appointment или /kontakty/. Пусто — телефон текущего города.', 'sage'),
            ]),
            prometey_home_field('home_about_badge_text', __('Текст на круглом бейдже', 'sage'), 'text'),
            prometey_home_image_field('home_about_image_1', __('Фото 1', 'sage')),
            prometey_home_image_field('home_about_image_2', __('Фото 2', 'sage')),
            prometey_home_image_field('home_about_badge_icon', __('Иконка в центре бейджа', 'sage')),
        ];
    }
}

/**
 * ---- Блок «Услуги» ---------------------------------------------------------
 * servicesData() и resources/views/sections/services.blade.php.
 */
if (! function_exists('prometey_home_block_services')) {
    function prometey_home_block_services(): array
    {
        return [
            prometey_home_field('home_services_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_services_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_services_description', __('Описание', 'sage'), 'textarea', ['rows' => 4]),
            prometey_home_field('home_services_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_services_button_url', __('Кнопка — ссылка', 'sage'), 'text'),
            prometey_home_repeater('home_services_items', __('Карточки услуг', 'sage'), [
                prometey_home_icon_subfield(),
                ['name' => 'title', 'label' => __('Название', 'sage'), 'type' => 'text'],
                ['name' => 'description', 'label' => __('Описание', 'sage'), 'type' => 'textarea', 'rows' => 3],
                ['name' => 'url', 'label' => __('Ссылка', 'sage'), 'type' => 'text'],
            ]),
            // Карточка с телефоном (правая нижняя ячейка сетки).
            prometey_home_image_field('home_services_cta_image', __('CTA-карточка — фон', 'sage')),
            prometey_home_field('home_services_cta_subtitle', __('CTA-карточка — подзаголовок', 'sage'), 'text'),
            prometey_home_field('home_services_cta_title', __('CTA-карточка — заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_services_cta_schedule', __('CTA-карточка — режим работы', 'sage'), 'text'),
            prometey_home_field('home_services_cta_phone', __('CTA-карточка — телефон', 'sage'), 'text'),
            prometey_home_field('home_services_cta_phone_url', __('CTA-карточка — ссылка телефона', 'sage'), 'text', [
                'instructions' => __('Например: tel:+7… Пусто — телефон текущего города.', 'sage'),
            ]),
            // Строка под сеткой: бейдж, текст и ссылка.
            prometey_home_field('home_services_banner_badge', __('Нижняя строка — бейдж', 'sage'), 'text'),
            prometey_home_field('home_services_banner_text', __('Нижняя строка — текст', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_services_banner_link_text', __('Нижняя строка — текст ссылки', 'sage'), 'text'),
            prometey_home_field('home_services_banner_link_url', __('Нижняя строка — ссылка', 'sage'), 'text'),
        ];
    }
}

/**
 * ---- Блок «Преимущества» ---------------------------------------------------
 * featuresData() и resources/views/sections/features.blade.php.
 */
if (! function_exists('prometey_home_block_features')) {
    function prometey_home_block_features(): array
    {
        return [
            prometey_home_field('home_features_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_features_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_features_description', __('Описание', 'sage'), 'textarea', ['rows' => 4]),
            prometey_home_image_field('home_features_image', __('Изображение', 'sage')),
            prometey_home_repeater('home_features_items', __('Преимущества', 'sage'), [
                prometey_home_icon_subfield(),
                ['name' => 'title', 'label' => __('Заголовок', 'sage'), 'type' => 'text'],
                ['name' => 'description', 'label' => __('Описание', 'sage'), 'type' => 'textarea', 'rows' => 3],
            ]),
        ];
    }
}

/**
 * ---- Блок «Цены» -----------------------------------------------------------
 * pricesData() и resources/views/sections/prices.blade.php.
 */
if (! function_exists('prometey_home_block_prices')) {
    function prometey_home_block_prices(): array
    {
        return [
            prometey_home_field('home_prices_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_prices_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_prices_text', __('Вводный текст', 'sage'), 'textarea', ['rows' => 3]),
            prometey_home_repeater('home_prices_items', __('Позиции прайса', 'sage'), [
                ['name' => 'label', 'label' => __('Наименование', 'sage'), 'type' => 'textarea', 'rows' => 2],
                // `text_raw`: цена может нести значимый пробел по краям
                // (например « ₽»), который обычный `text` срезал бы.
                ['name' => 'value', 'label' => __('Цена', 'sage'), 'type' => 'text_raw'],
            ]),
            prometey_home_field('home_prices_note', __('Примечание под прайсом', 'sage'), 'textarea', ['rows' => 3]),
            prometey_home_field('home_prices_cta_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_prices_cta_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: #appointment.', 'sage'),
            ]),
        ];
    }
}

/**
 * ---- Блок «Этапы лечения» --------------------------------------------------
 * howItWorksData() и resources/views/sections/how-it-works.blade.php.
 */
if (! function_exists('prometey_home_block_how_it_works')) {
    function prometey_home_block_how_it_works(): array
    {
        return [
            prometey_home_field('home_how_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_how_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_image_field('home_how_bg_image', __('Фоновое изображение', 'sage')),
            prometey_home_repeater('home_how_steps', __('Этапы', 'sage'), [
                prometey_home_icon_subfield(),
                ['name' => 'title', 'label' => __('Заголовок', 'sage'), 'type' => 'text'],
                ['name' => 'description', 'label' => __('Описание', 'sage'), 'type' => 'textarea', 'rows' => 3],
            ]),
            prometey_home_field('home_how_stats_title', __('Заголовок блока цифр', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_repeater('home_how_stats', __('Цифры', 'sage'), [
                ['name' => 'number', 'label' => __('Число', 'sage'), 'type' => 'number'],
                // `text_raw` — значимый пробел перед суффиксом/разделителем.
                ['name' => 'suffix', 'label' => __('Суффикс', 'sage'), 'type' => 'text_raw', 'placeholder' => '%'],
                ['name' => 'separator', 'label' => __('Разделитель разрядов', 'sage'), 'type' => 'text_raw'],
                ['name' => 'label', 'label' => __('Подпись', 'sage'), 'type' => 'text'],
            ]),
        ];
    }
}

/**
 * ---- Блок «Врачи» ----------------------------------------------------------
 * teamData() и resources/views/sections/team.blade.php.
 *
 * Переопределяет ТОЛЬКО главную. Список на /nashi-sotrudniki/ и странице
 * врача читается из teamData() и остаётся курируемым (см. композер).
 */
if (! function_exists('prometey_home_block_team')) {
    function prometey_home_block_team(): array
    {
        return [
            prometey_home_field('home_team_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_team_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_team_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_team_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: #appointment.', 'sage'),
            ]),
            prometey_home_repeater('home_team_members', __('Врачи', 'sage'), [
                ['name' => 'name', 'label' => __('Имя', 'sage'), 'type' => 'text'],
                ['name' => 'role', 'label' => __('Должность', 'sage'), 'type' => 'text'],
                ['name' => 'experience', 'label' => __('Стаж, лет', 'sage'), 'type' => 'number'],
                ['name' => 'specializations', 'label' => __('Специализации (через запятую)', 'sage'), 'type' => 'text'],
                ['name' => 'photo', 'label' => __('Фото', 'sage'), 'type' => 'image'],
                ['name' => 'url', 'label' => __('Ссылка', 'sage'), 'type' => 'text', 'placeholder' => '/uslugi/'],
            ]),
        ];
    }
}

/**
 * ---- Блок «Тарифы» ---------------------------------------------------------
 * whatWeDoData() и resources/views/sections/what-we-do.blade.php.
 */
if (! function_exists('prometey_home_block_what_we_do')) {
    function prometey_home_block_what_we_do(): array
    {
        return [
            prometey_home_field('home_what_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_what_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_field('home_what_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_home_field('home_what_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: #appointment.', 'sage'),
            ]),
            prometey_home_repeater('home_what_items', __('Тарифы', 'sage'), [
                ['name' => 'number', 'label' => __('Число (цена)', 'sage'), 'type' => 'number'],
                // `text_raw`: суффикс « ₽/сутки» начинается с пробела, а
                // разделитель разрядов — это и есть пробел. Обычный `text`
                // срезал бы их и на сайте вышло бы «5 600₽/сутки».
                ['name' => 'suffix', 'label' => __('Суффикс', 'sage'), 'type' => 'text_raw', 'placeholder' => '₽/сутки'],
                ['name' => 'separator', 'label' => __('Разделитель разрядов', 'sage'), 'type' => 'text_raw', 'placeholder' => ' '],
                ['name' => 'title', 'label' => __('Название тарифа', 'sage'), 'type' => 'text'],
                ['name' => 'description', 'label' => __('Описание', 'sage'), 'type' => 'textarea', 'rows' => 4],
                ['name' => 'image', 'label' => __('Изображение', 'sage'), 'type' => 'image'],
                ['name' => 'image_alt', 'label' => __('Alt изображения', 'sage'), 'type' => 'text'],
                // Настоящий чекбокс вместо текстового «1/пусто»: редактору не
                // нужно помнить, каким символом включается флаг.
                ['name' => 'image_first', 'label' => __('Фото первым', 'sage'), 'type' => 'true_false'],
            ]),
        ];
    }
}

/**
 * ---- Блок «Вопрос-ответ» ---------------------------------------------------
 * faqData() и resources/views/sections/faq.blade.php.
 */
if (! function_exists('prometey_home_block_faq')) {
    function prometey_home_block_faq(): array
    {
        return [
            prometey_home_field('home_faq_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_faq_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_home_repeater('home_faq_items', __('Вопросы', 'sage'), [
                ['name' => 'question', 'label' => __('Вопрос', 'sage'), 'type' => 'text'],
                ['name' => 'answer', 'label' => __('Ответ', 'sage'), 'type' => 'textarea', 'rows' => 4],
            ]),
            // Карточка-подсказка на фото справа.
            prometey_home_field('home_faq_aside_icon', __('Карточка — иконка', 'sage'), 'select', [
                'choices' => prometey_home_icon_choices(),
                'allow_null' => 0,
                'ui' => 1,
            ]),
            prometey_home_field('home_faq_aside_title', __('Карточка — заголовок', 'sage'), 'text'),
            prometey_home_image_field('home_faq_aside_image', __('Карточка — фоновое фото', 'sage')),
        ];
    }
}

/**
 * ---- Блок «Блог» -----------------------------------------------------------
 * insightsData() и resources/views/sections/insights.blade.php.
 *
 * Только шапка раздела: список статей остаётся динамическим (свежие записи).
 */
if (! function_exists('prometey_home_block_insights')) {
    function prometey_home_block_insights(): array
    {
        return [
            prometey_home_field('home_blog_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_home_field('home_blog_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
        ];
    }
}

if (! function_exists('prometey_home_context_key')) {
    /**
     * Делает ключ поля уникальным для контекста группы.
     *
     * `name` поля обязан совпадать во всех группах (`home_*`) — именно по нему
     * `App\Blocks` читает значение с любого уровня. А вот `key` ACF обязан быть
     * уникальным во всём сайте, поэтому в него добавляется контекст группы:
     * `field_home_hero_title` → `field_ch_home_hero_title`. Без этого ACF
     * отказался бы регистрировать второй такой же ключ и группа молча осталась
     * бы без полей (ровно та же причина, что и у `prometey_block_field()`).
     *
     * Пустой $ctx возвращает ключ фазы 1 без изменений — так группа
     * страницы-главной сохраняет ровно те ключи, под которыми уже лежат
     * значения.
     */
    function prometey_home_context_key(?string $key, string $ctx): ?string
    {
        if ($key === null || $ctx === '') {
            return $key;
        }

        return (string) preg_replace('/^field_/', 'field_'.$ctx.'_', $key);
    }
}

if (! function_exists('prometey_home_sections')) {
    /**
     * Десять секций главной: ключ вкладки, подпись вкладки и поля блока.
     *
     * Единственный список секций. Из него собираются ВСЕ группы — главная,
     * страница и город, — поэтому новая секция или новое поле не может
     * появиться в одной группе и пропасть в двух других.
     *
     * @return array<int, array{0: string, 1: string, 2: array<int, array<string, mixed>>}>
     */
    function prometey_home_sections(): array
    {
        return [
            ['home_tab_hero', __('Главный баннер', 'sage'), prometey_home_block_hero()],
            ['home_tab_about', __('О клинике', 'sage'), prometey_home_block_about()],
            ['home_tab_services', __('Услуги', 'sage'), prometey_home_block_services()],
            ['home_tab_features', __('Преимущества', 'sage'), prometey_home_block_features()],
            ['home_tab_prices', __('Цены', 'sage'), prometey_home_block_prices()],
            ['home_tab_how', __('Этапы лечения', 'sage'), prometey_home_block_how_it_works()],
            ['home_tab_team', __('Врачи', 'sage'), prometey_home_block_team()],
            ['home_tab_what', __('Тарифы', 'sage'), prometey_home_block_what_we_do()],
            ['home_tab_faq', __('Вопрос-ответ', 'sage'), prometey_home_block_faq()],
            ['home_tab_blog', __('Блог', 'sage'), prometey_home_block_insights()],
        ];
    }
}

if (! function_exists('prometey_home_group_fields')) {
    /**
     * Все десять секций одной группой; ключи уникальны для контекста $ctx.
     *
     * @return array<int, array<string, mixed>>
     */
    function prometey_home_group_fields(string $ctx = ''): array
    {
        $fields = [];

        foreach (prometey_home_sections() as $section) {
            $fields = array_merge($fields, prometey_home_section($section[0], $section[1], $section[2], $ctx));
        }

        return $fields;
    }
}

if (! function_exists('prometey_home_section')) {
    /**
     * Секция формы: вкладка + поля блока одним списком.
     *
     * Вкладка оборачивается в массив-контейнер намеренно: `array_merge()`
     * сливает строковые ключи полей вкладки (`key`, `label`, `type`,
     * `placement`) с такими же ключами соседей и разваливает список. Внутри
     * `[$tab]` вкладка — значение с числовым ключом, поэтому merge корректно
     * добавляет её как отдельный элемент, а следом дописываются поля блока.
     *
     * $ctx переписывает ключи вкладки и полей (см. prometey_home_context_key):
     * пусто — ключи фазы 1 (`field_home_*`), `ph`/`ch` — ключи группы
     * переопределений страницы и группы города.
     */
    function prometey_home_section(string $tabKey, string $tabLabel, array $fields, string $ctx = ''): array
    {
        $tab = prometey_home_tab($tabKey, $tabLabel);
        $tab['key'] = prometey_home_context_key($tab['key'], $ctx);

        $fields = array_map(static function (array $field) use ($ctx): array {
            if (isset($field['key'])) {
                $field['key'] = prometey_home_context_key($field['key'], $ctx);
            }

            return $field;
        }, array_values($fields));

        return array_merge([$tab], $fields);
    }
}

if (! function_exists('prometey_register_home_field_group')) {
    /**
     * Группа «Блоки главной» на самой главной странице.
     *
     * Это БАЗОВЫЙ уровень секций главной: главная одна на все города, поэтому
     * её поля город читает как запасные, а не как частное переопределение
     * (см. App\Blocks::levels()). Ключи здесь без контекста — те самые
     * `field_home_*`, под которыми значения уже лежат с фазы 1.
     */
    function prometey_register_home_field_group(): void
    {
        acf_add_local_field_group([
            'key' => 'group_home_blocks',
            'title' => __('Блоки главной', 'sage'),
            'location' => [
                [
                    [
                        'param' => 'page_type',
                        'operator' => '==',
                        'value' => 'front_page',
                    ],
                ],
            ],
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
            // Поля доступны в REST (`acf` в /wp-json/wp/v2/pages/<id>): правки
            // главной переносятся между средами через API, как у услуг и городов.
            'show_in_rest' => true,
            'fields' => prometey_home_group_fields(''),
        ]);
    }
}

// Регистрация группы — на `acf/init`, когда ACF уже загружен. Сам тип поля
// `prometey_repeater` регистрируется рядом, в service-fields.php (приоритет 5),
// поэтому к моменту сборки группы он уже доступен.
add_action('acf/init', function () {
    if (function_exists('acf_add_local_field_group') && function_exists('prometey_register_home_field_group')) {
        prometey_register_home_field_group();
    }
}, 10);
