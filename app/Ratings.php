<?php

namespace App;

/**
 * Виджеты рейтингов организации: Яндекс, 2ГИС и Google.
 *
 * Это сквозной блок: настройки читаются по обычной цепочке App\Blocks
 * (страница → город → глобально), поэтому поля живут в группе глобальных
 * блоков (app/Fields/global-block-fields.php, вкладка «Виджеты рейтингов»), а
 * город при необходимости переопределяет ID своей организации.
 *
 * Яндекс и 2ГИС — официальные <iframe>-виджеты, которые собираются из ID:
 * своих картинок и стилей они не требуют. У Google официального встраиваемого
 * рейтинга нет, поэтому бейдж рисуется темой (по образцу Elfsight Badge):
 * балл и число отзывов берутся из полей вручную либо подтягиваются из Places
 * API, когда задан ключ. У 2ГИС и Google сырой embed-код из поля перекрывает
 * ID-шные поля — так можно поставить виджет из конструктора как есть.
 *
 * Список виджетов собирается здесь, а не в шаблонах: hero главной и футер
 * показывают один и тот же набор (resources/views/sections/hero.blade.php и
 * sections/footer.blade.php), и он не должен разъезжаться между ними.
 */
class Ratings
{
    /**
     * Собранные HTML-строки виджетов: мемо на время запроса.
     *
     * Один запрос может читать список дважды (hero и футер); собирать заново
     * незачем, тем более что Google-часть при пустом ручном балле ходит в
     * Places API.
     *
     * @var array<int, string>|null
     */
    protected static ?array $widgets = null;

    /**
     * Настроенные виджеты в порядке вывода; пустой список — ничего не включено.
     *
     * @return array<int, string> готовый HTML (iframe / бейдж / admin-код)
     */
    public static function widgets(): array
    {
        if (static::$widgets === null) {
            static::$widgets = array_values(array_filter([
                self::yandex(),
                self::twoGis(),
                self::google(),
            ]));
        }

        return static::$widgets;
    }

    /**
     * Официальный iframe рейтинга Яндекс Бизнеса, собирается из числового ID.
     */
    protected static function yandex(): string
    {
        if (! self::enabled('block_ratings_yandex_enabled')) {
            return '';
        }

        $id = trim((string) Blocks::text('block_ratings_yandex_id'));

        if ($id === '') {
            return '';
        }

        return '<iframe src="https://yandex.ru/sprav/widget/rating-badge/'.rawurlencode($id).'?type=rating" width="150" height="50" frameborder="0" loading="lazy" title="Рейтинг организации в Яндексе"></iframe>';
    }

    /**
     * Официальный iframe 2ГИС: org_id + branch_id (или готовый код из поля).
     */
    protected static function twoGis(): string
    {
        if (! self::enabled('block_ratings_2gis_enabled')) {
            return '';
        }

        $code = trim((string) Blocks::text('block_ratings_2gis_code'));

        if ($code !== '') {
            return $code;
        }

        $orgId = trim((string) Blocks::text('block_ratings_2gis_org_id'));
        $branchId = trim((string) Blocks::text('block_ratings_2gis_branch_id'));

        if ($orgId === '' || $branchId === '') {
            return '';
        }

        // Значения вне списка (в том числе пустое из цепочки) приводим к
        // дефолту сервиса: в query уходят только допустимые варианты.
        $size = (string) Blocks::text('block_ratings_2gis_size', 'medium');
        $size = in_array($size, ['mini', 'medium', 'large'], true) ? $size : 'medium';

        $theme = (string) Blocks::text('block_ratings_2gis_theme', 'light');
        $theme = in_array($theme, ['light', 'dark'], true) ? $theme : 'light';

        $src = add_query_arg([
            'org_id' => $orgId,
            'branch_id' => $branchId,
            'size' => $size,
            'theme' => $theme,
        ], 'https://widget.2gis.ru/api/widget');

        return '<iframe frameborder="0" width="150" height="50" src="'.esc_url($src).'" loading="lazy" title="Рейтинг организации в 2ГИС"></iframe>';
    }

