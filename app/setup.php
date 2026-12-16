<?php

/**
 * Theme setup.
 */

namespace App;

use Illuminate\Support\Facades\Vite;

/**
 * ACF: собственный повторитель и группы полей страниц услуг.
 *
 * Файл регистрирует тип поля `prometey_repeater` (замена ACF PRO Repeater) и
 * группу полей «Содержимое услуги». Хуки навешиваются на `acf/init`, поэтому
 * подключение безопасно и без активного ACF — функции просто не вызовутся.
 */
require_once __DIR__.'/Fields/service-fields.php';

/**
 * ACF: данные города и настройки темы.
 *
 * Подключается рядом с полями услуг: тип записи `city`, его группа полей и
 * страница «Настройки темы → Глобальные» живут в одном файле.
 */
require_once __DIR__.'/Fields/city-fields.php';

/**
 * ACF: блоки главной страницы.
 *
 * Контент главной редактируется из админки страницы-главной (группа «Блоки
 * главной», левые вкладки). Поля читает композер App только на главной и с
 * откатом на прежние hardcoded-массивы, поэтому без заполненных полей сайт
 * выглядит ровно как раньше.
 */
require_once __DIR__.'/Fields/home-fields.php';

/**
 * ACF: глобальные блоки и их переопределения.
 *
 * Пять сквозных блоков (форма записи, галерея, отзывы, CTA-баннер, контакты)
 * живут в одной записи `global_block` и переопределяются на странице и в
 * городе. Группы собираются из общих функций, поэтому блок не может
 * «разъехаться» между уровнями. Подключается после home-fields.php: файл
 * переиспользует его обёртки полей.
 */
require_once __DIR__.'/Fields/global-block-fields.php';

/**
 * ACF: содержимое страницы «О центре» (/about/).
 *
 * Единственная группа, привязанная к конкретной странице, а не к типу записи:
 * вступление, «Три опоры», вопросы и видео уникальны для неё, а всё
 * повторяющееся (контакты, фото, отзывы, документы, CTA) живёт в сквозных
 * блоках. Подключается после home-fields.php: переиспользует его обёртки полей.
 */
require_once __DIR__.'/Fields/about-fields.php';

/**
 * Подстановка города в тексты.
 *
 * Токены `[city_im]` / `[city_pred]` заменяются на фронтенде в контенте,
 * заголовках, отрывках и ACF-значениях (text/textarea/wysiwyg). В админке
 * фильтры не навешиваются, иначе редактор сохранил бы уже подставленный город.
 */
City::registerFilters();

/**
 * REST-роут со списком городов для переключателя в шапке.
 *
 * Модалка печатает только оболочку, а список (при сотне городов — десятки
 * килобайт) грузится по клику: иначе он попадал бы в HTML каждой страницы.
 * Тот же приём, что в проекте narcology (см. App\City::registerRestRoute()).
 */
City::registerRestRoute();

/**
 * Канонические адреса блога на основном домене.
 *
 * Записи, рубрики и архивы блога одинаковы на всех городах, поэтому их
 * canonical ведёт на апекс, а не на текущий поддомен (см. App\Canonical).
 */
Canonical::register();

/**
 * Городские переопределения страниц услуг и «О центре».
 *
 * Механизм из проекта narcology: переключатель города в админке, а имена полей
 * при загрузке/сохранении получают суффикс `__city_ID` (см. App\CityOverrides).
 * Сквозные блоки и секции главной им не пользуются — там поля на записи города.
 */
CityOverrides::register();

/**
 * Сброс кэша городов.
 *
 * Отдельно от фильтров подстановки: фильтры в админке не нужны, а транзиент
 * `prometey_cities` должен сбрасываться как раз при правке города в админке,
 * чтобы новый город появился в переключателе сразу (см. City::cities()).
 */
City::registerCacheInvalidation();

/**
 * Создание страниц и категорий, которые ждёт тема.
 *
 * При активации темы недостающие объекты (страницы «О центре», «Сертификаты
 * и лицензии», «Контакты», «Фотогалерея», «Политика конфиденциальности»,
 * страница записей и категории врачей/акций) создаются автоматически — иначе
 * ссылки курированной навигации и подвала ведут в 404. Повторный запуск —
 * no-op: существующие объекты по слагу не перезаписываются.
 */
Seed::register();

/**
 * Сброс кеша скомпилированных шаблонов после деплоя.
 *
 * Blade пересобирает шаблон только если исходник новее скомпилированного файла,
 * а деплой с сохранением дат правки это правило ломает: на сервере лежит
 * правильный шаблон, но правка не видна. Сверяем отпечаток кода темы и чистим
 * кеш, когда он изменился (см. App\ViewCache).
 */
ViewCache::register();

