<?php

namespace App;

/**
 * Создание объектов, которые тема ожидает увидеть при включении.
 *
 * Тема отрисовывает конкретные страницы и архивы по слагам:
 * `page-about.blade.php`,
 * `page-kontakty.blade.php`, `page-galereya.blade.php`,
 * `page-nashi-sotrudniki.blade.php`, а страница записей берёт
 * `home.blade.php`. Кроме того, курированная навигация и подвал
 * (см. App\View\Composers\App) ссылаются на страницы `about`, `kontakty`,
 * `galereya`, `nashi-sotrudniki` и `privacy-policy`, страницу записей `blog`
 * и категорию `akczii`. На страницу `about` ведёт ссылка
 * «Смотреть все документы» со страницы «О центре». На чистом сайте все эти
 * ссылки ведут в 404, поэтому при активации темы недостающие объекты
 * создаются автоматически.
 *
 * ПОЧЕМУ ОТДЕЛЬНЫЙ КЛАСС. Это разовая подготовка сайта, а не города и не
 * ACF-поля; держать её рядом с остальным кодом темы и подключать из setup.php
 * по образцу City::register*() проще, чем разрастаться в setup.php.
 *
 * ИДЕМПОТЕНТНОСТЬ И НЕРАЗРУШИТЕЛЬНОСТЬ. Каждый объект ищется по слагу и,
 * если он уже есть, НЕ трогается: заголовок, содержимое, статус и шаблон
 * существующей страницы остаются прежними. Повторный прогон — no-op.
 *
 * ШАБЛОН СТРАНИЦЫ НЕ ЗАДАЁТСЯ. Тема полагается на имена Blade-файлов
 * `page-<slug>.blade.php` (Sage сам строит иерархию шаблонов), а не на мету
 * `_wp_page_template`: у уже существующих страниц эта мета пустая
 * (проверено на локальном сайте). Поэтому `update_post_meta()` здесь нет —
 * иначе мы бы записали фиктивный шаблон.
 */
class Seed
{
    /**
     * Версия набора объектов.
     *
     * Меняйте её при добавлении новых объектов: self-heal сравнит значение с
     * сохранённым и дозаполнит сайт без ручного вмешательства.
     *
     * Версия 2: в набор добавлена страница `about` («О центре»). На уже живых сайтах активация темы повторно
     * не проходит, поэтому без подъёма версии страницы создал бы только
     * редактор вручную. Подъём безопасен: `run()` идемпотентен и по слагу не
     * перезаписывает ни заголовок, ни содержимое, ни статус существующих
     * объектов, — на сайте, где всё уже есть, повторный прогон вернёт пустой
     * список и ничего не изменит.
     */
    public const VERSION = '3';

    /**
     * Опция, в которой хранится уже применённая версия набора.
     */
    protected const OPTION = 'prometey_seed_version';

    /**
     * Страницы, которые тема ждёт по слагу: slug => заголовок.
     *
     * `privacy-policy` — не файл-шаблон, а жёсткая ссылка подвала:
     * footerData() отдаёт `home_url('/privacy-policy/')`, и без страницы
     * «Политика конфиденциальности» эта ссылка ведёт в 404. Статус publish,
     * потому что черновик по ссылке из подвала всё равно не откроется;
     * содержимое нужно заполнить вручную.
     *
     * @var array<string, string>
     */
    protected const PAGES = [
        'about' => 'О центре',
        'kontakty' => 'Контакты',
        'galereya' => 'Фотогалерея',
        'privacy-policy' => 'Политика конфиденциальности',
    ];

    /**
     * Страница списка специалистов.
     *
     * Пермалинк CPT `doctor` и адрес этой страницы делят префикс
     * `/nashi-sotrudniki/`, поэтому рендерит её шаблон
     * `page-nashi-sotrudniki.blade.php`, а не архив.
     *
     * @var array<string, string>
     */
    protected const STAFF_PAGE = ['slug' => 'nashi-sotrudniki', 'title' => 'Наши специалисты'];

    /**
     * Служебная страница-главная. Создаётся только когда статическая главная
     * в WordPress ещё не выбрана, чтобы не переопределить выбор редактора.
     *
     * @var array<string, string>
     */
    protected const FRONT_PAGE = ['slug' => 'glavnaya', 'title' => 'Главная'];

    /**
     * Служебная страница записей. Создаётся только когда «Страница записей»
     * ещё не выбрана: у темы есть шаблон home.blade.php именно для неё.
     *
     * @var array<string, string>
     */
    protected const POSTS_PAGE = ['slug' => 'blog', 'title' => 'Блог'];

