<?php

/**
 * ACF-поля сквозных (глобальных) блоков и их переопределений.
 *
 * Фаза 1 сделала редактируемыми секции главной, но пять блоков — «Форма
 * записи», «Галерея / фото», «Отзывы», «CTA-баннер» и «Контакты и карта» —
 * остались зашитыми: они встречаются не только на главной, а на услугах,
 * странице контактов и в каждом городе. Здесь они становятся одним набором
 * полей с цепочкой переопределений. Шестым добавлен блок «Документы»: он нужен
 * странице «О центре», поэтому живёт здесь, а не
 * в группе конкретной страницы. Следом — «Виджеты рейтингов»: одни и те же
 * официальные виджеты Яндекса и 2ГИС и бейдж Google показывают hero главной и
 * футер на каждой странице, поэтому настройки тоже сквозные:
 *
 *     страница → город → глобально → hardcoded
 *
 * ЭТОТ ЖЕ ФАЙЛ СОБИРАЕТ ПЕРЕОПРЕДЕЛЕНИЯ ГЛАВНОЙ. Секции главной (`home_*`)
 * используют ДРУГУЮ цепочку — город → главная → hardcoded: сама главная и есть
 * общий базовый уровень, поэтому глобальной записи среди её уровней нет (см.
 * app/Fields/home-fields.php и App\Blocks::levels()). Определения блоков берутся
 * из тех же чистых функций `prometey_home_block_*()`, что и группа главной,
 * поэтому новая секция не может появиться на главной и пропасть в городе.
 *
 * ОДНИ И ТЕ ЖЕ СКВОЗНЫЕ БЛОКИ В ТРЁХ ГРУППАХ. Определения вынесены в чистые функции
 * `prometey_block_*()`, которые возвращают ТОЛЬКО поля (вкладку добавляет
 * сборщик группы) — ровно как `prometey_home_block_*()` в фазе 1. Одну и ту же
 * функцию вызывает и группа глобальной записи, и группа страницы, и группа
 * города, поэтому блок невозможно «поправить в одном месте и забыть в другом».
 *
 * ИМЕНА СОВПАДАЮТ, КЛЮЧИ — НЕТ. `name` поля везде одинаковый (`block_*`), ведь
 * именно по нему `App\Blocks` читает значение с любого уровня. А вот `key`
 * ACF обязан быть уникальным во всём сайте, поэтому в ключ добавляется контекст
 * группы (`gb_`, `pg_`, `ct_`). Без этого ACF отказался бы регистрировать
 * второй такой же ключ, и группа молча осталась бы без полей.
 *
 * Списки — кастомный `prometey_repeater`, изображения — ACF Image с
 * `return_format => 'id'`. Оба варианта уже используются услугами и главной.
 */
if (! function_exists('prometey_block_field')) {
    /**
     * Скалярное поле блока с ключом, уникальным внутри группы.
     */
    function prometey_block_field(string $ctx, string $name, string $label, string $type = 'text', array $extra = []): array
    {
        return prometey_home_field($name, $label, $type, array_merge(['key' => 'field_'.$ctx.'_'.$name], $extra));
    }
}

if (! function_exists('prometey_block_repeater')) {
    /**
     * Повторитель блока с ключом, уникальным внутри группы.
     *
     * @param  array<int, array{name: string, label: string, type?: string, placeholder?: string, rows?: int}>  $subFields
     */
    function prometey_block_repeater(string $ctx, string $name, string $label, array $subFields, array $extra = []): array
    {
        return prometey_home_repeater($name, $label, $subFields, array_merge(['key' => 'field_'.$ctx.'_'.$name], $extra));
    }
}

if (! function_exists('prometey_block_image')) {
    /**
     * Изображение блока с ключом, уникальным внутри группы.
     */
    function prometey_block_image(string $ctx, string $name, string $label, array $extra = []): array
    {
        return prometey_home_image_field($name, $label, array_merge(['key' => 'field_'.$ctx.'_'.$name], $extra));
    }
}

