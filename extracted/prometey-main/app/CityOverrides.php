<?php

namespace App;

/**
 * Городские переопределения для контента, привязанного к конкретной странице.
 *
 * Сквозные блоки и секции главной переопределяются полями на записи города
 * (см. app/Fields/global-block-fields.php): у них один набор значений на весь
 * город. Но у страниц услуг и «О центре» контент свой на каждой странице, и
 * оверрайд обязан быть парой (страница × город): цена одной и той же услуги в
 * Казани и Уфе разная, полем на городе это не выразить.
 *
 * Поэтому здесь — механизм из проекта narcology: редактор выбирает город
 * переключателем в админке (`?prometey_city=ID`, запоминается в мете
 * пользователя, чтобы пережить сохранение), и пока контекст активен, ACF
 * загружает/сохраняет поля под именами с суффиксом `__city_ID`. Значения
 * ложатся в мета САМОЙ страницы, базовый контент не затрагивается, а на
 * фронтенде значение текущего города выигрывает у базового.
 *
 * Пустой оверрайд = наследование базового значения (намеренно пустой оверрайд
 * не поддерживается). Дубли, равные базе, при сохранении удаляются.
 *
 * Переопределяемые префиксы имен полей — `service_` и `about_`; остальные
 * блоки сюда не входят, у них своя цепочка (App\Blocks).
 */
class CityOverrides
{
    /**
     * Разделитель суффикса в имени поля: `service_price__city_5`.
     */
    public const SEP = '__city_';

    /**
     * Мета пользователя: город, выбранный в переключателе админки.
     */
    protected const EDIT_META = 'prometey_edit_city';

    /**
     * Префиксы имен полей, которые умеют переопределяться по городам.
     *
     * @var array<int, string>
     */
    protected const PREFIXES = ['service_', 'about_'];

    /**
     * Группы полей, чьи дубли-оверрайды вычищаются при сохранении.
     *
     * @var array<int, string>
     */
    protected const GROUP_KEYS = ['group_service_page', 'group_about_page'];

    /**
     * Навешивает фильтры ACF и элементы админки.
     */
    public static function register(): void
    {
        add_filter('acf/load_field', [self::class, 'filterLoadField'], 20);
        add_filter('acf/load_value', [self::class, 'filterLoadValue'], 15, 3);
        add_action('acf/save_post', [self::class, 'filterSavePost'], 99);
        add_action('admin_notices', [self::class, 'renderEditCityNotice']);
        add_action('admin_bar_menu', [self::class, 'registerAdminBar'], 100);
        add_action('admin_print_styles', [self::class, 'enqueueAdminStyles'], 5);
    }

    /**
     * Прокрутка длинного списка городов в переключателе админ-бара.
     *
     * У подменю ядра WP (`ab-sub-wrapper`) нет ни `max-height`, ни `overflow`,
     * поэтому при сотне городов нижняя часть списка физически недостижима —
     * подменю абсолютно позиционировано и обрезается краем экрана. Ограничиваем
     * высоту и включаем скролл только для нашего узла.
     */
    public static function enqueueAdminStyles(): void
    {
        wp_add_inline_style(
            'admin-bar',
            '#wp-admin-bar-prometey-edit-city .ab-sub-wrapper{max-height:70vh;overflow-y:auto;overscroll-behavior:contain;}'
        );
    }

    /**
     * Значение поля для текущего контекста: оверрайд текущего города, иначе
     * базовое значение страницы.
     *
     * Единственная точка входа для чтения — ею пользуются и хелперы композера
     * (страницы услуг), и секции «О центре».
     *
     * @param  int|null  $postId  страница, на которой лежит базовое значение;
     *                            null — текущая страница запроса.
     */
    public static function value(string $name, ?int $postId = null): mixed
    {
        if ($postId === null) {
            $postId = (int) get_queried_object_id();
        }

        $cityId = self::currentCityId();

        if ($cityId > 0 && $postId > 0) {
            $override = self::read(self::key($name, $cityId), $postId);

            if (self::filled($override)) {
                return $override;
            }
        }

        return function_exists('get_field') ? get_field($name, $postId) : null;
    }

    /**
     * Имя города по умолчанию (текущего) — 0, если город не определён.
     */
    public static function currentCityId(): int
    {
        $city = City::current();

        return (int) ($city['id'] ?? 0);
    }

    /**
     * Ключ мета-поля оверрайда для города.
     */
    public static function key(string $name, int $cityId): string
    {
        return $name.self::SEP.$cityId;
    }

