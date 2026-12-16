<?php

/**
 * ACF-поля города и страница «Настройки темы → Глобальные».
 *
 * «Данные города» — поля записи типа `city` (см. app/setup.php). Регион здесь
 * выбирается из таксономии `region`, а не вводится текстом: по нему города
 * группируются, и он же даёт отдельный экран «Регионы» в админке.
 *
 * Глобальные настройки темы хранятся обычной опцией WordPress
 * (`prometey_default_city`), а не через ACF Options Page, — в бесплатной
 * версии ACF `acf_add_options_page()` недоступна. Опция используется
 * на основном домене, когда город не удаётся определить по поддомену
 * (см. App\City::current()).
 *
 * «Находится в Республике Татарстан» намеренно отсутствует: при реальной
 * таксономии регионов булев флаг «в Татарстане» дублировал бы её и ломался бы
 * на любом другом регионе.
 */
if (! function_exists('prometey_city_field')) {
    /**
     * Короткая обёртка над скалярным полем ACF.
     */
    function prometey_city_field(string $key, string $label, string $type = 'text', array $extra = []): array
    {
        return array_merge([
            'key' => 'field_'.$key,
            'name' => $key,
            'label' => $label,
            'type' => $type,
        ], $extra);
    }
}

if (! function_exists('prometey_register_city_field_group')) {
    /**
     * Регистрирует группу полей «Данные города» на записях типа `city`.
     */
    function prometey_register_city_field_group(): void
    {
        acf_add_local_field_group([
            'key' => 'group_city_data',
            'title' => __('Данные города', 'sage'),
            'location' => [
                [
                    [
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'city',
                    ],
                ],
            ],
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
            // Поля доступны в REST (`acf` в /wp-json/wp/v2/city): города
            // переносятся между средами через API, а без флага группа в REST
            // не отдаётся и запись молча пропадает.
            'show_in_rest' => true,
            'fields' => [
                prometey_city_field('city_im', __('Именительный падеж', 'sage'), 'text', [
                    'instructions' => __('Например: Казань', 'sage'),
                    'required' => 1,
                ]),
                prometey_city_field('city_pred', __('Предложный падеж', 'sage'), 'text', [
                    'instructions' => __('Например: в Казани', 'sage'),
                    'required' => 1,
                ]),
                prometey_city_field('city_region', __('Регион', 'sage'), 'taxonomy', [
                    'taxonomy' => 'region',
                    'field_type' => 'select',
                    'allow_null' => 1,
                    'multiple' => 0,
                    'add_term' => 1,
                    // Термин действительно привязывается к городу: без этих
                    // флагов выбор региона остался бы только в мете, а колонка
                    // «Регион» в списке городов и фильтр по термину — пустыми.
                    'load_terms' => 1,
                    'save_terms' => 1,
                    'return_format' => 'id',
                ]),
                prometey_city_field('city_region_capital', __('Столица региона', 'sage'), 'true_false', [
                    'ui' => 1,
                ]),
                prometey_city_field('city_address', __('Адрес', 'sage'), 'textarea', [
                    'rows' => 2,
                ]),
                // Координаты — обычный `text`, как в макете: падежи и адрес
                // редактируются вручную, а десятичные значения в поле типа
                // `number` браузер округлял бы шагом по умолчанию.
                prometey_city_field('city_lat', __('Широта (Lat)', 'sage'), 'text'),
                prometey_city_field('city_lng', __('Долгота (Lng)', 'sage'), 'text'),
                prometey_city_field('city_email', __('Почта', 'sage'), 'email'),
                prometey_city_field('city_hours', __('Режим работы', 'sage'), 'text'),
                prometey_city_field('city_phone', __('Телефон', 'sage'), 'text'),
                prometey_city_field('city_phone_note', __('Комментарий к телефону', 'sage'), 'text'),
                prometey_city_field('city_phone_2', __('Телефон 2', 'sage'), 'text'),
                prometey_city_field('city_phone_2_note', __('Комментарий к телефону 2', 'sage'), 'text'),
            ],
        ]);
    }
}

// Группа регистрируется на `acf/init`, когда ACF уже загружен.
add_action('acf/init', function () {
    if (function_exists('acf_add_local_field_group') && function_exists('prometey_register_city_field_group')) {
        prometey_register_city_field_group();
    }
}, 10);