if (! function_exists('prometey_block_section')) {
    /**
     * Секция формы: левая вкладка + поля блока.
     *
     * Вкладка оборачивается в массив-контейнер по той же причине, что и в
     * `prometey_home_section()`: `array_merge()` слил бы строковые ключи
     * вкладки с ключами соседних полей.
     */
    function prometey_block_section(string $ctx, string $tab, string $label, array $fields): array
    {
        return array_merge([[
            'key' => 'field_'.$ctx.'_tab_'.$tab,
            'label' => $label,
            'type' => 'tab',
            'placement' => 'left',
        ]], array_values($fields));
    }
}

/**
 * ---- Блок «Форма записи» ---------------------------------------------------
 * appointmentData() и resources/views/sections/appointment.blade.php.
 */
if (! function_exists('prometey_block_appointment')) {
    function prometey_block_appointment(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_appointment_title', __('Заголовок', 'sage'), 'textarea', [
                'rows' => 2,
                'instructions' => __('Можно писать HTML.', 'sage'),
            ]),
            prometey_block_field($ctx, 'block_appointment_description', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
            prometey_block_field($ctx, 'block_appointment_button_text', __('Кнопка — текст', 'sage'), 'text', [
                'instructions' => __('Пусто — «Записаться на приём».', 'sage'),
            ]),
            prometey_block_image($ctx, 'block_appointment_image', __('Изображение', 'sage')),
            prometey_block_field($ctx, 'block_appointment_hours_title', __('График работы — заголовок', 'sage'), 'text'),
            prometey_block_repeater($ctx, 'block_appointment_hours', __('График работы — строки', 'sage'), [
                ['name' => 'text', 'label' => __('Строка', 'sage'), 'type' => 'text', 'placeholder' => 'Пн – Вс: круглосуточно'],
            ]),
        ];
    }
}

/**
 * ---- Блок «Галерея / фото» -------------------------------------------------
 * galleryData() и resources/views/sections/gallery.blade.php.
 *
 * Тот же список фотографий видит и страница /galereya/: галерея остаётся
 * одним источником, поэтому глобальные фото появляются и там.
 */
if (! function_exists('prometey_block_gallery')) {
    function prometey_block_gallery(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_gallery_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_gallery_title', __('Заголовок', 'sage'), 'text', [
                'instructions' => __('Можно писать HTML.', 'sage'),
            ]),
            prometey_block_repeater($ctx, 'block_gallery_items', __('Фотографии', 'sage'), [
                ['name' => 'image', 'label' => __('Изображение', 'sage'), 'type' => 'image'],
                ['name' => 'alt', 'label' => __('Alt', 'sage'), 'type' => 'text'],
            ]),
            prometey_block_field($ctx, 'block_gallery_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_gallery_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Пусто — ведёт на /galereya/.', 'sage'),
            ]),
        ];
    }
}

/**
 * ---- Блок «Отзывы» ---------------------------------------------------------
 * testimonialsData() и resources/views/sections/testimonials.blade.php.
 */
if (! function_exists('prometey_block_testimonials')) {
    function prometey_block_testimonials(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_testimonials_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_testimonials_title', __('Заголовок', 'sage'), 'text', [
                'instructions' => __('Можно писать HTML.', 'sage'),
            ]),
            prometey_block_repeater($ctx, 'block_testimonials_items', __('Отзывы', 'sage'), [
                ['name' => 'quote', 'label' => __('Текст отзыва', 'sage'), 'type' => 'textarea', 'rows' => 4],
                ['name' => 'author', 'label' => __('Автор', 'sage'), 'type' => 'text'],
                ['name' => 'date', 'label' => __('Дата', 'sage'), 'type' => 'text', 'placeholder' => '02.03.2025'],
                ['name' => 'avatar', 'label' => __('Фото (необязательно)', 'sage'), 'type' => 'image'],
            ]),
        ];
    }
}

/**
 * ---- Блок «CTA-баннер» -----------------------------------------------------
 * ctaBand*() и resources/views/sections/cta-band.blade.php.
 *
 * Баннер включён и на страницах услуг: у услуги свои поля `service_banner_*`,
 * они остаются верхним уровнем, а глобальный блок работает запасным.
 */