    /**
     * Категории, на которые ссылается навигация: slug => название.
     *
     * Название попадает в term только при СОЗДАНИИ: у уже существующей
     * категории имя не перезаписывается (локально `akczii` называется
     * «Выгодные предложения» — так и должно остаться).
     *
     * @var array<string, string>
     */
    protected const CATEGORIES = [
        'akczii' => 'Акции',
    ];

    /**
     * Навешивает создание объектов на активацию темы и на self-heal.
     */
    public static function register(): void
    {
        // Штатный путь: тема включена — недостающее создаётся один раз.
        add_action('after_switch_theme', [self::class, 'activate']);

        // Страховка: если after_switch_theme не отработал (например, тему
        // включили до выкладки этого файла или объекты удалили позже),
        // дозаполняем при первом заходе администратора. Гейт по версии
        // гарантирует, что на каждом запросе это НЕ выполняется.
        add_action('admin_init', [self::class, 'maybeSelfHeal']);
    }

    /**
     * Активация темы: создать недостающее и запомнить версию набора.
     */
    public static function activate(): void
    {
        self::run();
        update_option(self::OPTION, self::VERSION);

        // Архив услуг `/uslugi/` регистрируется на init, а after_switch_theme
        // срабатывает уже после него (init, приоритет 99), поэтому правила
        // перезаписи ещё не знают о новом типе записей — сбрасываем их здесь.
        flush_rewrite_rules();
    }

    /**
     * Self-heal: один раз на версию набора и только для администратора.
     *
     * Без гейта по опции проверка выполнялась бы на каждом заходе в админку;
     * без проверки прав запись мог бы инициировать любой пользователь,
     * дотянувшийся до admin_init.
     */
    public static function maybeSelfHeal(): void
    {
        if (get_option(self::OPTION) === self::VERSION) {
            return;
        }

        if (! current_user_can('manage_options')) {
            return;
        }

        self::run();
        update_option(self::OPTION, self::VERSION);
        flush_rewrite_rules();
    }

    /**
     * Создаёт недостающие объекты.
     *
     * Возвращает список реально созданного — для отчёта и тестов; на сайте,
     * где всё уже есть, возвращает пустой массив и ничего не меняет.
     *
     * @return array<int, string>
     */
    public static function run(): array
    {
        $created = [];

        foreach (self::PAGES as $slug => $title) {
            if (self::createPageIfMissing($slug, $title)) {
                $created[] = 'page:'.$slug;
            }
        }

        // Страницу записей создаём и назначаем ТОЛЬКО если она ещё не выбрана.
        if (! (int) get_option('page_for_posts')) {
            if (self::createPageIfMissing(self::POSTS_PAGE['slug'], self::POSTS_PAGE['title'])) {
                $created[] = 'page:'.self::POSTS_PAGE['slug'];
            }

            if ($page = get_page_by_path(self::POSTS_PAGE['slug'], OBJECT, 'page')) {
                update_option('page_for_posts', (int) $page->ID);
            }
        }

        // Главную НЕ навязываем: если редактор уже выбрал статическую главную
        // (page_on_front != 0), не создаём вторую и не переопределяем выбор.
        if (! (int) get_option('page_on_front')) {
            if (self::createPageIfMissing(self::FRONT_PAGE['slug'], self::FRONT_PAGE['title'])) {
                $created[] = 'page:'.self::FRONT_PAGE['slug'];
            }

            if ($page = get_page_by_path(self::FRONT_PAGE['slug'], OBJECT, 'page')) {
                update_option('page_on_front', (int) $page->ID);
                update_option('show_on_front', 'page');
            }
        }

        if (self::createPageIfMissing(self::STAFF_PAGE['slug'], self::STAFF_PAGE['title'])) {
            $created[] = 'page:'.self::STAFF_PAGE['slug'];
        }

        foreach (self::CATEGORIES as $slug => $name) {
            if (term_exists($slug, 'category')) {
                continue;
            }

            $term = wp_insert_term($name, 'category', ['slug' => $slug]);

            if (! is_wp_error($term)) {
                $created[] = 'category:'.$slug;
            }
        }

        return $created;
    }

    /**
     * Создаёт страницу, если по этому слагу её ещё нет.
     *
     * Существующая страница любого статуса считается найденной и не
     * перезаписывается: черновик редактора важнее нашего заголовка.
     *
     * @return bool true, если страница была создана.
     */
    protected static function createPageIfMissing(string $slug, string $title): bool
    {
        if (get_page_by_path($slug, OBJECT, 'page')) {
            return false;
        }

        $id = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_name' => $slug,
            // Осознанно пусто: тема рисует разметку из шаблонов и ACF-полей,
            // а выдумывать маркетинговый текст на активации не нужно.
            'post_content' => '',
            'comment_status' => 'closed',
            'ping_status' => 'closed',
        ], true);

        return ! is_wp_error($id) && $id > 0;
    }
}
