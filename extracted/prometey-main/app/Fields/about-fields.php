<?php

/**
 * ACF-группа страницы «О центре» (/about/).
 *
 * Это ЕДИНСТВЕННАЯ группа, привязанная к конкретной странице, а не к типу
 * записи. Причина простая: тексты вступления, «Трёх опор» и вопросов
 * уникальны для этой страницы, а повторяющиеся сущности (контакты, фото,
 * отзывы, CTA, документы) живут в сквозных блоках (см.
 * app/Fields/global-block-fields.php), врачи — в категории
 * `nashi-sotrudniki`. Поэтому здесь только то, чего больше нигде нет.
 *
 * ПОЧЕМУ ЛОКАЦИЯ ЧЕРЕЗ ID, А НЕ СЛАГ. Правило локации `page` в ACF сравнивает
 * значение с ID записи (`ACF_Location_Post::match()`), а не со слагом, поэтому
 * `value => 'about'` на этой странице не сработало бы. ID находится в момент
 * сборки группы (`get_page_by_path('about')`), и если страницы ещё нет —
 * группа просто не регистрируется: показывать её негде. Страница создаётся
 * сама при активации темы (см. App\Seed), поэтому после активации на
 * следующем же запросе админки группа появится.
 *
 * Поля переиспользуют обёртки `prometey_home_field*()` из home-fields.php:
 * повторитель `prometey_repeater` и скалярные изображения с `return_format=id`
 * уже описаны там, второй реализации не нужно.
 */
if (! function_exists('prometey_about_page_id')) {
    /**
     * ID страницы «О центре» по слагу `about` (0 — страницы ещё нет).
     */
    function prometey_about_page_id(): int
    {
        if (! function_exists('get_page_by_path')) {
            return 0;
        }

        $page = get_page_by_path('about', OBJECT, 'page');

        return $page ? (int) $page->ID : 0;
    }
}

if (! function_exists('prometey_register_about_field_group')) {
    /**
     * Регистрирует группу полей на странице `about`.
     */
    function prometey_register_about_field_group(): void
    {
        $pageId = prometey_about_page_id();

        if (! $pageId) {
            return;
        }

        acf_add_local_field_group([
            'key' => 'group_about_page',
            'title' => __('Содержимое страницы «О центре»', 'sage'),
            'location' => [
                [
                    [
                        'param' => 'page',
                        'operator' => '==',
                        'value' => $pageId,
                    ],
                ],
            ],
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
            // Поля отдаются в REST: страницу можно перенести между средами
            // через API, как услуги и города.
            'show_in_rest' => true,
            'fields' => [
                // ---- Вступление -------------------------------------------------
                prometey_home_tab('about_tab_intro', __('Вступление', 'sage')),
                prometey_home_repeater('about_intro_paragraphs', __('Абзацы', 'sage'), [
                    ['name' => 'text', 'label' => __('Абзац', 'sage'), 'type' => 'textarea', 'rows' => 4],
                ]),
                // Кнопки «Связаться с нами» у вступления больше нет (просьба
                // заказчика), поэтому и поля её текста здесь нет: поле без
                // блока в разметке только путало бы редактора.

                // ---- Три опоры --------------------------------------------------
                prometey_home_tab('about_tab_pillars', __('Три опоры', 'sage')),
                // Заголовок у блока теперь есть всегда, поэтому поле без пометки
                // «необязательно»: пустым оно не рендерится — Blade подставит
                // нейтральное «Три опоры».
                prometey_home_field('about_pillars_title', __('Заголовок', 'sage'), 'text'),
                prometey_home_repeater('about_pillars_paragraphs', __('Абзацы', 'sage'), [
                    ['name' => 'text', 'label' => __('Абзац', 'sage'), 'type' => 'textarea', 'rows' => 5],
                ]),

                // ---- Специалисты -------------------------------------------------
                prometey_home_tab('about_tab_team', __('Наши специалисты', 'sage')),
                prometey_home_field('about_team_title', __('Заголовок', 'sage'), 'text'),
                prometey_home_field('about_team_text', __('Описание', 'sage'), 'textarea', ['rows' => 3]),
                // Портреты и должности врачей живут в записях CPT «Сотрудники»
                // и App::teamData(), поэтому здесь только шапка блока: второй
                // список разошёлся бы со страницей «Наши специалисты».

                // ---- Вопрос-ответ -----------------------------------------------
                prometey_home_tab('about_tab_faq', __('Вопрос-ответ', 'sage')),
                prometey_home_field('about_faq_title', __('Заголовок', 'sage'), 'text'),
                prometey_home_field('about_faq_intro', __('Вводный абзац', 'sage'), 'textarea', ['rows' => 3]),
                prometey_home_repeater('about_faq_items', __('Вопросы', 'sage'), [
                    ['name' => 'question', 'label' => __('Вопрос', 'sage'), 'type' => 'text'],
                    ['name' => 'answer', 'label' => __('Ответ', 'sage'), 'type' => 'textarea', 'rows' => 4],
                ]),
                prometey_home_field('about_faq_aside_text', __('Карточка справа — текст', 'sage'), 'textarea', ['rows' => 3]),
            ],
        ]);
    }
}

// Регистрация на `acf/init` (приоритет 10) — после типов полей, ровно как у
// остальных групп темы.
add_action('acf/init', function () {
    if (function_exists('acf_add_local_field_group') && function_exists('prometey_register_about_field_group')) {
        prometey_register_about_field_group();
    }
}, 10);
