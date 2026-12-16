<?php

namespace App;

/**
 * Единственное место, которое знает цепочку переопределений блоков.
 *
 * Фаза 2 сделала сквозные блоки главной (форма записи, галерея, отзывы,
 * CTA-баннер, контакты) настраиваемыми на трёх уровнях. Блок читается по
 * ОДНОМУ ключу поля и разрешается по цепочке:
 *
 *     страница → город → глобально → hardcoded
 *
 * ИСКЛЮЧЕНИЕ — ВИДЖЕТЫ РЕЙТИНГОВ (`block_ratings_*`): между городом и
 * глобальной записью у них стоит ГОРОД ПО УМОЛЧАНИЮ. Рейтинг — свойство
 * организации города, поэтому город, который не заполнил свои виджеты,
 * показывает виджеты главного города, а заполненные поля конкретного города
 * их перекрывают (см. levels()).
 *
 * ПОЧЕМУ ИМЕННО ТАКОЙ ПОРЯДОК. Самый конкретный контекст важнее общего:
 * страница знает про себя больше, чем город, а город — больше, чем общий
 * глобальный блок. Замыкает цепочку значение из PHP-массива композера: пока
 * ничего не заполнено, сайт рендерится ровно как до появления ACF.
 *
 * ПРАВИЛО РАЗРЕШЕНИЯ — ЛЕНИВОЕ: пустое поле значит «наследуй уровень ниже».
 * Отдельного тумблера «переопределить» нет. Следствие: редактор не может
 * принудительно задать ПУСТОЙ список на одной странице — пустой список всегда
 * проваливается на город/глобально. Это осознанный компромисс: тумблер
 * удвоил бы число полей и запутал бы тех, кто просто хочет «как везде».
 *
 * СХЛОПЫВАНИЕ — ПО КАЖДОМУ ПОЛЮ, А НЕ ПО БЛОКУ. Заполненный на странице
 * заголовок формы не отменяет наследование остальных её полей: каждый ключ
 * разрешается отдельно, поэтому «заполнил один заголовок — получил блок из
 * трёх источников» работает как задумано.
 *
 * КОНТАКТЫ И ГОРОД. Для адреса, телефона, почты, режима работы и координат
 * «городской» уровень — это УЖЕ существующие мета-поля города
 * (`city_address`, `city_phone`, …), а не второй набор полей: два источника
 * одного адреса неизбежно разошлись бы. См. CITY_CONTACT_MAP ниже. Новыми на
 * этом уровне являются только страница и глобальный блок.
 *
 * СЕКЦИИ ГЛАВНОЙ. Для `home_*` цепочка короче — город → главная → hardcoded
 * (см. levels()): главная уже общая база, поэтому глобальный уровень для них
 * пуст и замыканием служит hardcoded-массив композера, а не третья копия.
 *
 * Класс сознательно статический и без состояния (кроме мемо ID глобальной
 * записи): фаза 3 переиспользует его для секций главной — и для этого меняется
 * только порядок уровней у ключей `home_*`, всё остальное остаётся прежним.
 */
class Blocks
{
    /**
     * Ключи блока контактов, у которых «городской» уровень — мета города.
     *
     * Значение — ключ в массиве City::current() (см. app/City.php). Так адрес
     * и телефон остаются ровно тем, чем были: цепочка лишь добавляет сверху
     * страницу и глобальный блок, ничего не дублируя.
     *
     * @var array<string, string>
     */
    protected const CITY_CONTACT_MAP = [
        'block_contacts_phone' => 'phone',
        'block_contacts_email' => 'email',
        'block_contacts_address' => 'address',
        'block_contacts_hours' => 'hours',
        'block_contacts_lat' => 'lat',
        'block_contacts_lng' => 'lng',
    ];

    /**
     * ID единственной записи «Глобальные блоки» (мемо на время запроса).
     */
    protected static ?int $globalId = null;