/**
 * Чистка критического пути: чужие стили и скрипты.
 *
 * На «наших» страницах (главная, архивы, услуги) не нужны таблица стилей
 * библиотеки блоков (~138 КБ), инлайновые global styles из theme.json
 * (~108 КБ в HTML) и эмодзи-полифилл (~22 КБ) — см. App\Assets.
 */
Assets::register();

/**
 * Inject styles into the block editor.
 *
 * @return array
 */
add_filter('block_editor_settings_all', function ($settings) {
    $style = Vite::asset('resources/css/editor.css');

    $settings['styles'][] = [
        'css' => "@import url('{$style}')",
    ];

    return $settings;
});

/**
 * Inject scripts into the block editor.
 *
 * @return void
 */
add_action('admin_head', function () {
    if (! get_current_screen()?->is_block_editor()) {
        return;
    }

    if (! Vite::isRunningHot()) {
        $dependencies = json_decode(Vite::content('editor.deps.json'));

        foreach ($dependencies as $dependency) {
            if (! wp_script_is($dependency)) {
                wp_enqueue_script($dependency);
            }
        }
    }
    echo Vite::withEntryPoints([
        'resources/js/editor.js',
    ])->toHtml();
});

/**
 * Use the generated theme.json file.
 *
 * @return string
 */
add_filter('theme_file_path', function ($path, $file) {
    return $file === 'theme.json'
        ? public_path('build/assets/theme.json')
        : $path;
}, 10, 2);

/**
 * Disable on-demand block asset loading.
 *
 * @link https://core.trac.wordpress.org/ticket/61965
 */
add_filter('should_load_separate_core_block_assets', '__return_false');

/**
 * Register the initial theme setup.
 *
 * @return void
 */
add_action('after_setup_theme', function () {
    /**
     * Disable full-site editing support.
     *
     * @link https://wptavern.com/gutenberg-10-5-embeds-pdfs-adds-verse-block-color-options-and-introduces-new-patterns
     */
    remove_theme_support('block-templates');

    /**
     * Register the navigation menus.
     *
     * @link https://developer.wordpress.org/reference/functions/register_nav_menus/
     */
    register_nav_menus([
        'primary_navigation' => __('Primary Navigation', 'sage'),
    ]);

    /**
     * Disable the default block patterns.
     *
     * @link https://developer.wordpress.org/block-editor/developers/themes/theme-support/#disabling-the-default-block-patterns
     */
    remove_theme_support('core-block-patterns');

    /**
     * Enable custom logo support.
     *
     * @link https://developer.wordpress.org/themes/functionality/custom-logo/
     */
    add_theme_support('custom-logo', [
        'height' => 50,
        'width' => 165,
        'flex-height' => true,
        'flex-width' => true,
    ]);

    /**
     * Enable plugins to manage the document title.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#title-tag
     */
    add_theme_support('title-tag');

    /**
     * Enable post thumbnail support.
     *
     * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
     */
    add_theme_support('post-thumbnails');

    /**
     * Enable responsive embed support.
     *
     * @link https://developer.wordpress.org/block-editor/how-to-guides/themes/theme-support/#responsive-embedded-content
     */
    add_theme_support('responsive-embeds');

    /**
     * Enable HTML5 markup support.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#html5
     */
    add_theme_support('html5', [
        'caption',
        'comment-form',
        'comment-list',
        'gallery',
        'search-form',
        'script',
        'style',
    ]);

    /**
     * Enable selective refresh for widgets in customizer.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#customize-selective-refresh-widgets
     */
    add_theme_support('customize-selective-refresh-widgets');
}, 20);

/**
 * Register the theme sidebars.
 *
 * @return void
 */
add_action('widgets_init', function () {
    $config = [
        'before_widget' => '<section class="widget %1$s %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<h3>',
        'after_title' => '</h3>',
    ];

    register_sidebar([
        'name' => __('Primary', 'sage'),
        'id' => 'sidebar-primary',
    ] + $config);

    register_sidebar([
        'name' => __('Footer', 'sage'),
        'id' => 'sidebar-footer',
    ] + $config);
});

/**
 * Register the `service` custom post type.
 *
 * The reference site publishes every treatment as its own page under
 * /uslugi/. Letting WordPress own the URLs is less code than hand-rolled
 * rewrite rules and gives us the /uslugi/ archive for free.
 *
 * Note: a code-only registration does not create the URLs until rewrite rules
 * are flushed — re-save Settings → Permalinks (or run `wp rewrite flush`) once
 * after deploying this.
 *
 * @link https://developer.wordpress.org/reference/functions/register_post_type/
 */
