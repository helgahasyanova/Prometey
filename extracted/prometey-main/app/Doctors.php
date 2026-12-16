<?php

namespace App;

class Doctors
{
    public const POST_TYPE = 'doctor';

    public const TAXONOMY = 'doctor_specialty';

    public const STAFF_SLUG = 'nashi-sotrudniki';

    public static function register(): void
    {
        register_taxonomy(self::TAXONOMY, [self::POST_TYPE], [
            'labels' => [
                'name' => __('Специальности', 'sage'),
                'singular_name' => __('Специальность', 'sage'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'hierarchical' => false,
            'rewrite' => false,
        ]);

        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => __('Сотрудники', 'sage'),
                'singular_name' => __('Сотрудник', 'sage'),
                'menu_name' => __('Сотрудники', 'sage'),
                'add_new' => __('Добавить сотрудника', 'sage'),
                'add_new_item' => __('Добавить сотрудника', 'sage'),
                'edit_item' => __('Редактировать сотрудника', 'sage'),
                'all_items' => __('Все сотрудники', 'sage'),
                'search_items' => __('Найти сотрудника', 'sage'),
                'not_found' => __('Сотрудники не найдены', 'sage'),
            ],
            'public' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-groups',
            'menu_position' => 21,
            'has_archive' => false,
            'rewrite' => [
                'slug' => self::STAFF_SLUG,
                'with_front' => false,
            ],
            'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'],
        ]);
    }

    public static function flushOnce(): void
    {
        if ((int) get_option('prometey_doctors_rewrites') >= 1) {
            return;
        }

        flush_rewrite_rules(false);
        update_option('prometey_doctors_rewrites', 1);
    }

    public static function registerAcf(): void
    {
        if (! function_exists('acf_add_local_field_group')) {
            return;
        }

        acf_add_local_field_group([
            'key' => 'group_doctor_info',
            'title' => __('Информация о сотруднике', 'sage'),
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => self::POST_TYPE]]],
            'position' => 'normal',
            'label_placement' => 'top',
            'show_in_rest' => true,
            'fields' => [
                ['key' => 'field_doctor_position', 'label' => __('Должность', 'sage'), 'name' => 'doctor_position', 'type' => 'text'],
                ['key' => 'field_doctor_experience', 'label' => __('Стаж', 'sage'), 'name' => 'doctor_experience', 'type' => 'text', 'instructions' => __('Например: 17 лет', 'sage')],
                ['key' => 'field_doctor_bio', 'label' => __('О сотруднике', 'sage'), 'name' => 'doctor_bio', 'type' => 'wysiwyg', 'tabs' => 'all', 'media_upload' => 0],
                ['key' => 'field_doctor_education', 'label' => __('Образование', 'sage'), 'name' => 'doctor_education', 'type' => 'wysiwyg', 'tabs' => 'all', 'media_upload' => 0],
            ],
        ]);
    }
}