    /**
     * Скалярное значение по цепочке: страница → город → глобально
     * (у виджетов рейтингов `block_ratings_*` — ещё и город по умолчанию).
     *
     * Значение возвращается КАК ЕСТЬ, без trim(): подписи вроде «Телефон: »
     * значимы с хвостовым пробелом. Пустым считается только значение из одних
     * пробелов — оно проваливается на следующий уровень.
     */
    public static function raw(string $key, int $pageId = 0): ?string
    {
        foreach (self::levels($key, $pageId) as $value) {
            if (! is_scalar($value)) {
                continue;
            }

            $value = (string) $value;

            if (trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Скалярное значение или запасной вариант из PHP.
     */
    public static function text(string $key, string $fallback = '', int $pageId = 0): string
    {
        return self::raw($key, $pageId) ?? $fallback;
    }

    /**
     * Строки повторителя по цепочке. Пустой список — сигнал «уровня нет»,
     * поэтому он проваливается ниже, как и пустое скалярное поле.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(string $key, int $pageId = 0): array
    {
        foreach (self::levels($key, $pageId) as $value) {
            if (! is_array($value)) {
                continue;
            }

            $rows = array_values(array_filter($value, 'is_array'));

            if ($rows) {
                return $rows;
            }
        }

        return [];
    }

    /**
     * ID изображения по цепочке (0 — нигде не задано).
     */
    public static function imageId(string $key, int $pageId = 0): int
    {
        foreach (self::levels($key, $pageId) as $value) {
            $id = self::attachmentId($value);

            if ($id) {
                return $id;
            }
        }

        return 0;
    }

    /**
     * URL изображения по цепочке или запасной URL из PHP.
     */
    public static function imageUrl(string $key, string $fallback = '', int $pageId = 0): string
    {
        $id = self::imageId($key, $pageId);

        if (! $id) {
            return $fallback;
        }

        $url = wp_get_attachment_image_url($id, 'large');

        return $url ?: $fallback;
    }

    /**
     * ID единственной записи «Глобальные блоки».
     *
     * Разрешается ДЕТЕРМИНИРОВАННО: самая старая ОПУБЛИКОВАННАЯ запись по ID.
     * Такой выбор не зависит от заголовка (его можно переименовать), не
     * требует опции-указателя и сам «лечится», если запись удалили, — следующая
     * по старшинству становится глобальной. Опция с ID была бы вторым
     * источником правды, который может устареть при переносе между средами.
     */
    public static function globalId(): int
    {
        if (self::$globalId !== null) {
            return self::$globalId;
        }

        if (! function_exists('get_posts')) {
            return self::$globalId = 0;
        }

        $ids = get_posts([
            'post_type' => 'global_block',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ids',
            'no_found_rows' => true,
        ]);

        return self::$globalId = $ids ? (int) $ids[0] : 0;
    }

    /**
     * Три уровня значений в порядке приоритета.
     *
     * СЕКЦИИ ГЛАВНОЙ (`home_*`) — ОСОБЫЙ СЛУЧАЙ. Их «страница» — это сама
     * главная, то есть ОБЩИЙ базовый контент: главная одна на все города.
     * Поэтому для `home_*` город читается РАНЬШЕ главной — город
     * переопределяет общую главную, а главная служит базой, когда город
     * ничего не задал. Глобальный уровень остаётся последним и для `home_*`
     * всегда пуст (эти блоки на глобальной записи не зарегистрированы),
     * поэтому цепочка замыкается на hardcoded-массив композера — это
     * осознанное поведение, а не пробел.
     *
     * Для сквозных `block_*` порядок прежний: страница → город → глобально.
     *
     * @return array<int, mixed>
     */
    protected static function levels(string $key, int $pageId): array
    {
        if (str_starts_with($key, 'home_')) {
            return [
                self::cityValue($key),
                self::pageValue($key, $pageId),
                self::globalValue($key),
            ];
        }

        // Виджеты рейтингов: город без своих значений наследует главный
        // (город по умолчанию) — см. defaultCityValue() и класс-докблок.
        if (str_starts_with($key, 'block_ratings_')) {
            return [
                self::pageValue($key, $pageId),
                self::cityValue($key),
                self::defaultCityValue($key),
                self::globalValue($key),
            ];
        }

        return [
            self::pageValue($key, $pageId),
            self::cityValue($key),
            self::globalValue($key),
        ];
    }

    /**
     * Значение поля на конкретной странице.
     *
     * $pageId = 0 означает «текущая страница», но уровень страницы
     * существует только для типа `page`: именно там зарегистрирована группа
     * переопределений. Для услуг и архивов уровень страницы пуст, и цепочка
     * начинается с города.
     */
    protected static function pageValue(string $key, int $pageId)
    {
        $pageId = self::resolvePageId($pageId);

        if (! $pageId || ! function_exists('get_field')) {
            return null;
        }

        return get_field($key, $pageId);
    }

    /**
     * Значение поля на текущем городе.
     */
    protected static function cityValue(string $key)
    {
        $city = City::current();

        if (! $city) {
            return null;
        }

        if (isset(self::CITY_CONTACT_MAP[$key])) {
            // Существующие мета-поля города. trim() сохранён с прежнего
            // cityContact(), чтобы пробелы в чужой мете не поехали в разметку.
            return trim((string) ($city[self::CITY_CONTACT_MAP[$key]] ?? ''));
        }

        $cityId = (int) ($city['id'] ?? 0);

        if (! $cityId || ! function_exists('get_field')) {
            return null;
        }

        return get_field($key, $cityId);
    }

    /**
     * Значение поля на городе по умолчанию («главном»).
     *
     * Уровень существует только для виджетов рейтингов (`block_ratings_*`):
     * рейтинг принадлежит организации города, поэтому город, пока не заполнит
     * свои виджеты, показывает виджеты главного города. Опция
     * `prometey_default_city` не выбрана — уровень пропускается, и цепочка
     * уходит на глобальную запись, как у остальных блоков.
     */
    protected static function defaultCityValue(string $key)
    {
        $cityId = (int) get_option('prometey_default_city');

        if (! $cityId || ! function_exists('get_field')) {
            return null;
        }

        return get_field($key, $cityId);
    }

    /**
     * Значение поля на глобальной записи.
     */
    protected static function globalValue(string $key)
    {
        $id = self::globalId();

        if (! $id || ! function_exists('get_field')) {
            return null;
        }

        return get_field($key, $id);
    }

    /**
     * Приводит $pageId к ID страницы или 0.
     */
    protected static function resolvePageId(int $pageId): int
    {
        if ($pageId > 0) {
            return $pageId;
        }

        $id = (int) get_queried_object_id();

        return ($id > 0 && get_post_type($id) === 'page') ? $id : 0;
    }

    /**
     * Приводит значение ACF Image (ID, «12», ['ID' => 12]) к int.
     */
    protected static function attachmentId($value): int
    {
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['id'] ?? 0;
        }

        return is_scalar($value) ? (int) $value : 0;
    }
}
