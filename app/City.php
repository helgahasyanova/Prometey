<?php

namespace App;

use WP_Post;

/**
 * Города и подстановка города в тексты.
 *
 * Каждый город — запись типа `city` (см. app/setup.php). Слаг записи — это
 * и поддомен (`ufa` → https://ufa.prometey.clinic), и ключ, по которому город
 * определяется из текущего хоста. Текст сайта пишется с токенами `[city_im]`
 * (именительный падеж) и `[city_pred]` (предложный падеж), а подстановка
 * происходит на фронтенде — в контенте, заголовках, отрывках и ACF-полях.
 *
 * Если город не определён (нет поддомена и не выбрана опция `prometey_default_city`)
 * или у города пуст падеж, подставляются прежние формы Казани — сайт и до
 * мультигорода был казанским, поэтому копирайт не должен потерять название
 * города или показать сырой токен.
 *
 * Здесь намеренно нет ACF-хелперов: падежи читаются из post meta напрямую
 * (`city_im`/`city_pred`), чтобы `acf/format_value` не зацикливался сам на
 * себя при подстановке.
 */
class City
{
    /**
     * Запасные формы названия города.
     *
     * Подставляются, когда город не определён или падеж не заполнен: до
     * мультигорода весь сайт был про Казань, и тексты не должны ни потерять
     * название города, ни показать сырой токен.
     */
    protected const FALLBACK_IM = 'Казань';

    protected const FALLBACK_PRED = 'в Казани';

    /**
     * Ключ транзиента со списком городов и время его жизни.
     *
     * Кэшируется только часть из базы (записи и мета); `default`/`url`
     * считаются поверх кэша на каждом запросе (см. cities()).
     */
    protected const CACHE_KEY = 'prometey_cities';

    protected const CACHE_TTL = HOUR_IN_SECONDS;

    /**
     * Список городов, собранный один раз за запрос.
     *
     * @var array<int, array<string, mixed>>|null
     */
    protected static ?array $cities = null;

    /**
     * Сырой список городов из транзиента (без `default`/`url`).
     *
     * Хранится отдельно от `$cities`, потому что базовый домен определяется по
     * списку слагов (см. baseHost()/idBySlug()), то есть список нужен РАНЬШЕ
     * сборки ссылок — иначе вышла бы рекурсия cities() → baseHost() → cities().
     *
     * @var array<int, array<string, mixed>>|null
     */
    protected static ?array $raw = null;

    /**
     * Текущий город. `null` — город не определён (нет дефолта/поддомена).
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $current = null;

    /**
     * Разрешён ли уже текущий город (чтобы не искать его повторно).
     */
    protected static bool $resolved = false;

    /**
     * Базовый домен сайта без порта и ведущего `www.`.
     *
     * Считается от хоста ЗАПРОСА, а не от `home_url()`: на проде `WP_HOME`
     * динамический (равен текущему поддомену, см. wp-config), и `home_url()`
     * вернул бы город вместе с его поддоменом — город перестал бы резолвиться,
     * а ссылки переключателя стали бы вложенными (`kazan.ufa.…`). Поэтому первый
     * лейбл хоста отрезаем только когда это известный слаг города.
     *
     * Фильтр `prometey_city_base_host` оставлен для нестандартных окружений
     * (например, локальный сайт на отдельном домене).
     */
    public static function baseHost(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = (string) preg_replace('/:\d+$/', '', $host);
        $host = (string) preg_replace('/^www\./i', '', $host);

        $label = self::hostLabel($host);

        if ($label !== '' && self::idBySlug($label) > 0) {
            $trimmed = (string) substr($host, strlen($label) + 1);
            $host = $trimmed !== '' ? $trimmed : $host;
        }

        return (string) apply_filters('prometey_city_base_host', $host);
    }

    /**
     * Первый лейбл хоста-поддомена ('' для апекса, `www.` и хостов без
     * поддомена): `ufa.prometey.clinic` → `ufa`, `prometey.clinic` → ''.
     */
    protected static function hostLabel(string $host): string
    {
        $parts = array_values(array_filter(explode('.', $host), static fn (string $part): bool => $part !== ''));

        if (count($parts) < 3) {
            return '';
        }

        return $parts[0] === 'www' ? '' : $parts[0];
    }

    /**
     * ID города по слагу (0 — такого города нет).
     */
    protected static function idBySlug(string $slug): int
    {
        if ($slug === '') {
            return 0;
        }

        foreach (self::rawCities() as $city) {
            if (($city['slug'] ?? '') === $slug) {
                return (int) ($city['id'] ?? 0);
            }
        }

        return 0;
    }

