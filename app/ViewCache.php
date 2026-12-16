<?php

namespace App;

class ViewCache
{
        protected const OPTION = 'prometey_views_stamp';

        protected const WATCH = ['app', 'resources/views'];

        public static function register(): void
    {
        add_action('init', [self::class, 'refresh'], 20);
    }

        public static function refresh(): void
    {
        $stamp = self::stamp();

        if ($stamp === '' || get_option(self::OPTION) === $stamp) {
            return;
        }

        update_option(self::OPTION, $stamp, false);

        self::flush();
    }

        protected static function stamp(): string
    {
        $files = 0;
        $latest = 0;

        foreach (self::WATCH as $relative) {
            $dir = get_theme_file_path($relative);

            if (! is_dir($dir)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $files++;
                $latest = max($latest, (int) $file->getMTime());
            }
        }

        return $files > 0 ? md5($files.':'.$latest) : '';
    }

        protected static function flush(): void
    {
        self::flushCompiledViews();
        self::flushPageCache();
    }

        protected static function flushPageCache(): void
    {
        $dir = WP_CONTENT_DIR.'/cache/wpo-cache';

        if (! is_dir($dir)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
    }

        protected static function flushCompiledViews(): void
    {
        $path = (string) config('view.compiled');

        if ($path === '' || ! is_dir($path)) {
            return;
        }

        foreach (glob(rtrim($path, '/').'/*') ?: [] as $view) {
            if (is_dir($view)) {
                foreach (glob(rtrim($view, '/').'/*') ?: [] as $nested) {
                    @unlink($nested);
                }

                @rmdir($view);

                continue;
            }

            @unlink($view);
        }
    }
}
