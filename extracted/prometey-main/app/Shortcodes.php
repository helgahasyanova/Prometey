<?php

namespace App;

class Shortcodes
{
    public static function register(): void
    {
        add_shortcode('pax_karta', [self::class, 'karta']);
        add_shortcode('pax_vraci', [self::class, 'vraci']);
        add_shortcode('pax_city', [self::class, 'city']);
        add_shortcode('company_name', [self::class, 'companyName']);
        add_shortcode('free_consu', [self::class, 'freeConsu']);
        add_shortcode('free_consultation', [self::class, 'freeConsu']);
        add_shortcode('bestclinic_cta', [self::class, 'cta']);
        add_shortcode('cta', [self::class, 'cta']);

        foreach (['city_im', 'city_pred', 'phone', 'email', 'address', 'hours'] as $tag) {
            add_shortcode($tag, [self::class, 'city']);
        }
    }

    protected static function esc(string $value): string
    {
        return esc_html($value);
    }

    protected static function phoneUrl(): string
    {
        $phone = self::phone();

        return $phone === '' ? '' : 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
    }

    protected static function phone(): string
    {
        return trim((string) get_option('prometey_phone', ''));
    }

    /** [pax_karta] — услуги, разделы и сотрудники. */
    public static function karta(): string
    {
        $out = '<div class="pax-karta">';

        $services = get_posts([
            'post_type' => 'service',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
            'no_found_rows' => true,
        ]);

        if ($services !== []) {
            $out .= '<h2>Услуги</h2><ul>';

            foreach ($services as $service) {
                $out .= '<li><a href="' . esc_url(get_permalink($service)) . '">'
                    . self::esc(get_the_title($service)) . '</a></li>';
            }

            $out .= '</ul>';
        }

        $pages = get_pages(['sort_column' => 'menu_order,post_title', 'post_status' => 'publish']);

        if ($pages !== []) {
            $out .= '<h2>Разделы</h2><ul>';

            foreach ($pages as $page) {
                if (in_array($page->post_name, ['sample-page', 'glavnaya', 'karta-sajta'], true)) {
                    continue;
                }

                $out .= '<li><a href="' . esc_url(get_permalink($page)) . '">'
                    . self::esc(get_the_title($page)) . '</a></li>';
            }

            $out .= '</ul>';
        }

        $doctors = get_posts([
            'post_type' => Doctors::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
            'no_found_rows' => true,
        ]);

        if ($doctors !== []) {
            $out .= '<h2>Сотрудники</h2><ul>';

            foreach ($doctors as $doctor) {
                $out .= '<li><a href="' . esc_url(get_permalink($doctor)) . '">'
                    . self::esc(get_the_title($doctor)) . '</a></li>';
            }

            $out .= '</ul>';
        }

        return $out . '</div>';
    }

    /** [pax_vraci] или [pax_vraci speciality="psiholog"] — сотрудники. */
    public static function vraci(array $atts = []): string
    {
        $speciality = sanitize_key((string) ($atts['speciality'] ?? ''));

        $args = [
            'post_type' => Doctors::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
            'no_found_rows' => true,
        ];

        if ($speciality !== '') {
            $args['tax_query'] = [[
                'taxonomy' => Doctors::TAXONOMY,
                'field' => 'slug',
                'terms' => $speciality,
            ]];
        }

        $doctors = get_posts($args);

        if ($doctors === []) {
            return '';
        }

        $out = '<ul class="pax-vraci-list">';

        foreach ($doctors as $doctor) {
            $position = function_exists('get_field') ? get_field('doctor_position', $doctor->ID) : '';
            $out .= '<li class="pax-vraci-list__item">'
                . '<a href="' . esc_url(get_permalink($doctor)) . '">' . self::esc(get_the_title($doctor)) . '</a>';

            if (is_string($position) && $position !== '') {
                $out .= ' <span class="pax-vraci-list__role">' . self::esc($position) . '</span>';
            }

            $out .= '</li>';
        }

        return $out . '</ul>';
    }

    /** [pax_city field="city_pred"] и алиасы [city_pred], [phone], [address]… */
    public static function city($atts = [], $content = null, string $tag = ''): string
    {
        $atts = is_array($atts) ? $atts : [];
        $field = trim((string) ($atts['field'] ?? ''));

        if ($field === '') {
            $field = in_array($tag, ['pax_city', ''], true) ? 'city_im' : $tag;
        }

        $map = [
            'phone' => self::phone(),
            'email' => trim((string) get_option('prometey_contact_email', '')),
            'address' => trim((string) get_option('prometey_address', '')),
            'hours' => trim((string) get_option('prometey_hours', '')),
            'city_im' => '',
            'city_pred' => '',
        ];

        $value = '';

        if (in_array($field, ['city_im', 'city_pred'], true)) {
            $value = (string) City::replace('[' . $field . ']');
        }

        if ($value === '' || $value === '[' . $field . ']') {
            $value = $map[$field] ?? '';
        }

        return self::esc($value);
    }

    /** [company_name] */
    public static function companyName(): string
    {
        $name = trim((string) get_bloginfo('name'));

        return self::esc($name !== '' ? $name : 'Прометей');
    }

    protected static function ctaMarkup(array $atts, string $modifier): string
    {
        $title = (string) ($atts['title'] ?? '');
        $text = (string) ($atts['text'] ?? '');
        $button = (string) ($atts['button'] ?? '');
        $url = trim((string) ($atts['url'] ?? ''));
        $url = $url !== '' ? $url : self::phoneUrl();

        $out = '<div class="pax-shortcode-cta pax-shortcode-cta--' . esc_attr($modifier) . '">';
        $out .= '<h3 class="pax-shortcode-cta__title">' . self::esc($title) . '</h3>';
        $out .= '<p class="pax-shortcode-cta__text">' . self::esc($text) . '</p>';
        $out .= '<div class="pax-shortcode-cta__actions">';
        $out .= '<a class="pax-shortcode-cta__btn" href="' . esc_url($url) . '">'
            . '<span>' . self::esc($button) . '</span></a>';
        $out .= '<span class="pax-shortcode-cta__note">'
            . self::esc((string) get_option('prometey_cta_note', '')) . '</span>';
        $out .= '</div></div>';

        return $out;
    }

    /** [free_consu] / [free_consultation] */
    public static function freeConsu(array $atts = []): string
    {
        $atts = shortcode_atts([
            'title' => 'Бесплатная консультация нарколога',
            'text' => 'Позвоните — специалист выслушает, оценит ситуацию и подскажет, что делать дальше. Конфиденциально, без постановки на учёт.',
            'button' => 'Бесплатная консультация',
            'url' => '',
        ], $atts, 'free_consu');

        return self::ctaMarkup((array) $atts, 'free');
    }

    /** [cta] / [bestclinic_cta] */
    public static function cta(array $atts = []): string
    {
        $atts = shortcode_atts([
            'title' => 'Не знаете, с чего начать? Начните с разговора',
            'text' => 'Один звонок — и станет понятнее, что делать дальше. Специалист ответит на вопросы и предложит подходящий вариант помощи. Конфиденциально, круглосуточно.',
            'button' => 'Получить консультацию',
            'url' => '',
        ], $atts, 'cta');

        return self::ctaMarkup((array) $atts, 'universal');
    }
}