    /**
     * Слаг города из хоста запроса.
     *
     * Чистая функция без вызовов WordPress — так её можно проверить отдельно
     * (см. отчёт к задаче). Возвращает только один уровень поддомена:
     * `ufa.prometey.clinic` → `ufa`, всё остальное (`prometey.clinic`,
     * `www.prometey.clinic`, `a.b.prometey.clinic`, чужой домен) → `null`.
     */
    public static function slugFromHost(string $host, string $baseHost): ?string
    {
        $host = strtolower(trim($host));
        $baseHost = strtolower(trim($baseHost));

        // Хост запроса может прийти с портом (локальная разработка).
        $host = (string) preg_replace('/:\d+$/', '', $host);

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        if ($host === '' || $baseHost === '' || $host === $baseHost) {
            return null;
        }

        if (! str_ends_with($host, '.'.$baseHost)) {
            return null;
        }

        $sub = substr($host, 0, strlen($host) - strlen($baseHost) - 1);

        // `www` отброшен выше; пустой и многоуровневый поддомен — не город.
        if ($sub === '' || str_contains($sub, '.')) {
            return null;
        }

        if (! preg_match('/^[a-z0-9-]+$/', $sub)) {
            return null;
        }

        return $sub;
    }

    /**
     * Текущий город: сначала поддомен, потом город по умолчанию.
     *
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        if (self::$resolved) {
            return self::$current;
        }

        self::$resolved = true;

        $slug = self::slugFromHost((string) ($_SERVER['HTTP_HOST'] ?? ''), self::baseHost());

        if ($slug !== null) {
            foreach (self::cities() as $city) {
                if ($city['slug'] === $slug) {
                    return self::$current = $city;
                }
            }
        }

        foreach (self::cities() as $city) {
            if ($city['default']) {
                return self::$current = $city;
            }
        }

        return self::$current = null;
    }

    /**
     * Все опубликованные города с данными для шапки и переключателя.
     *
     * `link` добавляется на уровне представления (см. citySwitcher() в
     * композере), `url` здесь — канонический адрес города.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $currentId = self::current()['id'] ?? 0;

        return array_map(static function (array $city) use ($currentId): array {
            $city['current'] = $city['id'] === $currentId;

            return $city;
        }, self::cities());
    }

    /**
     * Путь текущего запроса (для ссылок переключателя и активного пункта меню).
     *
     * Живёт здесь, а не в композере: список городов отдаёт REST-роут, и путь ему
     * нужен тот же самый — иначе ссылки в модалке и в меню разъехались бы.
     */
    public static function currentPath(): string
    {
        $request = isset($GLOBALS['wp']) ? trim((string) $GLOBALS['wp']->request, '/') : '';

        if ($request !== '') {
            return '/'.$request.'/';
        }

        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

        return $path !== '' ? $path : '/';
    }

    /**
     * Ссылка города с сохранением текущего пути: поддомен для обычного города,
     * главная (с тем же путём) для города по умолчанию.
     */
    /**
     * Адрес на основном домене (город по умолчанию живёт на апексе).
     *
     * Нужен там, где контент общий для всех городов (блог): canonical и ссылки
     * должны вести на апекс, а не на текущий поддомен. Через home_url() вести
     * нельзя — при динамическом WP_HOME он равен текущему поддомену.
     */
    public static function apexUrl(string $path = '/'): string
    {
        $path = $path === '' || $path[0] !== '/' ? '/'.ltrim($path, '/') : $path;
        $baseHost = self::baseHost();

        if ($baseHost === '') {
            return home_url($path);
        }

        $port = wp_parse_url(home_url('/'), PHP_URL_PORT);

        return self::scheme().'://'.$baseHost.($port ? ':'.$port : '').$path;
    }

    public static function link(array $city, string $path): string
    {
        $path = $path === '' || $path[0] !== '/' ? '/'.ltrim($path, '/') : $path;

        // Город по умолчанию живёт на апексе: его поддомен дублировал бы корень.
        if (! empty($city['default']) || ($city['slug'] ?? '') === '') {
            return self::apexUrl($path);
        }

        $baseHost = self::baseHost();

        if ($baseHost === '') {
            return home_url($path);
        }

        $slug = (string) $city['slug'];
        $port = wp_parse_url(home_url('/'), PHP_URL_PORT);

        return self::scheme().'://'.$slug.'.'.$baseHost.($port ? ':'.$port : '').$path;
    }

    /**
     * Список городов для переключателя: текущий слаг + города с названием и
     * ссылкой на тот же путь.
     *
     * Единственный источник для REST-роута и шаблонов — модалка больше не
     * печатает список в HTML.
     *
     * @return array{current: string, items: array<int, array{slug: string, name: string, url: string}>}
     */
    public static function switcher(string $path = '/'): array
    {
        $current = self::current();
        $items = [];

        foreach (self::all() as $city) {
            $name = trim((string) ($city['im'] ?? '')) !== '' ? (string) $city['im'] : (string) ($city['title'] ?? '');

            $items[] = [
                'slug' => (string) ($city['slug'] ?? ''),
                'name' => $name,
                'url' => self::link($city, $path),
            ];
        }

        return [
            'current' => (string) ($current['slug'] ?? ''),
            'items' => $items,
        ];
    }

