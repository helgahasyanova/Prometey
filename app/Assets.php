<?php

namespace App;

class Assets
{
        protected const LEAN_STYLES = ['wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles'];

    public static function register(): void
    {
        add_action('wp', [self::class, 'stripCoreAssets']);
        add_action('wp_enqueue_scripts', [self::class, 'dequeueLeanStyles'], 100);

        add_action('init', [self::class, 'dropEmoji'], 5);
    }

        public static function isLeanPage(): bool
    {
        if (is_admin()) {
            return false;
        }

        if (is_front_page() || is_home() || is_archive() || is_search() || is_singular('service')) {
            return true;
        }

        return false;
    }

        public static function stripCoreAssets(): void
    {
        if (! self::isLeanPage()) {
            return;
        }

        remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles_custom_css');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles');
        remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
        remove_action('wp_head', 'wp_enqueue_global_styles_custom_css');
    }

        public static function dequeueLeanStyles(): void
    {
        if (! self::isLeanPage()) {
            return;
        }

        foreach (self::LEAN_STYLES as $handle) {
            wp_dequeue_style($handle);
        }
    }

        public static function wantsVitals(): bool
    {
        return isset($_GET['perf']) && $_GET['perf'] !== '';
    }

        public static function srcsetFor(string $url, string $size = 'full'): string
    {
        static $cache = [];

        if ($url === '') {
            return '';
        }

        if (array_key_exists($url, $cache)) {
            return $cache[$url];
        }

        $id = attachment_url_to_postid($url);

        if (! $id) {
            $id = self::attachmentIdByUrl($url);
        }

        if ($id && function_exists('wp_get_attachment_image_srcset')) {
            return $cache[$url] = (wp_get_attachment_image_srcset($id, $size) ?: '');
        }

        return $cache[$url] = self::staticSrcset($url);
    }

        protected static function staticSrcset(string $url): string
    {
        static $byName = null;
        static $widths = [];

        if ($byName === null) {
            $byName = [];
            $manifest = get_theme_file_path('public/build/manifest.json');

            if (is_file($manifest)) {
                $decoded = json_decode((string) file_get_contents($manifest), true);

                foreach (is_array($decoded) ? $decoded : [] as $source => $entry) {
                    $file = is_array($entry) ? (string) ($entry['file'] ?? '') : '';

                    if ($file !== '') {
                        $byName[basename($file)] = (string) $source;
                    }
                }
            }
        }

        $name = basename((string) wp_parse_url($url, PHP_URL_PATH));
        $source = $byName[$name] ?? '';

        if ($source === '' || ! preg_match('/\.(jpe?g|png)$/i', $source)) {
            return '';
        }

        $candidates = [];

        foreach ([480, 800] as $target) {
            $variant = (string) preg_replace('/(\.\w+)$/', '-'.$target.'$1', $source);
            $path = get_theme_file_path($variant);

            if (! is_file($path)) {
                continue;
            }

            $size = @getimagesize($path);
            $width = (int) ($size[0] ?? 0);

            if ($width > 0) {
                $candidates[$width] = self::themeAssetUrl($variant);
            }
        }

        if ($candidates === []) {
            return '';
        }

        $path = get_theme_file_path($source);

        if (is_file($path)) {
            $size = @getimagesize($path);
            $width = (int) ($size[0] ?? 0);

            if ($width > 0) {
                $candidates[$width] = $url;
            }
        }

        ksort($candidates);

        $parts = [];

        foreach ($candidates as $width => $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                $parts[] = $candidate.' '.$width.'w';
            }
        }

        return implode(', ', $parts);
    }

        protected static function themeAssetUrl(string $path): string
    {
        try {
            return (string) \Illuminate\Support\Facades\Vite::asset($path);
        } catch (\Throwable) {
            return (string) get_theme_file_uri($path);
        }
    }

        protected static function attachmentIdByUrl(string $url): int
    {
        global $wpdb;

        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $file = preg_replace('/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', basename($path));

        if ($file === '' || $file === $path) {
            return 0;
        }

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta}
             WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s
             ORDER BY post_id ASC LIMIT 1",
            '%'.esc_sql($file)
        ));
    }

        public static function dropEmoji(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('emoji_svg_url', '__return_false');
    }
}