if (! function_exists('prometey_block_cta')) {
    function prometey_block_cta(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_cta_title', __('Заголовок', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_cta_text', __('Текст', 'sage'), 'textarea', ['rows' => 3]),
            prometey_block_field($ctx, 'block_cta_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_cta_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Пусто — открывается форма записи (#appointment).', 'sage'),
            ]),
            prometey_block_image($ctx, 'block_cta_image', __('Фоновое изображение', 'sage')),
        ];
    }
}

/**
 * ---- Блок «Контакты и карта» -----------------------------------------------
 * contactBar(), contactsData() и sections/contact-bar + contacts-map.
 *
 * $withValues = false используется для города: адрес, телефон, почта, режим
 * работы и координаты там уже есть — это группа «Данные города». Второй набор
 * тех же полей разошёлся бы с карточкой города, поэтому город их не показывает,
 * а `App\Blocks` читает городской уровень прямо из существующей мета.
 */
if (! function_exists('prometey_block_contacts')) {
    function prometey_block_contacts(string $ctx, bool $withValues = true): array
    {
        $fields = [];

        if ($withValues) {
            $fields[] = prometey_block_field($ctx, 'block_contacts_phone', __('Телефон', 'sage'), 'text');
            $fields[] = prometey_block_field($ctx, 'block_contacts_email', __('Почта', 'sage'), 'text');
            $fields[] = prometey_block_field($ctx, 'block_contacts_address', __('Адрес', 'sage'), 'textarea', ['rows' => 2]);
            $fields[] = prometey_block_field($ctx, 'block_contacts_hours', __('Режим работы', 'sage'), 'text');
            $fields[] = prometey_block_field($ctx, 'block_contacts_lat', __('Широта (Lat)', 'sage'), 'text');
            $fields[] = prometey_block_field($ctx, 'block_contacts_lng', __('Долгота (Lng)', 'sage'), 'text');
        } else {
            $fields[] = [
                'key' => 'field_'.$ctx.'_block_contacts_city_notice',
                'label' => __('Адрес, телефон, почта, режим работы и координаты', 'sage'),
                'type' => 'message',
                'message' => __('Берутся из группы «Данные города» — это один источник с карточкой города. Второй набор полей разошёлся бы с ней.', 'sage'),
            ];
        }

        $fields[] = prometey_block_field($ctx, 'block_contacts_dispatch', __('Режим работы — выезд', 'sage'), 'text', [
            'placeholder' => 'Выезд нарколога: 15–20 минут',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_contact_title', __('Контактная строка — заголовок', 'sage'), 'text', [
            'placeholder' => 'Связаться с нами',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_phone_label', __('Контактная строка — подпись телефона', 'sage'), 'text', [
            'instructions' => __('Двоеточие и разделяющий пробел добавляются автоматически.', 'sage'),
            'placeholder' => 'Телефон:',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_email_label', __('Контактная строка — подпись почты', 'sage'), 'text', [
            'instructions' => __('Двоеточие и разделяющий пробел добавляются автоматически.', 'sage'),
            'placeholder' => 'Почта:',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_location_title', __('Контактная строка — заголовок адреса', 'sage'), 'text', [
            'placeholder' => 'Наш адрес',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_hours_title', __('Контактная строка — заголовок режима', 'sage'), 'text', [
            'placeholder' => 'Режим работы',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_intro_tag', __('Контакты — надзаголовок', 'sage'), 'text', [
            'placeholder' => 'СВЯЖИТЕСЬ С НАМИ',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_intro_title', __('Контакты — заголовок', 'sage'), 'text', [
            'placeholder' => 'Контактная информация',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_intro_text', __('Контакты — текст', 'sage'), 'textarea', ['rows' => 4]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_card_phone_title', __('Карточка — «Телефон»', 'sage'), 'text');
        $fields[] = prometey_block_field($ctx, 'block_contacts_card_hotline_title', __('Карточка — «Горячая линия»', 'sage'), 'text');
        $fields[] = prometey_block_field($ctx, 'block_contacts_card_address_title', __('Карточка — «Адрес»', 'sage'), 'text');
        $fields[] = prometey_block_field($ctx, 'block_contacts_card_hours_title', __('Карточка — «Режим работы»', 'sage'), 'text');
        $fields[] = prometey_block_field($ctx, 'block_contacts_socials_title', __('Соцсети — заголовок', 'sage'), 'text', [
            'placeholder' => 'Мы в соцсетях:',
        ]);
        $fields[] = prometey_block_field($ctx, 'block_contacts_map_title', __('Карта — заголовок', 'sage'), 'text');
        $fields[] = prometey_block_field($ctx, 'block_contacts_map_zoom', __('Карта — зум', 'sage'), 'text', [
            'placeholder' => '16',
        ]);

        return $fields;
    }
}

/**
 * ---- Блок «Документы (лицензии и сертификаты)» -----------------------------
 * Один список документов на две страницы: анонс из шести штук со ссылкой
 * на странице «О центре».
 *
 * Изображения намеренно НЕ выдуманы и не засеяны: пока редактор не загрузит
 * реальные сканы, `sections/documents.blade.php` подставляет нейтральные
 * заглушки темы (`certificate-placeholder-*.svg`) и честно об этом пишет.
 * Поэтому повторяющаяся сущность (документы) описывается здесь, а не в группе
 * конкретной страницы: иначе два шаблона разошлись бы с двумя копиями списка.
 */
if (! function_exists('prometey_block_documents')) {
    function prometey_block_documents(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_documents_tag', __('Надзаголовок', 'sage'), 'text', [
                'placeholder' => 'ЛИЦЕНЗИИ И СЕРТИФИКАТЫ',
            ]),
            prometey_block_field($ctx, 'block_documents_title', __('Заголовок', 'sage'), 'text', [
                'placeholder' => 'Сертификаты и лицензии',
            ]),
            prometey_block_repeater($ctx, 'block_documents_items', __('Документы', 'sage'), [
                ['name' => 'image', 'label' => __('Скан документа', 'sage'), 'type' => 'image'],
                ['name' => 'title', 'label' => __('Название документа (необязательно)', 'sage'), 'type' => 'text'],
            ]),
            prometey_block_field($ctx, 'block_documents_button_text', __('Ссылка «все документы» — текст', 'sage'), 'text', [
                'instructions' => __('Ссылки на отдельную страницу документов больше нет: блок показывается целиком.', 'sage'),
            ]),
        ];
    }
}