    /**
     * Бейдж Google: сырой код, иначе ручные цифры, иначе Places API.
     */
    protected static function google(): string
    {
        if (! self::enabled('block_ratings_google_enabled')) {
            return '';
        }

        $code = trim((string) Blocks::text('block_ratings_google_code'));

        if ($code !== '') {
            return $code;
        }

        $placeId = trim((string) Blocks::text('block_ratings_google_place_id'));
        $rating = (float) str_replace(',', '.', trim((string) Blocks::text('block_ratings_google_rating')));
        $count = (int) preg_replace('/\D/', '', (string) Blocks::text('block_ratings_google_count'));

        if ($rating <= 0) {
            $data = self::placeRating($placeId, trim((string) Blocks::text('block_ratings_google_api_key')));
            $rating = (float) ($data['rating'] ?? 0);
            $count = (int) ($data['count'] ?? 0);
        }

        // Ни ручных цифр, ни живых — рисовать нечего: пустой бейдж хуже, чем
        // его отсутствие.
        if ($rating <= 0) {
            return '';
        }

        $href = $placeId !== ''
            ? 'https://search.google.com/local/reviews?placeid='.rawurlencode($placeId)
            : 'https://www.google.com/maps';
        $countLabel = $count > 0
            ? $count.' отзывов в Google'
            : 'Отзывы в Google';

        // Официальный логотип «G» (четыре цветных сектора).
        $logo = '<svg class="rating-badge__logo" viewBox="0 0 48 48" width="22" height="22" aria-hidden="true">'
            .'<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
            .'<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
            .'<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>'
            .'<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>'
            .'</svg>';

        return '<a class="rating-badge" href="'.esc_url($href).'" target="_blank" rel="noopener nofollow">'
            .'<span class="rating-badge__logo-wrap">'.$logo.'</span>'
            .'<span class="rating-badge__body">'
            .'<span class="rating-badge__top"><span class="rating-badge__value">'.esc_html(number_format($rating, 1, '.', '')).'</span><span class="rating-badge__stars">'.self::stars($rating).'</span></span>'
            .'<span class="rating-badge__count">'.esc_html($countLabel).'</span>'
            .'</span></a>';
    }

    /**
     * Пять звёзд бейджа; закрашены те, что «набраны» округлением до четверти.
     */
    protected static function stars(float $rating): string
    {
        $out = '';

        for ($i = 1; $i <= 5; $i++) {
            $out .= '<span class="rating-badge__star'.($rating >= $i - 0.25 ? ' is-on' : '').'" aria-hidden="true">★</span>';
        }

        return $out;
    }

    /**
     * Живые оценка / число отзывов / название места из Google Places API.
     *
     * Ответ кешируется транзиентом: успешный — на 12 часов, пустой — на час,
     * чтобы не долбить API при ошибке ключа или сети. Пустой массив значит
     * «взять не удалось» — вызывающий код останется на ручных цифрах.
     *
     * @return array{rating: float, count: int, name: string}|array{}
     */
    protected static function placeRating(string $placeId, string $apiKey): array
    {
        if ($placeId === '' || $apiKey === '' || ! function_exists('wp_remote_get')) {
            return [];
        }

        $cacheKey = 'prometey_google_rating_'.md5($placeId);
        $cached = get_transient($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $url = add_query_arg([
            'place_id' => $placeId,
            'fields' => 'rating,user_ratings_total,name',
            'language' => 'ru',
            'key' => $apiKey,
        ], 'https://maps.googleapis.com/maps/api/place/details/json');

        $data = [];
        $response = wp_remote_get($url, ['timeout' => 8]);

        if (! is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $json = json_decode((string) wp_remote_retrieve_body($response), true);
            $result = is_array($json) ? ($json['result'] ?? []) : [];

            if (isset($result['rating'])) {
                $data = [
                    'rating' => (float) $result['rating'],
                    'count' => (int) ($result['user_ratings_total'] ?? 0),
                    'name' => (string) ($result['name'] ?? ''),
                ];
            }
        }

        set_transient($cacheKey, $data, $data !== [] ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS);

        return $data;
    }

    /**
     * Чекбокс ACF хранит 1/0; «включено» — ровно '1'.
     *
     * `Blocks::raw()` считает '0' заполненным значением (trim('0') !== ''), и
     * это правильно: выключение на одном уровне не должно проваливаться на
     * уровень ниже, где виджет когда-то включили.
     */
    protected static function enabled(string $key): bool
    {
        return Blocks::text($key) === '1';
    }
}