add_action('init', function () {
    register_post_type('service', [
        'labels' => [
            'name' => __('Услуги', 'sage'),
            'singular_name' => __('Услуга', 'sage'),
            'menu_name' => __('Услуги', 'sage'),
            'all_items' => __('Все услуги', 'sage'),
            'add_new_item' => __('Добавить услугу', 'sage'),
            'edit_item' => __('Редактировать услугу', 'sage'),
            'new_item' => __('Новая услуга', 'sage'),
            'view_item' => __('Просмотреть услугу', 'sage'),
            'search_items' => __('Искать услуги', 'sage'),
            'not_found' => __('Услуги не найдены', 'sage'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-heart',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => 'uslugi',
        // `with_front` is off so the CPT keeps the flat /uslugi/<slug>/ URL even
        // when the blog permalink base is set to /blog/%postname%/ — otherwise
        // WordPress prepends the post front and the service pages move to
        // /blog/uslugi/<slug>/.
        'rewrite' => ['slug' => 'uslugi', 'with_front' => false],
    ]);
}, 0);

/**
 * Register the `city` post type and its `region` taxonomy.
 *
 * Каждый город — отдельная запись: из неё берётся слаг поддомена
 * (`ufa` → https://ufa.prometey.clinic) и падежи для токенов
 * `[city_im]` / `[city_pred]` (см. app/City.php). Публичных страниц у города
 * нет: это контейнер данных для мультигородского сайта, поэтому
 * `public => false` и `rewrite => false`.
 *
 * `region` — иерархическая таксономия без публичных страниц. Она привязана к
 * `city`, поэтому WordPress сам добавляет пункт «Регионы» в меню «Города».
 *
 * Регистрируется позже услуг (init приоритет 10), поэтому пункт «Города»
 * встаёт в админ-меню сразу под «Услуги».
 *
 * @link https://developer.wordpress.org/reference/functions/register_post_type/
 * @link https://developer.wordpress.org/reference/functions/register_taxonomy/
 */
add_action('init', function () {
    register_post_type('city', [
        'labels' => [
            'name' => __('Города', 'sage'),
            'singular_name' => __('Город', 'sage'),
            'menu_name' => __('Города', 'sage'),
            'all_items' => __('Все города', 'sage'),
            'add_new_item' => __('Добавить город', 'sage'),
            'edit_item' => __('Редактировать город', 'sage'),
            'new_item' => __('Новый город', 'sage'),
            'view_item' => __('Просмотреть город', 'sage'),
            'search_items' => __('Искать города', 'sage'),
            'not_found' => __('Города не найдены', 'sage'),
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true,
        'supports' => ['title'],
        'menu_icon' => 'dashicons-location-alt',
        'rewrite' => false,
    ]);

    register_taxonomy('region', ['city'], [
        'labels' => [
            'name' => __('Регионы', 'sage'),
            'singular_name' => __('Регион', 'sage'),
            'menu_name' => __('Регионы', 'sage'),
            'all_items' => __('Все регионы', 'sage'),
            'add_new_item' => __('Добавить регион', 'sage'),
            'edit_item' => __('Редактировать регион', 'sage'),
            'new_item' => __('Новый регион', 'sage'),
            'search_items' => __('Искать регионы', 'sage'),
            'not_found' => __('Регионы не найдены', 'sage'),
        ],
        'hierarchical' => true,
        'public' => false,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_rest' => true,
        'rewrite' => false,
    ]);
}, 10);

/**
 * Register the `global_block` post type.
 *
 * Одна запись этого типа хранит общие значения сквозных блоков (форма записи,
 * галерея, отзывы, CTA-баннер, контакты) для всех страниц и городов. Публичных
 * страниц у записи нет: это контейнер настроек, а не контент, поэтому
 * `public => false` и `rewrite => false`.
 *
 * Регистрируется ПОСЛЕ городов (тот же init, приоритет 11), поэтому пункт
 * «Глобальные блоки» встаёт в админ-меню сразу под «Города».
 *
 * Какая именно запись считается глобальной, решает App\Blocks::globalId():
 * самая старая опубликованная по ID. Заголовок ни на что не влияет — его можно
 * переименовать, не сломав настройки.
 *
 * @link https://developer.wordpress.org/reference/functions/register_post_type/
 */
add_action('init', function () {
    register_post_type('global_block', [
        'labels' => [
            'name' => __('Глобальные блоки', 'sage'),
            'singular_name' => __('Глобальный блок', 'sage'),
            'menu_name' => __('Глобальные блоки', 'sage'),
            'all_items' => __('Все глобальные блоки', 'sage'),
            'add_new_item' => __('Добавить глобальный блок', 'sage'),
            'edit_item' => __('Редактировать глобальный блок', 'sage'),
            'new_item' => __('Новый глобальный блок', 'sage'),
            'view_item' => __('Просмотреть глобальный блок', 'sage'),
            'search_items' => __('Искать глобальные блоки', 'sage'),
            'not_found' => __('Глобальные блоки не найдены', 'sage'),
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true,
        'supports' => ['title'],
        'menu_icon' => 'dashicons-block-default',
        'rewrite' => false,
    ]);
}, 11);

/**
 * Предупреждение о лишних записях «Глобальные блоки».
 *
 * App\Blocks::globalId() применяет РОВНО ОДНУ запись — самую старую
 * опубликованную по ID (детерминированно, без опции-указателя). Вторая и
 * последующие записи молча игнорируются, и это легко не заметить: редактор
 * заполнит «свежую» запись и будет ждать изменений на сайте. Поэтому при
 * нескольких опубликованных записях показываем предупреждение с ID той,
 * которая реально применяется.
 *
 * Правило разрешения при этом НЕ меняется — это только подсказка. Показывается
 * лишь тем, кто может править такие записи (иначе шумела бы в кабинетах ролей,
 * которые всё равно ничего не смогут сделать).
 */
add_action('admin_notices', function () {
    $type = get_post_type_object('global_block');

    if (! $type || ! current_user_can($type->cap->edit_posts)) {
        return;
    }

    $ids = get_posts([
        'post_type' => 'global_block',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
        'fields' => 'ids',
        'no_found_rows' => true,
    ]);

    if (count($ids) < 2) {
        return;
    }

    printf(
        '<div class="notice notice-warning"><p>%s</p></div>',
        esc_html(sprintf(
            /* translators: 1: общее число записей, 2: ID применяемой записи, 3: список игнорируемых ID. */
            __('Найдено несколько записей «Глобальные блоки» (%1$d). Применяется только самая старая опубликованная — ID %2$d. Остальные записи (%3$s) игнорируются: удалите их или перенесите в черновик.', 'sage'),
            count($ids),
            (int) $ids[0],
            implode(', ', array_map('intval', array_slice($ids, 1)))
        ))
    );
});

/**
 * Метрика грузится только после первого взаимодействия с сайтом.
 * Сниппет плагина забираем и меняем вставку tag.js на push в очередь; очередь
 * разбирает сам tag.js, поэтому ym(...) не теряется. Плагина нет или сниппет
 * изменился — печатаем как есть, счётчик просто грузится раньше.
 */
add_action('wp_head', function () {
    if (is_admin() || ! class_exists('YaMetrikaFrontend')) {
        return;
    }

    $metrika = \YaMetrikaFrontend::getInstance();

    if (! method_exists($metrika, 'printPageCounters')) {
        return;
    }

    remove_action('wp_head', [$metrika, 'printPageCounters'], 15);

    ob_start();
    $metrika->printPageCounters();
    $counter = (string) ob_get_clean();

    if ($counter === '') {
        return;
    }

    $insert = 'a.parentNode.insertBefore(k, a)';

    if (! str_contains($counter, $insert)) {
        echo $counter;
        return;
    }

    echo "<script>window.__prometeyYmQueue=[];window.prometeyYmPush=function(s,p){window.__prometeyYmQueue.push([s,p]);};</script>\n";
    echo str_replace($insert, 'window.prometeyYmPush(k, a)', $counter), "\n";
    echo <<<'HTML'
<script>
(function () {
  var done = false;
  var events = ['mousemove', 'mousedown', 'click', 'touchstart', 'scroll', 'keydown', 'wheel'];
  function boot() {
    if (done || !window.__prometeyYmQueue) return;
    done = true;
    events.forEach(function (name) { window.removeEventListener(name, boot, { passive: true }); });
    window.__prometeyYmQueue.forEach(function (item) { item[1].parentNode.insertBefore(item[0], item[1]); });
    window.__prometeyYmQueue.length = 0;
  }
  events.forEach(function (name) { window.addEventListener(name, boot, { passive: true, once: true }); });
})();
</script>
HTML;
    echo "\n";
}, 14);

/**
 * Прогреваем только DNS до домена счётчика — он отложен, preconnect не нужен.
 */
add_action('wp_head', function () {
    echo '<link rel="dns-prefetch" href="//mc.yandex.ru">' . "\n";
    echo '<link rel="dns-prefetch" href="//mc.yandex.com">' . "\n";
}, 1);

/**
 * Скрипты плагина Метрики тянут jQuery ради ecommerce-слоя — на сайте его нет.
 */
add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }

    foreach (['wp-yandex-metrika_frontend', 'wp-yandex-metrika_YmEc'] as $handle) {
        wp_dequeue_script($handle);
    }
}, 100);

Leads::register();

add_action('init', [Doctors::class, 'register'], 5);
add_action('init', [Doctors::class, 'flushOnce'], 20);
add_action('acf/init', [Doctors::class, 'registerAcf']);

add_action('init', [Shortcodes::class, 'register']);