/**
 * ---- Блок «Виджеты рейтингов» ----------------------------------------------
 * Реальные виджеты отзывов организации, которые собирает App\Ratings и
 * показывают hero главной (resources/views/sections/hero.blade.php) и футер
 * (resources/views/sections/footer.blade.php).
 *
 * ГОРОД НАСЛЕДУЕТ ГЛАВНЫЙ ГОРОД. Цепочка значений — страница → город →
 * город по умолчанию → глобальная запись (см. App\Blocks::levels()): город,
 * который не заполнил свои виджеты, показывает виджеты главного города, а
 * заполненные поля конкретного города перекрывают их по каждому полю отдельно.
 *
 * Яндекс и 2ГИС — официальные <iframe>-виджеты: теме достаточно ID, стили и
 * содержимое отдаёт сам сервис. У Google официального встраиваемого рейтинга
 * нет, поэтому бейдж рисует тема: балл и число отзывов берутся из полей, а с
 * заполненным API-ключом — live из Places API (с кешем). Для 2ГИС и Google
 * поле «код виджета» принимает готовый embed-код из конструктора сервиса и
 * перекрывает ID-шные поля.
 *
 * Отдельных тумблеров «показывать» не было бы достаточно: значение '' — это и
 * «выключено», и «ещё не заполнено», а цепочка App\Blocks трактует пустое как
 * «наследуй уровень ниже». Чекбокс отделяет решение от значений.
 */
