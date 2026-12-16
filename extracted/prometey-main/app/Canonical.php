<?php

namespace App;

class Canonical
{
    public static function register(): void
    {
        add_filter('get_canonical_url', [self::class, 'filterPostUrl'], 10, 2);
        add_action('wp_head', [self::class, 'printForArchive'], 9);
    }

        public static function filterPostUrl($url, $post)
    {
        if (! $post instanceof \WP_Post || $post->post_type !== 'post') {
            return $url;
        }

        $path = (string) wp_parse_url((string) get_permalink($post), PHP_URL_PATH);

        return City::apexUrl($path !== '' ? $path : '/');
    }

        public static function printForArchive(): void
    {
        if (! self::isBlogArchive()) {
            return;
        }

        printf('<link rel="canonical" href="%s" />'."\n", esc_url(City::apexUrl(City::currentPath())));
    }

        protected static function isBlogArchive(): bool
    {
        return is_home() || is_category() || is_tag() || is_date() || is_author();
    }
}