    /**
     * Сырое значение оверрайда. Как в narcology: `option`-контекст читается из
     * опций, всё остальное — мета записи.
     */
    public static function read(string $name, int|string $postId): mixed
    {
        if ($postId === 'option' || $postId === 'options') {
            return get_option('options_'.$name);
        }

        return is_numeric($postId) ? get_post_meta((int) $postId, $name, true) : null;
    }

    /**
     * Удаляет значение оверрайда вместе с ACF-ссылкой на ключ поля.
     */
    public static function delete(string $name, int|string $postId): void
    {
        if ($postId === 'option' || $postId === 'options') {
            delete_option('options_'.$name);
            delete_option('_options_'.$name);

            return;
        }

        if (is_numeric($postId)) {
            delete_post_meta((int) $postId, $name);
            delete_post_meta((int) $postId, '_'.$name);
        }
    }

    /**
     * Заполнено ли значение. Пустое (в том числе пустой список) = «наследуй
     * базовое», поэтому наследование работает и для скаляров, и для списков.
     */
    public static function filled(mixed $value): bool
    {
        if (is_array($value)) {
            return $value !== [];
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        return $value !== null && $value !== false;
    }

    /**
     * Город, выбранный в переключателе админки (0 — базовый контент).
     *
     * Читается только в админке: на фронтенде и в REST суффикс не навешивается,
     * иначе выгрузка/подстановки получили бы имена с `__city_ID`.
     */
    public static function editContext(): int
    {
        static $cityId = null;

        if ($cityId !== null) {
            return $cityId;
        }

        $cityId = 0;

        if (! function_exists('is_admin') || ! is_admin() || ! function_exists('get_current_user_id')) {
            return $cityId;
        }

        $userId = (int) get_current_user_id();

        if (isset($_REQUEST['prometey_city'])) {
            $cityId = max(0, (int) $_REQUEST['prometey_city']);

            if ($userId > 0) {
                update_user_meta($userId, self::EDIT_META, $cityId);
            }

            return $cityId;
        }

        if ($userId > 0) {
            $cityId = max(0, (int) get_user_meta($userId, self::EDIT_META, true));
        }

        return $cityId;
    }

    /**
     * URL переключения города в контексте текущего экрана админки.
     *
     * Абсолютным адресом остаётся только путь+query на том же хосте: переезд на
     * поддомен города заставил бы логиниться заново.
     */
    public static function switchUrl(int $cityId): string
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $base = remove_query_arg('prometey_city', $uri);

        return add_query_arg('prometey_city', $cityId, $base !== '' ? $base : '/wp-admin/');
    }