    /**
     * REST-роут со списком городов (`prometey/v1/cities`).
     *
     * Модалка выбора города печатает только оболочку, а список тянет по клику:
     * при сотне городов он иначе попадал бы в HTML каждой страницы.
     */
    public static function registerRestRoute(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('prometey/v1', '/cities', [
                'methods' => 'GET',
                'permission_callback' => '__return_true',
                'args' => [
                    'path' => ['type' => 'string', 'default' => '/'],
                ],
                'callback' => static function ($request) {
                    // От параметра нужен только путь: он уходит в home_url() и в
                    // адрес поддомена, поэтому хост и схему отбрасываем — иначе
                    // через `//чужой.хост` получился бы открытый редирект.
                    $path = (string) (wp_parse_url((string) $request->get_param('path'), PHP_URL_PATH) ?: '/');
                    $path = '/'.ltrim($path, '/');

                    $response = rest_ensure_response(self::switcher($path));
                    $response->header('Cache-Control', 'public, max-age=3600');

                    return $response;
                },
            ]);
        });
    }

    /**
     * Именительный падеж текущего города.
     */
    public static function im(): string
    {
        return self::form('im', self::FALLBACK_IM);
    }

    /**
     * Предложный падеж текущего города.
     */
    public static function pred(): string
    {
        return self::form('pred', self::FALLBACK_PRED);
    }

    /**
     * Падеж текущего города с откатом на запасную форму.
     */
    protected static function form(string $key, string $fallback): string
    {
        $value = trim((string) (self::current()[$key] ?? ''));

        return $value !== '' ? $value : $fallback;
    }

    /**
     * Подстановка `[city_im]` / `[city_pred]`.
     *
     * Ничего не делает, если токенов в строке нет. Если город не определён или
     * падеж пуст, подставляются казанские формы (см. `FALLBACK_*`) — так
     * основной домен и незаполненные города выглядят как раньше.
     */
    public static function replace(?string $text): ?string
    {
        if ($text === null || $text === '' || ! str_contains($text, '[city_')) {
            return $text;
        }

        return str_replace(
            ['[city_im]', '[city_pred]'],
            [self::im(), self::pred()],
            $text
        );
    }

    /**
     * Подстановка в ACF-значения (скаляры и строки повторителя).
     */
    public static function replaceAcfValue($value, $postId = 0, $field = [])
    {
        if (is_array($value)) {
            array_walk_recursive($value, static function (&$item): void {
                if (is_string($item)) {
                    $item = self::replace($item);
                }
            });

            return $value;
        }

        $type = is_array($field) ? ($field['type'] ?? '') : '';

        return is_string($value) && in_array($type, ['text', 'textarea', 'wysiwyg'], true)
            ? self::replace($value)
            : $value;
    }

    /**
     * Навешивает подстановку на фронтенд.
     *
     * В админке и REST токены остаются как есть: иначе редактор увидел бы уже
     * подставленный город и сохранил его вместо токена, а выгрузка услуг
     * через API получила бы подменённый текст.
     */
    public static function registerFilters(): void
    {
        if (is_admin() || (function_exists('wp_is_json_request') && wp_is_json_request())) {
            return;
        }

        add_filter('the_content', [self::class, 'replace'], 20);
        add_filter('the_title', [self::class, 'replace'], 20);
        add_filter('the_excerpt', [self::class, 'replace'], 20);
        add_filter('acf/format_value', [self::class, 'replaceAcfValue'], 20, 3);
    }

    /**
     * Сырой список городов: транзиент + мемо на время запроса.
     *
     * Из базы читается и кэшируется только «медленная» часть — записи города и
     * их мета. Отметка `default` и ссылка `url` зависят от опции
     * `prometey_default_city` и текущего хоста, поэтому считаются поверх кэша
     * на каждом запросе (см. cities()): смена города по умолчанию (или домена)
     * не требует сброса кэша.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function rawCities(): array
    {
        if (self::$raw !== null) {
            return self::$raw;
        }

        $cached = get_transient(self::CACHE_KEY);

        if (! is_array($cached)) {
            $cached = self::queryCities();
            set_transient(self::CACHE_KEY, $cached, self::CACHE_TTL);
        }

        return self::$raw = $cached;
    }

    /**
     * Города для шапки и переключателя: сырой список + `default`/`url`.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function cities(): array
    {
        if (self::$cities !== null) {
            return self::$cities;
        }

        $cached = self::rawCities();

        $baseHost = self::baseHost();
        $defaultId = (int) get_option('prometey_default_city');

        return self::$cities = array_map(static function (array $city) use ($baseHost, $defaultId): array {
            $isDefault = (int) $city['id'] === $defaultId;
            $city['default'] = $isDefault;
            $city['url'] = self::cityUrl((string) $city['slug'], $baseHost, $isDefault);

            return $city;
        }, $cached);
    }

    /**
     * Читает из базы то, что кладётся в транзиент.
     *
     * Отдельный метод, чтобы в кэш попадало только содержимое записей: `default`
     * и `url` добавляются позже (см. cities()), иначе правка опции или смена
     * домена ждали бы истечения транзиента.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function queryCities(): array
    {
        $posts = get_posts([
            'post_type' => 'city',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        $cities = [];

        foreach ($posts as $post) {
            /** @var WP_Post $post */
            $id = (int) $post->ID;

            $cities[] = [
                'id' => $id,
                // Название берём из post_title напрямую: `the_title` здесь
                // вызвал бы replace() → current() → cities() и зациклился.
                'title' => (string) $post->post_title,
                'im' => (string) get_post_meta($id, 'city_im', true),
                'pred' => (string) get_post_meta($id, 'city_pred', true),
                'slug' => (string) $post->post_name,
                // Контактные данные: композер предпочитает их и откатывается на
                // прежние значения Казани, когда поле пустое (см. App.php).
                'address' => (string) get_post_meta($id, 'city_address', true),
                'lat' => (string) get_post_meta($id, 'city_lat', true),
                'lng' => (string) get_post_meta($id, 'city_lng', true),
                'email' => (string) get_post_meta($id, 'city_email', true),
                'hours' => (string) get_post_meta($id, 'city_hours', true),
                'phone' => (string) get_post_meta($id, 'city_phone', true),
            ];
        }

        return $cities;
    }

    /**
     * Сбрасывает кэш списка городов.
     *
     * Вызывается на сохранении/удалении/переносе города в корзину, чтобы новый
     * город появился в переключателе сразу, а не через час. Заодно обнуляет
     * статический мемо: в админке после сохранения список должен перечитаться,
     * а не отдаться из памяти.
     */
    public static function flushCache(): void
    {
        delete_transient(self::CACHE_KEY);
        self::$cities = null;
        self::$raw = null;
    }

    /**
     * Сброс кэша при любом изменении записи города.
     *
     * Общий обработчик для `deleted_post` / `trashed_post` / `untrashed_post`:
     * эти хуки разделены всеми типами записей, поэтому тип проверяется вручную.
     *
     * @param  int  $postId
     */
    public static function flushCacheOnPostChange($postId): void
    {
        if (get_post_type($postId) === 'city') {
            self::flushCache();
        }
    }

    /**
     * Навешивает сброс кэша на хуки изменения городов.
     *
     * Регистрируется отдельно от registerFilters(): те фильтры не работают в
     * админке, а кэш сбрасывается как раз там, где правят города.
     */
    public static function registerCacheInvalidation(): void
    {
        add_action('save_post_city', [self::class, 'flushCache']);
        add_action('deleted_post', [self::class, 'flushCacheOnPostChange']);
        add_action('trashed_post', [self::class, 'flushCacheOnPostChange']);
        add_action('untrashed_post', [self::class, 'flushCacheOnPostChange']);
    }

    /**
     * Канонический адрес города: поддомен или апекс для дефолтного города.
     *
     * Через home_url() вести нельзя: при динамическом WP_HOME он равен текущему
     * поддомену, и апекс-адрес получился бы неверным.
     */
    protected static function cityUrl(string $slug, string $baseHost, bool $isDefault): string
    {
        if ($baseHost === '') {
            return home_url('/');
        }

        $host = ($isDefault || $slug === '') ? $baseHost : $slug.'.'.$baseHost;
        $port = wp_parse_url(home_url('/'), PHP_URL_PORT);

        return self::scheme().'://'.$host.($port ? ':'.$port : '').'/';
    }

    /**
     * Схема текущего запроса.
     *
     * Для ссылок на поддомены home_url() не подходит (см. link()), поэтому
     * схему берём из запроса: HTTPS, прокси-заголовок или `is_ssl()`.
     */
    protected static function scheme(): string
    {
        if (function_exists('is_ssl') && is_ssl()) {
            return 'https';
        }

        if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
            return 'https';
        }

        if (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return 'https';
        }

        // CLI/тесты: запроса нет — берём схему home_url().
        $scheme = (string) wp_parse_url(home_url('/'), PHP_URL_SCHEME);

        return $scheme !== '' ? $scheme : 'https';
    }
}