if (! function_exists('prometey_render_global_settings_page')) {
    /**
     * Экран «Настройки темы → Глобальные».
     */
    function prometey_render_global_settings_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $selected = (int) get_option('prometey_default_city');
        $cities = get_posts([
            'post_type' => 'city',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Глобальные настройки', 'sage'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('prometey_theme_settings'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="prometey_default_city"><?php echo esc_html__('Город по умолчанию', 'sage'); ?></label>
                        </th>
                        <td>
                            <select name="prometey_default_city" id="prometey_default_city">
                                <option value="0"><?php echo esc_html__('— Не выбран —', 'sage'); ?></option>
                                <?php foreach ($cities as $city) { ?>
                                    <option value="<?php echo esc_attr((string) $city->ID); ?>" <?php selected($selected, $city->ID); ?>>
                                        <?php echo esc_html(get_the_title($city)); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <p class="description">
                                <?php echo esc_html__('Показывается на основном домене, когда город не определён по поддомену.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_yandex_maps_key"><?php echo esc_html__('Яндекс.Карты: API-ключ', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   class="regular-text"
                                   name="prometey_yandex_maps_key"
                                   id="prometey_yandex_maps_key"
                                   value="<?php echo esc_attr((string) get_option('prometey_yandex_maps_key')); ?>"
                                   autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Ключ JavaScript API Яндекс.Карт для блока «Наши контакты» на /kontakty/ и страницах услуг. Пусто — вместо карты показываются адрес и ссылка на Яндекс.Карты.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_tg_bot_token"><?php echo esc_html__('Telegram: токен бота', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_tg_bot_token" id="prometey_tg_bot_token"
                                   value="<?php echo esc_attr((string) get_option('prometey_tg_bot_token')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Токен бота из @BotFather — заявки с форм уходят в указанный чат.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_tg_chat_id"><?php echo esc_html__('Telegram: ID чата', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_tg_chat_id" id="prometey_tg_chat_id"
                                   value="<?php echo esc_attr((string) get_option('prometey_tg_chat_id')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Например -1001234567890 (у групп знак минус).', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_phone"><?php echo esc_html__('Телефон', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_phone" id="prometey_phone"
                                   value="<?php echo esc_attr((string) get_option('prometey_phone')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Подставляется в шорткоды [phone] и в кнопки CTA-блоков статей.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_contact_email"><?php echo esc_html__('Почта', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="email" class="regular-text" name="prometey_contact_email" id="prometey_contact_email"
                                   value="<?php echo esc_attr((string) get_option('prometey_contact_email')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Для шорткода [email]. Заявки с форм настраиваются отдельно ниже.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_address"><?php echo esc_html__('Адрес', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_address" id="prometey_address"
                                   value="<?php echo esc_attr((string) get_option('prometey_address')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Для шорткода [address].', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_hours"><?php echo esc_html__('Режим работы', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_hours" id="prometey_hours"
                                   value="<?php echo esc_attr((string) get_option('prometey_hours')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Для шорткода [hours].', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_cta_note"><?php echo esc_html__('Подпись под кнопкой в CTA-блоках', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="text" class="regular-text" name="prometey_cta_note" id="prometey_cta_note"
                                   value="<?php echo esc_attr((string) get_option('prometey_cta_note')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Например: Круглосуточно · анонимно · без постановки на учёт.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="prometey_leads_email"><?php echo esc_html__('Почта для заявок', 'sage'); ?></label>
                        </th>
                        <td>
                            <input type="email" class="regular-text" name="prometey_leads_email" id="prometey_leads_email"
                                   value="<?php echo esc_attr((string) get_option('prometey_leads_email')); ?>" autocomplete="off">
                            <p class="description">
                                <?php echo esc_html__('Необязательно: копия заявки письмом. Пусто — заявки идут только в Telegram.', 'sage'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

// Пункт «Настройки темы» с единственным подпунктом «Глобальные»: у подпункта
// тот же slug, что у родителя, поэтому WordPress показывает его вместо
// автосозданного первого пункта и не дублирует страницу.
add_action('admin_menu', function () {
    if (! function_exists('add_menu_page')) {
        return;
    }

    add_menu_page(
        __('Настройки темы', 'sage'),
        __('Настройки темы', 'sage'),
        'manage_options',
        'prometey-theme-settings',
        'prometey_render_global_settings_page',
        'dashicons-admin-generic',
        61
    );

    add_submenu_page(
        'prometey-theme-settings',
        __('Глобальные', 'sage'),
        __('Глобальные', 'sage'),
        'manage_options',
        'prometey-theme-settings',
        'prometey_render_global_settings_page'
    );
});

// Опция «город по умолчанию» — через Settings API (ACF Options Pages в
// бесплатном ACF недоступны).
//
// Регистрируется на `init`, а не `admin_init`: REST-запросы не проходят через
// wp-admin, поэтому `admin_init` на них не срабатывает и опция не попала бы в
// `/wp-json/wp/v2/settings`. `show_in_rest` включает опцию в этот эндпоинт,
// чтобы город по умолчанию можно было задать через API.
add_action('init', function () {
    register_setting('prometey_theme_settings', 'prometey_default_city', [
        'type' => 'integer',
        'sanitize_callback' => 'absint',
        'default' => 0,
        'show_in_rest' => true,
    ]);

    // Ключ Яндекс.Карт. Раньше читался из `.env`, но файла на сервере нет —
    // карта не инициализировалась. Теперь это обычная настройка темы: её
    // правит заказчик из админки, а `show_in_rest` позволяет задать ключ
    // через `/wp-json/wp/v2/settings` (там же, где «город по умолчанию»).
    register_setting('prometey_theme_settings', 'prometey_yandex_maps_key', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_phone', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_contact_email', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_address', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_hours', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_cta_note', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
        'show_in_rest' => true,
    ]);

    register_setting('prometey_theme_settings', 'prometey_leads_email', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_email',
        'default' => '',
    ]);

    register_setting('prometey_theme_settings', 'prometey_tg_bot_token', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ]);
});