    /**
     * Умеет ли поле переопределяться по городам (по префиксу имени).
     */
    public static function isOverrideField(string $name): bool
    {
        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Навешивает суффикс города на имя поля, пока город выбран в админке.
     *
     * `required => 0`: город может переопределить лишь часть полей, и ACF не
     * должен блокировать сохранение из-за обязательных полей базы.
     */
    public static function filterLoadField($field)
    {
        $cityId = self::editContext();

        if ($cityId < 1 || ! is_array($field)) {
            return $field;
        }

        $name = (string) ($field['name'] ?? '');

        if ($name === '' || ! self::isOverrideField($name)) {
            return $field;
        }

        $suffix = self::SEP.$cityId;

        if (! str_ends_with($name, $suffix)) {
            $field['name'] = $name.$suffix;
        }

        $field['required'] = 0;

        return $field;
    }

    /**
     * Если оверрайда ещё нет — в редакторе показываем унаследованное базовое
     * значение, а не пустое поле. ACF успевает подставить `default_value`, до
     * нашего фильтра произошедшее не различает, поэтому работаем с сырой метой,
     * а `$value` (форм-значение) оставляем последним запасным.
     */
    public static function filterLoadValue($value, $postId, $field)
    {
        $cityId = self::editContext();

        if ($cityId < 1 || ! is_array($field)) {
            return $value;
        }

        $suffix = self::SEP.$cityId;
        $name = (string) ($field['name'] ?? '');

        if ($name === '' || ! str_ends_with($name, $suffix)) {
            return $value;
        }

        $cityValue = self::read($name, $postId);

        if (self::filled($cityValue)) {
            return $cityValue;
        }

        $baseValue = self::read(substr($name, 0, -strlen($suffix)), $postId);

        return self::filled($baseValue) ? $baseValue : $value;
    }

    /**
     * Убирает оверрайды, совпавшие с базовым значением: если редактор не менял
     * поле, в мете не должно оставаться копии базы.
     */
    public static function filterSavePost($postId): void
    {
        $cityId = self::editContext();

        if ($cityId < 1 || ! function_exists('acf_get_fields')) {
            return;
        }

        $suffix = self::SEP.$cityId;

        foreach (self::GROUP_KEYS as $groupKey) {
            foreach (acf_get_fields($groupKey) ?: [] as $field) {
                $base = (string) ($field['name'] ?? '');

                if ($base === '' || ! self::isOverrideField($base)) {
                    continue;
                }

                // На этом шаге имена уже с суффиксом (фильтр load_field выше) —
                // поэтому нормализуем к базовому имени.
                if (str_ends_with($base, $suffix)) {
                    $base = substr($base, 0, -strlen($suffix));
                }

                $cityName = $base.$suffix;

                if (self::read($cityName, $postId) == self::read($base, $postId)) {
                    self::delete($cityName, $postId);
                }
            }
        }
    }

    /**
     * Полоса-переключатель над формой: на экранах услуг и страницы «О центре».
     */
    public static function renderEditCityNotice(): void
    {
        if (! function_exists('get_current_screen') || ! function_exists('current_user_can')) {
            return;
        }

        if (! current_user_can('edit_posts')) {
            return;
        }

        $screen = get_current_screen();

        if (! $screen || ! self::isContentScreen($screen)) {
            return;
        }

        $active = self::editContext();
        $cities = City::all();

        echo '<div class="notice notice-info"><p><strong>'.esc_html__('Город контента', 'sage').':</strong> ';
        printf(
            '<a href="%s"%s>%s</a>',
            esc_url(self::switchUrl(0)),
            $active === 0 ? ' style="font-weight:700;text-decoration:none;color:inherit"' : '',
            esc_html__('Базовый (все города)', 'sage')
        );

        foreach ($cities as $city) {
            $id = (int) ($city['id'] ?? 0);
            $label = (string) ($city['im'] ?? '') !== '' ? (string) $city['im'] : (string) ($city['title'] ?? '');
            $isCurrent = $id === $active;

            echo ' &nbsp;|&nbsp; ';
            printf(
                '<a href="%s"%s>%s</a>',
                esc_url(self::switchUrl($id)),
                $isCurrent ? ' style="font-weight:700;text-decoration:none;color:inherit"' : '',
                esc_html($label)
            );
        }

        echo '</p><p>'.esc_html__('Правки сохраняются для выбранного города; «Базовый» — общий контент.', 'sage').'</p></div>';
    }

    /**
     * Постоянный переключатель города в админ-баре.
     */
    public static function registerAdminBar($bar): void
    {
        if (! function_exists('is_admin') || ! is_admin() || ! function_exists('current_user_can')) {
            return;
        }

        if (function_exists('is_admin_bar_showing') && ! is_admin_bar_showing()) {
            return;
        }

        if (! current_user_can('edit_posts')) {
            return;
        }

        $active = self::editContext();
        $label = __('Город: Базовый', 'sage');
        $cities = City::all();

        foreach ($cities as $city) {
            if ((int) ($city['id'] ?? 0) === $active) {
                $label = sprintf(__('Город: %s', 'sage'), (string) ($city['im'] ?? $city['title'] ?? ''));
                break;
            }
        }

        $bar->add_node([
            'id' => 'prometey-edit-city',
            'title' => $label,
            'href' => false,
        ]);

        $bar->add_node([
            'id' => 'prometey-edit-city-base',
            'parent' => 'prometey-edit-city',
            'title' => ($active === 0 ? '● ' : '').__('Базовый (все города)', 'sage'),
            'href' => esc_url(self::switchUrl(0)),
        ]);

        foreach ($cities as $city) {
            $id = (int) ($city['id'] ?? 0);

            $bar->add_node([
                'id' => 'prometey-edit-city-'.$id,
                'parent' => 'prometey-edit-city',
                'title' => ($id === $active ? '● ' : '').(string) ($city['im'] ?? $city['title'] ?? ''),
                'href' => esc_url(self::switchUrl($id)),
            ]);
        }
    }

    /**
     * Экран редактирования контента, который умеет городской оверрайд: услуга
     * или страница «О центре».
     */
    protected static function isContentScreen($screen): bool
    {
        if ($screen->base !== 'post') {
            return false;
        }

        if ($screen->post_type === 'service') {
            return true;
        }

        if ($screen->post_type !== 'page') {
            return false;
        }

        $postId = isset($_GET['post']) ? (int) $_GET['post'] : 0;

        return $postId > 0 && $postId === prometey_about_page_id();
    }
}