if (! function_exists('prometey_block_ratings')) {
    function prometey_block_ratings(string $ctx): array
    {
        return [
            // ---- Яндекс ----
            prometey_block_field($ctx, 'block_ratings_yandex_enabled', __('Яндекс: показывать виджет', 'sage'), 'true_false', ['ui' => 1]),
            prometey_block_field($ctx, 'block_ratings_yandex_id', __('Яндекс: ID организации', 'sage'), 'text', [
                'instructions' => __('Числовой ID из конструктора виджетов Яндекс Бизнеса — он подставляется в официальный iframe рейтинга.', 'sage'),
            ]),

            // ---- 2ГИС ----
            prometey_block_field($ctx, 'block_ratings_2gis_enabled', __('2ГИС: показывать виджет', 'sage'), 'true_false', ['ui' => 1]),
            prometey_block_field($ctx, 'block_ratings_2gis_org_id', __('2ГИС: org_id организации', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_ratings_2gis_branch_id', __('2ГИС: branch_id филиала', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_ratings_2gis_size', __('2ГИС: размер виджета', 'sage'), 'select', [
                'choices' => [
                    'mini' => __('Мини', 'sage'),
                    'medium' => __('Средний', 'sage'),
                    'large' => __('Большой', 'sage'),
                ],
                'default_value' => 'medium',
            ]),
            prometey_block_field($ctx, 'block_ratings_2gis_theme', __('2ГИС: тема', 'sage'), 'select', [
                'choices' => [
                    'light' => __('Светлая', 'sage'),
                    'dark' => __('Тёмная', 'sage'),
                ],
                'default_value' => 'light',
            ]),
            prometey_block_field($ctx, 'block_ratings_2gis_code', __('2ГИС: код виджета (перекрывает ID)', 'sage'), 'textarea', [
                'rows' => 3,
                'instructions' => __('Необязательно. Готовый embed-код из конструктора 2ГИС; если заполнен — org_id и branch_id из полей выше не используются.', 'sage'),
            ]),

            // ---- Google ----
            prometey_block_field($ctx, 'block_ratings_google_enabled', __('Google: показывать бейдж', 'sage'), 'true_false', ['ui' => 1]),
            prometey_block_field($ctx, 'block_ratings_google_place_id', __('Google: Place ID', 'sage'), 'text', [
                'instructions' => __('ID места из Google Maps: по нему бейдж ведёт на страницу отзывов.', 'sage'),
            ]),
            prometey_block_field($ctx, 'block_ratings_google_api_key', __('Google: API-ключ', 'sage'), 'text', [
                'instructions' => __('Необязательно. С ключом оценка и число отзывов подтягиваются из Places API (кеш 12 часов); без ключа цифры берутся из полей ниже.', 'sage'),
            ]),
            prometey_block_field($ctx, 'block_ratings_google_rating', __('Google: оценка', 'sage'), 'text', [
                'placeholder' => '4.9',
            ]),
            prometey_block_field($ctx, 'block_ratings_google_count', __('Google: число отзывов', 'sage'), 'text', [
                'placeholder' => '128',
            ]),
            prometey_block_field($ctx, 'block_ratings_google_code', __('Google: код виджета (перекрывает всё)', 'sage'), 'textarea', [
                'rows' => 3,
                'instructions' => __('Необязательно. Готовый embed-код внешнего виджета (например, Elfsight); если заполнен — поля выше не используются.', 'sage'),
            ]),
        ];
    }
}

if (! function_exists('prometey_block_team')) {
    /**
     * Блок «Врачи»: здесь только тексты. Сами сотрудники — записи типа
     * `doctor` (меню «Сотрудники»), см. App\View\Composers\App::teamData().
     *
     * @return array<int, array<string, mixed>>
     */
    function prometey_block_team(string $ctx): array
    {
        return [
            prometey_block_field($ctx, 'block_team_tag', __('Надзаголовок', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_team_title', __('Заголовок', 'sage'), 'textarea', ['rows' => 2]),
            prometey_block_field($ctx, 'block_team_text', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
            prometey_block_field($ctx, 'block_team_button_text', __('Кнопка — текст', 'sage'), 'text'),
            prometey_block_field($ctx, 'block_team_button_url', __('Кнопка — ссылка', 'sage'), 'text', [
                'instructions' => __('Например: /nashi-sotrudniki/.', 'sage'),
            ]),
        ];
    }
}

if (! function_exists('prometey_block_group_fields')) {
    /**
     * Поля всех шести блоков в порядке вкладок.
     *
     * @return array<int, array<string, mixed>>
     */
    function prometey_block_group_fields(string $ctx, bool $withContactValues = true): array
    {
        return array_merge(
            prometey_block_section($ctx, 'appointment', __('Форма записи', 'sage'), prometey_block_appointment($ctx)),
            prometey_block_section($ctx, 'gallery', __('Галерея / фото', 'sage'), prometey_block_gallery($ctx)),
            prometey_block_section($ctx, 'documents', __('Документы', 'sage'), prometey_block_documents($ctx)),
            prometey_block_section($ctx, 'team', __('Врачи', 'sage'), prometey_block_team($ctx)),
        prometey_block_section($ctx, 'testimonials', __('Отзывы', 'sage'), prometey_block_testimonials($ctx)),
            prometey_block_section($ctx, 'cta', __('CTA-баннер', 'sage'), prometey_block_cta($ctx)),
            prometey_block_section($ctx, 'contacts', __('Контакты и карта', 'sage'), prometey_block_contacts($ctx, $withContactValues)),
            prometey_block_section($ctx, 'ratings', __('Виджеты рейтингов', 'sage'), prometey_block_ratings($ctx)),
        );
    }
}

if (! function_exists('prometey_register_block_field_groups')) {
    /**
     * Регистрирует группы переопределений: глобальную запись, страницы,
     * секции главной на странице и города (сквозные блоки и секции главной).
     *
     * Контекст в ключах (`gb`/`pg`/`ct`/`ch`) делает ключи уникальными,
     * а `name` полей остаётся общим — по нему `App\Blocks` читает любой уровень.
     */
    function prometey_register_block_field_groups(): void
    {
        $base = [
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
            // Поля отдаются в REST: блоки переносятся между средами через API,
            // как услуги и города. Без флага группа в REST не появляется.
            'show_in_rest' => true,
        ];

        acf_add_local_field_group(array_merge($base, [
            'key' => 'group_global_blocks',
            'title' => __('Глобальные блоки', 'sage'),
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'global_block']]],
            'fields' => prometey_block_group_fields('gb'),
        ]));

        acf_add_local_field_group(array_merge($base, [
            'key' => 'group_page_blocks',
            'title' => __('Переопределение блоков', 'sage'),
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'page']]],
            'fields' => prometey_block_group_fields('pg'),
        ]));

        // Уровня «страница переопределяет секции главной» здесь нет намеренно.
        // Секции главной рендерятся только в front-page.blade.php, а главная
        // исключена из групп для прочих страниц — значит вкладки `home_*` на
        // обычной странице не читал бы никто. Это была бы мёртвая UI: десять
        // вкладок на каждом экране страницы без единого эффекта на сайт.
        // Если секция главной когда-нибудь появится на других шаблонах, группу
        // для `page` можно вернуть — `prometey_home_group_fields()` уже умеет
        // собирать её под своим контекстом ключей.

        // Город не показывает поля адреса/телефона/почты/часов/координат:
        // они уже есть в «Данных города» (см. prometey_block_contacts()).
        acf_add_local_field_group(array_merge($base, [
            'key' => 'group_city_blocks',
            'title' => __('Блоки города', 'sage'),
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'city']]],
            'fields' => prometey_block_group_fields('ct', false),
        ]));

        // Секции главной в городе — ОТДЕЛЬНАЯ группа, а не поле внутри
        // «Блоков города»: это другой набор (`home_*`) с другой цепочкой
        // (город → главная → hardcoded). Ключи `ch_` уникальны, а `name` полей
        // совпадает с главной, поэтому App\Blocks читает город по тем же
        // именам. `menu_order` ставит группу после «Данных города» и «Блоков
        // города».
        acf_add_local_field_group(array_merge($base, [
            'key' => 'group_city_home_blocks',
            'title' => __('Блоки главной', 'sage'),
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'city']]],
            'menu_order' => 20,
            'fields' => prometey_home_group_fields('ch'),
        ]));
    }
}

// Регистрация на `acf/init` (приоритет 10, после типа поля `prometey_repeater`
// на приоритете 5): к моменту сборки групп он уже доступен.
add_action('acf/init', function () {
    if (function_exists('acf_add_local_field_group') && function_exists('prometey_register_block_field_groups')) {
        prometey_register_block_field_groups();
    }
}, 10);
