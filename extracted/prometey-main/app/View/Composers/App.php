<?php

namespace App\View\Composers;

use App\Blocks;
use App\City;
use App\CityOverrides;
use App\Ratings;
use App\Schema;
use Illuminate\Support\Facades\Vite;
use Roots\Acorn\View\Composer;

class App extends Composer
{
    /**
     * List of views served by this composer.
     *
     * @var array
     */
    protected static $views = [
        '*',
    ];

    /**
     * Контактные данные Казани — откат, когда у города не заполнено поле.
     *
     * До мультигорода они были единственным источником, поэтому остаются
     * значением по умолчанию: основной домен и незаполненные города выглядят
     * ровно как раньше.
     */
    protected const DEFAULT_PHONE = '+7 (960) 030-38-38';

    protected const DEFAULT_EMAIL = 'kazan@prometey.clinic';

    protected const DEFAULT_ADDRESS = 'г. Казань, ул. Островского, д. 98';

    protected const DEFAULT_LAT = '55.779257';

    protected const DEFAULT_LNG = '49.132224';

    /**
     * Retrieve the site name.
     */
    public function siteName(): string
    {
        return get_bloginfo('name', 'display');
    }

    /**
     * Schema.org (JSON-LD) для `<head>`.
     *
     * Граф собирает App\Schema — и берёт данные из этого же композера (контакты,
     * услуги, врачи, FAQ), чтобы не заводить второй источник правды. Печатается
     * из layouts/app.blade.php сразу после wp_head(); мемо на время запроса.
     */
    public function schemaScript(): string
    {
        static $script = null;

        return $script ??= (new Schema($this))->script();
    }

    /**
     * Resolve asset URL via Vite or theme uri fallback.
     */
    public function themeAsset(string $path): string
    {
        try {
            return Vite::asset($path);
        } catch (\Throwable) {
            return get_theme_file_uri($path);
        }
    }

    /**
     * Retrieve the site logo URL.
     */
    public function siteLogo(): string
    {
        if (has_custom_logo()) {
            $logoId = get_theme_mod('custom_logo');
            $logo = wp_get_attachment_image_src($logoId, 'full');
            if (! empty($logo[0])) {
                return $logo[0];
            }
        }

        return $this->themeAsset('resources/images/logo.svg');
    }

    /**
     * Города для переключателя в шапке.
     *
     * Отдаёт текущий город и флаг `enabled` — сам список городов в шапке не
     * нужен: его тянет модалка по клику с REST-роута (`prometey/v1/cities`,
     * см. App\City::registerRestRoute()), чтобы при сотне городов он не попадал
     * в HTML каждой страницы.
     *
     * `current` равен `null`, если город не определён (нет поддомена и не
     * выбран город по умолчанию), но `enabled` считается только по числу
     * городов: переключатель нужен именно на основном домене, где города ещё
     * не выбраны, поэтому шаблон рисует его при двух и более городах.
     *
     * @return array{current: array<string, mixed>|null, enabled: bool}
     */
    public function citySwitcher(): array
    {
        return [
            'current' => City::current(),
            'enabled' => count(City::all()) >= 2,
        ];
    }

    /**
     * Именительный падеж текущего города.
     */
    public function cityIm(): string
    {
        return City::im();
    }

    /**
     * Предложный падеж текущего города.
     */
    public function cityPred(): string
    {
        return City::pred();
    }

    /**
     * Раскрывает токены `[city_im]` / `[city_pred]`.
     *
     * Копирайт темы — обычные PHP-строки, поэтому фильтры `the_content` и
     * `the_title` на них не срабатывают и токены нужно раскрыть явно.
     */
    protected function cityReplace(string $text): string
    {
        return (string) City::replace($text);
    }

    /**
     * Контактное поле с цепочкой переопределений.
     *
     * Раньше здесь был «город → Казань». Теперь цепочка полная —
     * страница → город → глобально → Казань (см. App\Blocks): адрес и телефон
     * города остаются прежними мета-полями `city_*`, а страница и глобальный
     * блок лишь добавляются сверху. Дублирующих полей у города нет.
     */
    protected function cityContact(string $key, string $fallback): string
    {
        $map = [
            'phone' => 'block_contacts_phone',
            'email' => 'block_contacts_email',
            'address' => 'block_contacts_address',
            'hours' => 'block_contacts_hours',
            'lat' => 'block_contacts_lat',
            'lng' => 'block_contacts_lng',
        ];

        return Blocks::text($map[$key] ?? $key, $fallback);
    }

    /**
     * Телефон текущего города в виде цифр — для `tel:` и `wa.me`-ссылок.
     *
     * Ведущая «8» заменяется на «7»: привычная запись «8 (960)…» должна дать
     * рабочий `tel:+7…`.
     */
    protected function cityPhoneDigits(): string
    {
        $digits = (string) preg_replace('/\D+/', '', $this->cityContact('phone', self::DEFAULT_PHONE));

        if ($digits !== '' && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Ссылка «позвонить» на телефон текущего города.
     */
    protected function cityPhoneUrl(): string
    {
        $digits = $this->cityPhoneDigits();

        return $digits !== '' ? 'tel:+'.$digits : '';
    }

    /**
     * Hero section getters.
     */
    // Геттеры первого экрана читают поля вкладки «Главный баннер». Значения
    // приходят по цепочке «город → главная → hardcoded» (App\Blocks): город
    // переопределяет общую главную, а hardcoded-значение здесь — замыкание.

    public function heroTitle(): string
    {
        return Blocks::text('home_hero_title', html_entity_decode(__('Реабилитация пациентов с&nbsp;алкогольной, наркотической и&nbsp;игровой зависимостью', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function heroDescription(): string
    {
        return Blocks::text('home_hero_description', $this->cityReplace(__('Центр реабилитации зависимых «Прометей» [city_pred]. С 2018 года помогаем возвращать управляемость жизни, восстанавливать здоровье и строить реалистичные планы на будущее.', 'sage')));
    }

    public function heroButtonText(): string
    {
        return Blocks::text('home_hero_button_text', __('Вызвать врача 24/7', 'sage'));
    }

    public function heroButtonUrl(): string
    {
        // normalizeServiceUrl() приводит относительный путь к home_url(), а
        // tel:/#/https: оставляет как есть; запасной tel-номер не меняется.
        return $this->normalizeServiceUrl(Blocks::text('home_hero_button_url', $this->cityPhoneUrl()));
    }

    /**
     * Виджеты рейтингов организации для hero и футера.
     *
     * Готовый HTML собирает App\Ratings по настройкам вкладки «Виджеты
     * рейтингов» (Яндекс / 2ГИС / Google). Пустой список — «ничего не
     * настроено»: hero прячет блок «Нам доверяют» целиком, а футер строку
     * рейтингов просто пропускает.
     *
     * @return array<int, string>
     */
    public function ratingWidgets(): array
    {
        return Ratings::widgets();
    }

    public function heroImage(): string
    {
        // Реальное фото с сайта клиники prometey.clinic (команда центра).
        return Blocks::imageUrl('home_hero_image', '');
    }

    /**
     * `srcset` для фото героя главной.
     *
     * То же поле `home_hero_image`, но набором размеров WordPress: без него
     * браузер на DPR 2 растягивает один «large», а на телефоне тянет его же.
     * Пустая строка — поле не заполнено, шаблон печатает одиночный `src`.
     */
    public function heroImageSrcset(): string
    {
        return $this->attachmentSrcset(Blocks::imageId('home_hero_image'));
    }

    /**
     * Quick contact bar data.
     *
     * Заголовки, подписи и строка режима работы теперь читаются по цепочке
     * страница → город → глобально (App\Blocks), а сами значения адреса,
     * телефона, почты и часов — через cityContact(). Без заполненных полей
     * выходит прежний hardcoded-вид.
     */
    public function contactBar(): array
    {
        $email = $this->cityContact('email', self::DEFAULT_EMAIL);

        // Подписи стоят в строке перед значением, поэтому ровно один пробел
        // между ними — часть разметки, а не текста: rtrim() не даёт редактору
        // получить «Телефон:  +7…» двумя пробелами.
        $phoneLabel = rtrim(Blocks::text('block_contacts_phone_label', __('Телефон:', 'sage'))).' ';
        $emailLabel = rtrim(Blocks::text('block_contacts_email_label', __('Почта:', 'sage'))).' ';

        return [
            'contact' => [
                'title' => Blocks::text('block_contacts_contact_title', __('Связаться с нами', 'sage')),
                'phone' => [
                    'label' => $phoneLabel,
                    'value' => $this->cityContact('phone', self::DEFAULT_PHONE),
                    'url' => $this->cityPhoneUrl(),
                ],
                'hotline' => [
                    'label' => $emailLabel,
                    'value' => $email,
                    'url' => 'mailto:'.$email,
                ],
            ],
            'location' => [
                'title' => Blocks::text('block_contacts_location_title', __('Наш адрес', 'sage')),
                'address' => $this->cityContact('address', self::DEFAULT_ADDRESS),
            ],
            'hours' => [
                'title' => Blocks::text('block_contacts_hours_title', __('Режим работы', 'sage')),
                'schedule' => Blocks::text('block_contacts_hours', __('Круглосуточно: 24/7 без выходных', 'sage')),
                'dispatch' => Blocks::text('block_contacts_dispatch', ''),
            ],
        ];
    }

    /**
     * Строки «Режима работы» — только заполненные.
     *
     * Строка про выезд нарколога необязательна: пустое поле в настройках
     * значит «не выводить», а не «взять текст по умолчанию».
     *
     * @return array<int, string>
     */
    public function hoursLines(array $hours): array
    {
        return array_values(array_filter(
            [$hours['schedule'] ?? '', $hours['dispatch'] ?? ''],
            static fn ($line) => trim((string) $line) !== ''
        ));
    }

    /**
     * Services menu for footer Column 2.
     */
    public function footerServicesMenu(): array
    {
        // ponytail: no separate footer menu location is registered, so the list
        // is derived from servicesList() — the footer cannot drift from the
        // sidebar and the /uslugi/ archive.
        return array_map(fn ($service) => [
            'label' => $service['title'],
            'url' => home_url('/uslugi/'.$service['slug'].'/'),
        ], $this->servicesList());
    }

    /**
     * About section data.
     */
    public function aboutData(): array
    {
        $data = [
            'tag' => __('О КЛИНИКЕ', 'sage'),
            'title' => html_entity_decode($this->cityReplace(__('Комплексное лечение зависимостей [city_pred]', 'sage')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'description_1' => __('Наша команда профессиональных врачей наркологов-психиатров, неврологов и клинических психологов не первый год успешно лечит людей от таких тяжёлых болезней, как наркомания и алкоголизм. Работаем анонимно и без упрёков.', 'sage'),
            'description_2' => __('В нашей клинике к алкоголизму и наркомании комплексный подход: нарколог снимает наркотическую ломку и выводит из алкогольного запоя, психологи выявляют причину употребления, а врачи совместно выстраивают индивидуальный план — от кодировки до курса реабилитации.', 'sage'),
            'features' => [
                [
                    'icon' => 'therapy-brain',
                    'title' => __('Врачи с многолетним опытом', 'sage'),
                ],
                [
                    'icon' => 'heart-pulse',
                    'title' => __('Анонимно и без упрёков — не ставим на учёт', 'sage'),
                ],
            ],
            'counter' => [
                'number' => '8',
                'suffix' => '+',
                'text' => __('Лет помогаем пациентам', 'sage'),
            ],
            'button' => [
                'text' => __('Связаться с нами', 'sage'),
                'url' => $this->cityPhoneUrl(),
            ],
            'badge' => [
                'text' => 'Анонимная помощь 24/7 • Центр «Прометей» • ',
            ],
            'image_1' => '',
            'image_2' => '',
            'badge_icon' => $this->themeAsset('resources/images/badge-icon.svg'),
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «О клинике»: пустое поле оставляет прежнее значение.
        $data['tag'] = Blocks::text('home_about_tag', $data['tag']);
        $data['title'] = Blocks::text('home_about_title', $data['title']);
        $data['description_1'] = Blocks::text('home_about_description_1', $data['description_1']);
        $data['description_2'] = Blocks::text('home_about_description_2', $data['description_2']);
        $data['badge']['text'] = Blocks::text('home_about_badge_text', $data['badge']['text']);
        $data['counter']['number'] = Blocks::text('home_about_counter_number', $data['counter']['number']);
        $data['counter']['suffix'] = Blocks::text('home_about_counter_suffix', $data['counter']['suffix']);
        $data['counter']['text'] = Blocks::text('home_about_counter_text', $data['counter']['text']);
        $data['button']['text'] = Blocks::text('home_about_button_text', $data['button']['text']);
        $data['button']['url'] = $this->normalizeServiceUrl(Blocks::text('home_about_button_url', $data['button']['url']));
        $data['image_1'] = Blocks::imageUrl('home_about_image_1', $data['image_1']);
        $data['image_2'] = Blocks::imageUrl('home_about_image_2', $data['image_2']);
        $data['badge_icon'] = Blocks::imageUrl('home_about_badge_icon', $data['badge_icon']);

        $features = Blocks::rows('home_about_features');
        if ($features) {
            $data['features'] = array_map(static fn (array $row): array => [
                'icon' => trim((string) ($row['icon'] ?? '')),
                'title' => trim((string) ($row['title'] ?? '')),
            ], $features);
        }

        return $data;
    }

    /**
     * Services section data.
     */
    public function servicesData(): array
    {
        $data = [
            'tag' => __('НАШИ УСЛУГИ', 'sage'),
            'title' => html_entity_decode(__('Услуги клиники «Прометей»', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'description' => $this->cityReplace(__('Мы — частная наркологическая клиника [city_pred]. Оказываем профессиональную помощь в борьбе с алкогольной и наркотической зависимостями: помогаем восстановить здоровье, вернуть осознанность и взять жизнь под контроль.', 'sage')),
            'button' => [
                'text' => __('Смотреть все услуги', 'sage'),
                'url' => home_url('/uslugi/'),
            ],
            'items' => [
                [
                    'id' => 'alcohol',
                    'icon' => 'medical-detox',
                    'title' => __('Лечение алкоголизма', 'sage'),
                    'description' => __('Вывод из запоя, детоксикация и комплексное лечение алкогольной зависимости под круглосуточным наблюдением врача.', 'sage'),
                    'url' => $this->cityPhoneUrl(),
                ],
                [
                    'id' => 'drugs',
                    'icon' => 'service-inpatient',
                    'title' => __('Лечение наркомании', 'sage'),
                    'description' => __('Снятие ломки, детоксикация и лечение наркотической зависимости анонимно, без постановки на учёт.', 'sage'),
                    'url' => $this->cityPhoneUrl(),
                ],
                [
                    'id' => 'gambling',
                    'icon' => 'therapy-brain',
                    'title' => __('Лечение игромании', 'sage'),
                    'description' => __('Комплексная помощь при игровой зависимости: психотерапия, работа с причиной и поддержка близких.', 'sage'),
                    'url' => $this->cityPhoneUrl(),
                ],
                [
                    'id' => 'rehab',
                    'icon' => 'service-therapy',
                    'title' => __('Центр реабилитации зависимых', 'sage'),
                    'description' => __('Стационарная программа для алкоголиков и наркозависимых: круглосуточный уход, питание и работа психолога.', 'sage'),
                    'url' => $this->cityPhoneUrl(),
                ],
            ],
            'cta_card' => [
                'bg_image' => '',
                'subtitle' => __('Остались вопросы?', 'sage'),
                'title' => __('Не теряйте время — позвоните нам!', 'sage'),
                'phone' => $this->cityContact('phone', self::DEFAULT_PHONE),
                'phone_url' => $this->cityPhoneUrl(),
                'schedule' => __('Круглосуточно 24/7', 'sage'),
            ],
            'bottom_banner' => [
                'badge' => __('Бесплатно', 'sage'),
                'text' => __('Анонимная консультация дежурного врача-нарколога 24/7.', 'sage'),
                'link_text' => __('Рассчитать стоимость лечения', 'sage'),
                'link_url' => $this->cityPhoneUrl(),
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «Услуги». Карточки — повторитель `home_services_items`:
        // если строк нет, остаются прежние четыре карточки.
        $data['tag'] = Blocks::text('home_services_tag', $data['tag']);
        $data['title'] = Blocks::text('home_services_title', $data['title']);
        $data['description'] = Blocks::text('home_services_description', $data['description']);
        $data['button']['text'] = Blocks::text('home_services_button_text', $data['button']['text']);
        $data['button']['url'] = $this->normalizeServiceUrl(Blocks::text('home_services_button_url', $data['button']['url']));

        $items = Blocks::rows('home_services_items');
        if ($items) {
            $data['items'] = array_map(function (array $row): array {
                $url = trim((string) ($row['url'] ?? ''));

                return [
                    'icon' => trim((string) ($row['icon'] ?? '')),
                    'title' => trim((string) ($row['title'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                    // Пустая ссылка у карточки — прежнее поведение: звонок в город.
                    'url' => $url !== '' ? $this->normalizeServiceUrl($url) : $this->cityPhoneUrl(),
                ];
            }, $items);
        }

        $data['cta_card']['bg_image'] = Blocks::imageUrl('home_services_cta_image', $data['cta_card']['bg_image']);
        $data['cta_card']['subtitle'] = Blocks::text('home_services_cta_subtitle', $data['cta_card']['subtitle']);
        $data['cta_card']['title'] = Blocks::text('home_services_cta_title', $data['cta_card']['title']);
        $data['cta_card']['schedule'] = Blocks::text('home_services_cta_schedule', $data['cta_card']['schedule']);
        $data['cta_card']['phone'] = Blocks::text('home_services_cta_phone', $data['cta_card']['phone']);
        $data['cta_card']['phone_url'] = $this->normalizeServiceUrl(Blocks::text('home_services_cta_phone_url', $data['cta_card']['phone_url']));

        $data['bottom_banner']['badge'] = Blocks::text('home_services_banner_badge', $data['bottom_banner']['badge']);
        $data['bottom_banner']['text'] = Blocks::text('home_services_banner_text', $data['bottom_banner']['text']);
        $data['bottom_banner']['link_text'] = Blocks::text('home_services_banner_link_text', $data['bottom_banner']['link_text']);
        $data['bottom_banner']['link_url'] = $this->normalizeServiceUrl(Blocks::text('home_services_banner_link_url', $data['bottom_banner']['link_url']));

        return $data;
    }

    /**
     * "Цены на услуги" — ориентировочный прайс по основным процедурам.
     *
     * Цены взяты с сайта клиники (prometey.clinic). Единый список без
     * категорий-табов: на исходном сайте вкладки отдают одну и ту же таблицу,
     * поэтому разбивка по категориям не добавлялась — цифры не выдумываются.
     */
    public function pricesData(): array
    {
        $data = [
            'tag' => __('ЦЕНЫ', 'sage'),
            'title' => html_entity_decode(__('Цены на&nbsp;наши услуги', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'text' => '',
            'items' => [],
            'note' => '',
            'cta' => [
                'text' => __('Узнать точную стоимость', 'sage'),
                'url' => '#appointment',
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        $data['tag'] = Blocks::text('home_prices_tag', $data['tag']);
        $data['title'] = Blocks::text('home_prices_title', $data['title']);
        $data['text'] = Blocks::text('home_prices_text', $data['text']);
        $data['note'] = Blocks::text('home_prices_note', $data['note']);
        $data['cta']['text'] = Blocks::text('home_prices_cta_text', $data['cta']['text']);
        $data['cta']['url'] = $this->normalizeServiceUrl(Blocks::text('home_prices_cta_url', $data['cta']['url']));

        $items = Blocks::rows('home_prices_items');

        if ($items) {
            $data['items'] = array_map(static fn (array $row): array => [
                'label' => trim((string) ($row['label'] ?? '')),
                'value' => (string) ($row['value'] ?? ''),
            ], $items);
        }

        return $data;
    }

    public function featuresData(): array
    {
        $data = [
            'tag' => __('НАШИ ПРЕИМУЩЕСТВА', 'sage'),
            'title' => html_entity_decode(__('Преимущества частной наркологической клиники', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'description' => $this->cityReplace(__('Обращаясь за помощью в круглосуточную наркологическую клинику «Прометей» [city_pred], вы получаете преимущества перед государственными учреждениями: полную анонимность, внимание к каждому пациенту и современные методы лечения.', 'sage')),
            'image' => '',
            'items' => [
                [
                    'icon' => 'heart-pulse',
                    'title' => __('Полная конфиденциальность при обращении', 'sage'),
                    'description' => __('Гарантируем анонимность и сохранность личной тайны: не передаём сведения третьим лицам и не ставим на учёт.', 'sage'),
                ],
                [
                    'icon' => 'medical-detox',
                    'title' => __('Врач приезжает на дом в удобное время', 'sage'),
                    'description' => __('Выездная бригада работает круглосуточно: в течение 15–20 минут врач будет у вас — в будни и в выходные.', 'sage'),
                ],
                [
                    'icon' => 'therapy-brain',
                    'title' => __('Всесторонняя терапия зависимости', 'sage'),
                    'description' => __('Современные методики и проверенные препараты: медикаментозная помощь, психотерапия и программы реабилитации.', 'sage'),
                ],
                [
                    'icon' => 'support-24-7',
                    'title' => __('Круглосуточная помощь без выходных', 'sage'),
                    'description' => __('Клиника, стационар и выездная служба работают 24/7 — помощь можно получить в любое время.', 'sage'),
                ],
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «Преимущества».
        $data['tag'] = Blocks::text('home_features_tag', $data['tag']);
        $data['title'] = Blocks::text('home_features_title', $data['title']);
        $data['description'] = Blocks::text('home_features_description', $data['description']);
        $data['image'] = Blocks::imageUrl('home_features_image', $data['image']);

        $items = Blocks::rows('home_features_items');
        if ($items) {
            $data['items'] = array_map(static fn (array $row): array => [
                'icon' => trim((string) ($row['icon'] ?? '')),
                'title' => trim((string) ($row['title'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
            ], $items);
        }

        return $data;
    }

    /**
     * "How It Works" steps and counters data.
     *
     * Mirrors the Reclin demo 3 layout: icon cards (no step numbers) on the
     * left-aligned grid plus the animated counters below the divider.
     */
    public function howItWorksData(): array
    {
        $data = [
            'tag' => __('ЭТАПЫ ЛЕЧЕНИЯ', 'sage'),
            'title' => html_entity_decode(__('Этапы лечения в&nbsp;нашей клинике', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'bg_image' => '',
            'steps' => [
                [
                    'icon' => 'heart-pulse',
                    'title' => __('Первичный осмотр', 'sage'),
                    'description' => __('Наркологи проводят медицинский осмотр и диагностику сердца, печени, почек и других органов для оценки общего состояния.', 'sage'),
                ],
                [
                    'icon' => 'service-dual-diagnosis',
                    'title' => __('Постановка диагноза', 'sage'),
                    'description' => __('Определяем степень зависимости, оцениваем риски и формируем индивидуальный план помощи.', 'sage'),
                ],
                [
                    'icon' => 'plan-custom',
                    'title' => __('Назначение лечения', 'sage'),
                    'description' => __('Подбираем эффективные медикаменты и терапевтические методы с учётом особенностей организма.', 'sage'),
                ],
                [
                    'icon' => 'service-inpatient',
                    'title' => __('Госпитализация в стационар', 'sage'),
                    'description' => __('Пациент поступает в стационар добровольно или с трансфером и получает помощь под круглосуточным контролем.', 'sage'),
                ],
                [
                    'icon' => 'medical-detox',
                    'title' => __('Детоксикация организма', 'sage'),
                    'description' => __('Очищаем организм от токсинов, стабилизируем работу печени, почек, мозга и сердца, восстанавливаем обмен веществ.', 'sage'),
                ],
                [
                    'icon' => 'headset',
                    'title' => __('Консультация', 'sage'),
                    'description' => __('Бесплатная встреча с психиатром-наркологом для психологической поддержки и рекомендаций по восстановлению.', 'sage'),
                ],
            ],
            'stats_title' => html_entity_decode(__('«Прометей» в&nbsp;цифрах', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'stats' => [
                [
                    'number' => 2018,
                    'suffix' => '',
                    'separator' => '',
                    'label' => __('Год основания центра', 'sage'),
                ],
                [
                    'number' => 100,
                    'suffix' => '%',
                    'separator' => '',
                    'label' => __('Анонимность услуг', 'sage'),
                ],
                [
                    'number' => 24,
                    'suffix' => '/7',
                    'separator' => '',
                    'label' => __('Круглосуточная помощь', 'sage'),
                ],
                [
                    'number' => 15,
                    'suffix' => '–20 мин',
                    'separator' => '',
                    'label' => __('На выезд врача на дом', 'sage'),
                ],
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «Этапы лечения»: этапы и цифры — повторители.
        $data['tag'] = Blocks::text('home_how_tag', $data['tag']);
        $data['title'] = Blocks::text('home_how_title', $data['title']);
        $data['bg_image'] = Blocks::imageUrl('home_how_bg_image', $data['bg_image']);
        $data['stats_title'] = Blocks::text('home_how_stats_title', $data['stats_title']);

        $steps = Blocks::rows('home_how_steps');
        if ($steps) {
            $data['steps'] = array_map(static fn (array $row): array => [
                'icon' => trim((string) ($row['icon'] ?? '')),
                'title' => trim((string) ($row['title'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
            ], $steps);
        }

        $stats = Blocks::rows('home_how_stats');
        if ($stats) {
            $data['stats'] = array_map(static fn (array $row): array => [
                'number' => (int) ($row['number'] ?? 0),
                // Без trim(): суффикс/разделитель могут нести значимый пробел
                // (см. `text_raw` в RepeaterField).
                'suffix' => (string) ($row['suffix'] ?? ''),
                'separator' => (string) ($row['separator'] ?? ''),
                'label' => trim((string) ($row['label'] ?? '')),
            ], $stats);
        }

        return $data;
    }

    /**
     * Background photo for the site-wide CTA band.
     *
     * Глобальный блок может подменить фото; пусто — прежняя картинка темы.
     */
    public function ctaBandBgImage(): string
    {
        return Blocks::imageUrl('block_cta_image', '');
    }

    /**
     * Заголовок CTA-баннера по цепочке страница → город → глобально.
     *
     * Прежний текст переехал сюда из Blade: там он был запасным вариантом для
     * `$banner` услуги. Теперь уровней стало больше, а порядок тот же — поля
     * услуги важнее общего блока, поэтому Blade по-прежнему отдаёт им приоритет.
     */
    public function ctaBandTitle(): string
    {
        return Blocks::text('block_cta_title', __('Начнём путь к выздоровлению вместе', 'sage'));
    }

    /**
     * Текст CTA-баннера (см. ctaBandTitle()).
     */
    public function ctaBandText(): string
    {
        return Blocks::text('block_cta_text', __('Дежурный врач ответит на ваши вопросы, подберёт программу и поможет сделать первый шаг. Анонимно, круглосуточно и без осуждения.', 'sage'));
    }

    /**
     * Текст кнопки CTA-баннера (см. ctaBandTitle()).
     */
    public function ctaBandButtonText(): string
    {
        return Blocks::text('block_cta_button_text', __('Получить консультацию', 'sage'));
    }

    /**
     * Ссылка кнопки CTA-баннера (см. ctaBandTitle()).
     */
    public function ctaBandButtonUrl(): string
    {
        return $this->normalizeServiceUrl(Blocks::text('block_cta_button_url', '#appointment'));
    }

    /**
     * Main footer content data.
     */
    public function footerData(): array
    {
        return [
            'cta' => [
                'subtitle' => __('Получить бесплатную консультацию', 'sage'),
                'telegram' => '@Panacea_clinic',
                'telegram_url' => 'https://t.me/Panacea_clinic',
                'button_text' => __('Написать в Telegram', 'sage'),
            ],
            'about' => [
                'text' => $this->cityReplace(__('Центр реабилитации зависимых «Прометей» [city_pred]. Реабилитация пациентов с алкогольной, наркотической и игровой зависимостью — анонимно и круглосуточно.', 'sage')),
            ],
            'socials' => [
                ['name' => 'Telegram', 'url' => 'https://t.me/Panacea_clinic', 'icon' => 'telegram'],
                ['name' => 'WhatsApp', 'url' => 'https://wa.me/'.$this->cityPhoneDigits(), 'icon' => 'whatsapp'],
            ],
            'contact' => [
                'title' => __('Контакты', 'sage'),
                'phone' => $this->cityContact('phone', self::DEFAULT_PHONE),
                'phone_url' => $this->cityPhoneUrl(),
                'hotline' => $this->cityContact('email', self::DEFAULT_EMAIL),
                'hotline_url' => 'mailto:'.$this->cityContact('email', self::DEFAULT_EMAIL),
                'address' => $this->cityContact('address', self::DEFAULT_ADDRESS),
                'schedule' => $this->cityContact('hours', __('Круглосуточно 24/7', 'sage')),
            ],
            'form' => [
                'title' => __('Обратный звонок', 'sage'),
                'subtitle' => __('Дежурный нарколог перезвонит в течение 3 минут. Это бесплатно и анонимно.', 'sage'),
                'button_text' => __('Перезвонить мне', 'sage'),
                'disclaimer' => __('*Нажимая на кнопку, вы даете согласие на обработку персональных данных', 'sage'),
            ],
            // Юридические реквизиты (ИНН/ОГРН/лицензия) на сайте клиники не
            // опубликованы — поля пустые, а шаблон подвала их скрывает.
            'legal' => [
                'company' => 'ООО «Прометей»',
                'inn' => '',
                'ogrn' => '',
                'license' => '',
                'copyright' => sprintf(__('© %d ООО «Прометей». Реабилитация пациентов с зависимостями. Все права защищены.', 'sage'), (int) date('Y')),
                'privacy_text' => __('Политика конфиденциальности', 'sage'),
                'privacy_url' => home_url('/privacy-policy/'),
            ],
        ];
    }

    /**
     * Primary navigation: the menu assigned to `primary_navigation`, else the
     * curated theme list.
     *
     * Assigned WP menu wins. When an editor assigns a menu to
     * `primary_navigation` (Appearance → Menus), its items are adapted to the
     * exact array shape the header templates already consume (see the `@return`
     * below), so the desktop dropdown and the mobile accordion render it
     * through the same code path. When nothing is assigned the curated array is
     * returned byte-for-byte as before — the WP location never silently
     * replaced it, and unassigning a menu brings the curated nav straight back.
     *
     * The curated fallback groups links the way a visitor looking for help
     * thinks: services first, then the clinic, then practical information,
     * then contact. It is theme data, not WP menu objects, because it has to
     * mix pages, homepage anchors and the `service` posts; it is built beside
     * servicesList() so the service links cannot drift from /uslugi/, the
     * sidebar or the footer.
     *
     * Every curated URL resolves to a real page or a homepage section id —
     * there are no `#` placeholders. Anchors are written as absolute
     * `home_url('/#about')` so they work from any page, not only the front one.
     *
     * @return array<int, array{id: string, label: string, url: string, active: bool, children: array<int, array{id: string, label: string, url: string, active: bool}>}>
     */
    public function navigationMenu(): array
    {
        // Меню, назначенное в «Внешний вид → Меню», побеждает: показываем его.
        // Пустой адаптированный массив (меню есть, но без пунктов) — тоже
        // побеждает: это осознанный выбор редактора. Откат к курированному
        // списку происходит только когда локация ни на что не указывает или
        // ссылается на удалённое меню (адаптер вернул null).
        $menuId = (int) (get_nav_menu_locations()['primary_navigation'] ?? 0);
        $assigned = $menuId > 0 ? $this->navigationMenuFromWp($menuId) : null;

        if ($assigned !== null) {
            return $assigned;
        }

        $currentService = is_singular('service') ? get_post_field('post_name', get_queried_object_id()) : '';
        $phone = $this->contactBar()['contact']['phone'];

        return [
            [
                'id' => 'services',
                'label' => __('Услуги', 'sage'),
                'url' => home_url('/uslugi/'),
                'active' => is_post_type_archive('service') || is_singular('service'),
                // ponytail: reuse servicesList() so nav labels/slugs cannot drift
                // from the archive, the sidebar and the footer links.
                'children' => array_merge(
                    [
                        ['id' => 'services-all', 'label' => __('Все услуги', 'sage'), 'url' => home_url('/uslugi/'), 'active' => is_post_type_archive('service')],
                    ],
                    array_map(fn ($service) => [
                        'id' => 'service-'.$service['slug'],
                        'label' => $service['title'],
                        'url' => home_url('/uslugi/'.$service['slug'].'/'),
                        'active' => $service['slug'] === $currentService,
                    ], $this->servicesList()),
                ),
            ],
            [
                'id' => 'about',
                'label' => __('О клинике', 'sage'),
                'url' => home_url('/about/'),
                'active' => is_page('about') || is_page(\App\Doctors::STAFF_SLUG),
                'children' => [
                    ['id' => 'about-page', 'label' => __('О центре', 'sage'), 'url' => home_url('/about/'), 'active' => is_page('about')],
                    ['id' => 'about-clinic', 'label' => __('О клинике', 'sage'), 'url' => home_url('/#about'), 'active' => false],
                    // Отдельная страница списка специалистов — не то же самое,
                    // что блок «Команда центра» на главной.
                    ['id' => 'about-team-page', 'label' => __('Наши специалисты', 'sage'), 'url' => $this->teamUrl(), 'active' => is_page(\App\Doctors::STAFF_SLUG)],
                    ['id' => 'about-team', 'label' => __('Команда центра', 'sage'), 'url' => home_url('/#team'), 'active' => false],
                    ['id' => 'about-reviews', 'label' => __('Отзывы', 'sage'), 'url' => home_url('/#testimonials'), 'active' => false],
                    ['id' => 'about-gallery', 'label' => __('Фотогалерея', 'sage'), 'url' => home_url('/galereya/'), 'active' => is_page('galereya')],
                ],
            ],
            [
                'id' => 'patients',
                'label' => __('Пациентам', 'sage'),
                'url' => home_url('/#how-it-works'),
                // Only the groups that actually appear under «Пациентам» may light
                // it up: the blog and «Акции»; «Наши специалисты» живут в «О клинике».
                'active' => is_home() || is_singular('post') || is_category('akczii'),
                'children' => [
                    ['id' => 'patients-how', 'label' => __('Как проходит лечение', 'sage'), 'url' => home_url('/#how-it-works'), 'active' => false],
                    ['id' => 'patients-prices', 'label' => __('Цены', 'sage'), 'url' => home_url('/#prices'), 'active' => false],
                    ['id' => 'patients-faq', 'label' => __('Вопросы и ответы', 'sage'), 'url' => home_url('/#faq'), 'active' => false],
                    ['id' => 'patients-promo', 'label' => __('Акции', 'sage'), 'url' => home_url('/category/akczii/'), 'active' => is_category('akczii')],
                    ['id' => 'patients-blog', 'label' => __('Блог', 'sage'), 'url' => $this->blogUrl(), 'active' => is_home() || is_singular('post')],
                ],
            ],
            [
                'id' => 'contacts',
                'label' => __('Контакты', 'sage'),
                'url' => home_url('/kontakty/'),
                'active' => is_page('kontakty'),
                'children' => [
                    ['id' => 'contacts-page', 'label' => __('Контакты', 'sage'), 'url' => home_url('/kontakty/'), 'active' => is_page('kontakty')],
                    ['id' => 'contacts-appointment', 'label' => __('Записаться на приём', 'sage'), 'url' => home_url('/#appointment'), 'active' => false],
                    ['id' => 'contacts-call', 'label' => sprintf(__('Позвонить %s', 'sage'), $phone['value']), 'url' => $phone['url'], 'active' => false],
                ],
            ],
        ];
    }

    /**
     * Адаптер меню WordPress к форме `navigationMenu()`.
     *
     * `null` — локация указывает на удалённое/несуществующее меню: вызывающий
     * код откатывается к курированному списку. Пустой массив — меню есть, но
     * без пунктов: это тоже «назначено», поэтому шапка останется без ссылок.
     *
     * Опорное поле — `menu_item_parent`: пункт без родителя (или с потерянным
     * родителем) становится верхним уровнем, все остальные — его детьми.
     * Шаблоны рисуют ровно два уровня (выпадашка на десктопе, аккордеон в
     * мобильном), поэтому уровни 3+ не отбрасываются, а «сплющиваются» к
     * верхнему предку: порядок сохраняется, ссылки остаются достижимыми.
     *
     * `id` — `menu-item-<ID>`: ID пункта уникален и стабилен между запросами,
     * а слаги заголовков могли бы совпасть у двух пунктов и сломать
     * `aria-controls`/`aria-labelledby`.
     *
     * @return array<int, array{id: string, label: string, url: string, active: bool, children: array<int, array{id: string, label: string, url: string, active: bool}>}>|null
     */
    protected function navigationMenuFromWp(int $menuId): ?array
    {
        $menu = wp_get_nav_menu_object($menuId);

        if (! $menu) {
            return null;
        }

        $items = wp_get_nav_menu_items($menu) ?: [];

        $known = [];
        foreach ($items as $item) {
            $known[(int) $item->ID] = $item;
        }

        $top = [];
        $children = [];

        foreach ($items as $item) {
            $id = (int) $item->ID;
            $parentId = (int) $item->menu_item_parent;

            if ($parentId === 0 || ! isset($known[$parentId])) {
                $top[$id] = $item;

                continue;
            }

            // Поднимаемся к верхнему предку, «сплющивая» уровень 3+.
            $ancestorId = $parentId;
            while (isset($known[$ancestorId])) {
                $next = (int) $known[$ancestorId]->menu_item_parent;

                if ($next === 0 || ! isset($known[$next])) {
                    break;
                }

                $ancestorId = $next;
            }

            if (isset($top[$ancestorId])) {
                $children[$ancestorId][] = $item;
            }
        }

        $result = [];

        foreach ($top as $id => $item) {
            $childItems = array_map(
                fn ($child) => [
                    'id' => 'menu-item-'.(int) $child->ID,
                    'label' => (string) $child->title,
                    'url' => (string) $child->url,
                    'active' => $this->navigationItemIsActive((string) $child->url),
                ],
                $children[$id] ?? []
            );

            $result[] = [
                'id' => 'menu-item-'.$id,
                'label' => (string) $item->title,
                'url' => (string) $item->url,
                // Группа горит и когда активен её пункт: курированное «О клинике»
                // подсвечивалось на /galereya/ и т.п., а ссылка группы тут
                // указывает лишь на одну страницу из нескольких.
                'active' => $this->navigationItemIsActive((string) $item->url)
                    || in_array(true, array_column($childItems, 'active'), true),
                'children' => $childItems,
            ];
        }

        return $result;
    }

    /**
     * Активен ли пункт меню на текущем запросе.
     *
     * Сравниваем только путь: схема, хост, query и fragment отбрасываются.
     * Хост сравнивать нельзя — у города свой поддомен, и пункт со ссылкой на
     * основной домен никогда бы не «загорелся» на `ufa.prometey.clinic`; путь
     * при этом общий. Путь пункта приводим к виду относительно home_url()
     * (учитывает установку в подкаталоге) и сравниваем с путём текущего
     * запроса.
     *
     * Якорные ссылки вроде `/#about` неактивны всегда: фрагмент не уходит в
     * HTTP-запрос, сопоставить секцию с URL надёжно нельзя. Лучше не
     * подсветить, чем подсветить не то.
     *
     * Пункт активен, если его путь совпадает с текущим или является его
     * каталогом-предком (`/uslugi/` → `/uslugi/<slug>/`). Корень `/` из
     * «предка» исключён, иначе «Главная» горела бы на каждой странице.
     */
    protected function navigationItemIsActive(string $url): bool
    {
        $target = $this->relativeMenuItemPath($url);

        if ($target === null) {
            return false;
        }

        $current = City::currentPath();

        if ($target === '/') {
            return $current === '/';
        }

        $target = trailingslashit($target);

        return $current === $target || str_starts_with($current, $target);
    }

    /**
     * Путь ссылки относительно home_url() либо `null`, если ссылка не может
     * указывать на текущую страницу: не-HTTP (`tel:`, `mailto:`), якорь или
     * пустой URL.
     */
    protected function relativeMenuItemPath(string $url): ?string
    {
        $parts = wp_parse_url($url);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if ($scheme !== '' && $scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        if (! empty($parts['fragment'])) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');

        if ($path === '') {
            return null;
        }

        // Убираем путь установки для сайтов в подкаталоге: путь должен быть
        // относительным home_url(), чтобы совпасть с City::currentPath().
        $homePath = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);

        if ($homePath !== '' && $homePath !== '/' && str_starts_with($path, $homePath)) {
            $path = substr($path, strlen($homePath) - 1);
        }

        return '/'.ltrim($path, '/');
    }

    /**
     * Section 7 — photo gallery.
     *
     * Single source of truth for both the homepage slider
     * (sections/gallery.blade.php) and the full grid on /galereya/
     * (page-galereya.blade.php), so photos are swapped in one place.
     *
     * `tag`/`title` head the homepage section; `page_title`/`breadcrumbs` head
     * the gallery page. `items` is the whole photo list, each with its own alt
     * text — the slider shows every item too, so the gallery page is exactly
     * "all photos" and cannot drift from the homepage.
     */
    public function galleryData(): array
    {
        // Глобальные/городские/страничные фото. Пусто — прежний набор темы.
        $items = $this->acfGalleryItems('block_gallery_items');

        return [
            'tag' => Blocks::text('block_gallery_tag', __('ФОТОГАЛЕРЕЯ', 'sage')),
            'title' => Blocks::text('block_gallery_title', html_entity_decode(__('Атмосфера клиники, в&nbsp;которой начинается выздоровление', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'page_title' => __('Фотогалерея', 'sage'),
            'breadcrumbs' => [
                ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
                ['label' => __('Фотогалерея', 'sage')],
            ],
            'button' => [
                'text' => Blocks::text('block_gallery_button_text', __('Смотреть всю галерею', 'sage')),
                'url' => $this->normalizeServiceUrl(Blocks::text('block_gallery_button_url', home_url('/galereya/'))),
            ],
            'items' => $items ?: [
                $this->galleryItem('resources/images/clinic-gallery-1.jpg', __('Специалист центра реабилитации «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-2.jpg', __('Специалист клиники «Прометей» на приёме', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-3.jpg', __('Сотрудник центра реабилитации «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-4.jpg', __('Специалист центра «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-5.jpg', __('Интерьер центра реабилитации «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-6.jpg', __('Помещение клиники «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-7.jpg', __('Комфортные условия пребывания в клинике «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-8.jpg', __('Внутреннее пространство центра «Прометей»', 'sage')),
                $this->galleryItem('resources/images/clinic-gallery-9.jpg', __('Фотография центра реабилитации «Прометей»', 'sage')),
            ],
        ];
    }

    /**
     * Кадры галереи из повторителя по цепочке переопределений.
     *
     * Повторяет контракт `galleryItem()`: миниатюра слайдера, полноразмерный
     * кадр и его пиксели — PhotoSwipe без ширины/высоты открывает кадр
     * схлопнутым. Пустой результат — уровень не задан, вызывающий оставляет
     * hardcoded-набор.
     *
     * @return array<int, array{image: string, full: string, width: int, height: int, alt: string}>
     */
    protected function acfGalleryItems(string $key): array
    {
        $items = [];

        foreach (Blocks::rows($key) as $row) {
            $thumb = $this->attachmentImage($row['image'] ?? 0, 'large');

            if ($thumb['url'] === '') {
                continue;
            }

            $full = $this->attachmentImage($row['image'] ?? 0, 'full');

            $items[] = [
                'image' => $thumb['url'],
                'srcset' => $this->attachmentSrcset($row['image'] ?? 0),
                'full' => $full['url'] ?: $thumb['url'],
                'width' => $full['width'] ?: $thumb['width'],
                'height' => $full['height'] ?: $thumb['height'],
                'alt' => trim((string) ($row['alt'] ?? '')),
            ];
        }

        return $items;
    }

    /**
     * Список строк из повторителя: одна текстовая колонка → массив значений.
     *
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    protected function blockLines(string $key, string $column, array $fallback): array
    {
        $lines = [];

        foreach (Blocks::rows($key) as $row) {
            $line = trim((string) ($row[$column] ?? ''));

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines ?: $fallback;
    }

    /**
     * Один кадр галереи: миниатюра + полноразмерный источник и его размеры.
     *
     * `full`/`width`/`height` — контракт PhotoSwipe (см. resources/js/gallery.js
     * и components/certificate-slider.blade.php): без ширины и высоты исходника
     * библиотека не знает пропорций и открывает кадр схлопнутым. Собственных
     * промежуточных размеров у этих файлов нет — Vite отдаёт их как есть
     * (1536×1024), поэтому миниатюра и полный кадр — один и тот же URL.
     */
    protected function galleryItem(string $path, string $alt): array
    {
        $file = get_theme_file_path($path);
        $size = is_readable($file) ? @getimagesize($file) : false;
        $url = $this->themeAsset($path);

        return [
            'image' => $url,
            'full' => $url,
            'width' => (int) ($size[0] ?? 0),
            'height' => (int) ($size[1] ?? 0),
            'alt' => $alt,
        ];
    }

    /**
     * Section 8 — appointment form and clinic opening hours.
     *
     * Поля блока читаются по цепочке страница → город → глобально → hardcoded
     * (App\Blocks). Для страницы услуги эти значения — запасной уровень: её
     * собственные `service_appointment_*` подмешиваются сверху в
     * serviceAcfData(), поэтому услуга по-прежнему важнее общего блока.
     */
    public function appointmentData(): array
    {
        return [
            'title' => Blocks::text('block_appointment_title', __('Сделайте самый трудный шаг уже сейчас', 'sage')),
            'description' => Blocks::text('block_appointment_description', __('Это бесплатно и анонимно. Вас это ни к чему не обязывает, и вы получите чёткий план действий вместо тревоги и неопределённости.', 'sage')),
            'button_text' => Blocks::text('block_appointment_button_text', __('Записаться на приём', 'sage')),
            'image' => Blocks::imageUrl('block_appointment_image', ''),
            'hours_title' => Blocks::text('block_appointment_hours_title', __('График работы', 'sage')),
            'hours' => $this->blockLines('block_appointment_hours', 'text', [
                __('Пн – Вс: круглосуточно', 'sage'),
                __('Дежурный врач на связи: 24/7', 'sage'),
            ]),
        ];
    }

    /**
     * Section 9 — clinic specialists.
     */
    public function teamData(): array
    {
        $data = [
            'tag' => __('НАШИ ВРАЧИ', 'sage'),
            'title' => html_entity_decode(__('Опытные специалисты, которым можно доверять', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'text' => '',
            'button' => [
                'text' => __('Записаться к врачу', 'sage'),
                'url' => '#appointment',
            ],
            'members' => [],
        ];

        $data['tag'] = Blocks::text('block_team_tag', $data['tag']);
        $data['title'] = Blocks::text('block_team_title', $data['title']);
        $data['text'] = Blocks::text('block_team_text', $data['text']);
        $data['button']['text'] = Blocks::text('block_team_button_text', $data['button']['text']);
        $data['button']['url'] = $this->normalizeServiceUrl(Blocks::text('block_team_button_url', $data['button']['url']));

        $doctors = get_posts([
            'post_type' => \App\Doctors::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
            'no_found_rows' => true,
        ]);

        $data['members'] = array_map(fn ($doctor) => $this->doctorCard($doctor), $doctors);

        return $data;
    }

    /**
     * Карточка сотрудника — один источник для главной, «О центре», архива
     * /nashi-sotrudniki/ и профиля врача.
     *
     * @return array{name: string, role: string, experience: int, specializations: array<int, string>, photo: string, slug: string, url: string}
     */
    public function doctorCard(\WP_Post $doctor): array
    {
        $id = (int) $doctor->ID;
        $role = $this->acfText('doctor_position', $id);

        if ($role === '') {
            $role = trim((string) $doctor->post_excerpt);
        }

        $specializations = get_the_terms($doctor, \App\Doctors::TAXONOMY);
        $specializations = is_array($specializations) ? wp_list_pluck($specializations, 'name') : [];

        return [
            'name' => get_the_title($doctor),
            'role' => $role,
            'experience' => absint(get_post_meta($id, 'doctor_experience', true)),
            'specializations' => array_values($specializations),
            'photo' => (string) get_the_post_thumbnail_url($doctor, 'large'),
            'slug' => (string) $doctor->post_name,
            'url' => (string) get_permalink($doctor),
        ];
    }

    /**
     * Профиль врача по слагу записи.
     *
     * @return array{name: string, role: string, experience: int, specializations: array<int, string>, photo: string, slug: string, url: string}|null
     */
    public function doctorMember(string $slug): ?array
    {
        $doctor = get_page_by_path($slug, OBJECT, \App\Doctors::POST_TYPE);

        return $doctor instanceof \WP_Post ? $this->doctorCard($doctor) : null;
    }

    /**
     * Публичный адрес списка сотрудников — страница «Наши специалисты».
     */
    public function teamUrl(): string
    {
        $page = get_page_by_path(\App\Doctors::STAFF_SLUG, OBJECT, 'page');

        return $page instanceof \WP_Post ? (string) get_permalink($page) : home_url('/'.\App\Doctors::STAFF_SLUG.'/');
    }

    /**
     * «Стаж работы N лет» для врача, с русской формой множественного числа.
     *
     * Число берётся из поля `doctor_experience` записи сотрудника, здесь оно
     * только превращается в подпись бейджа на профиле.
     */
    public function experienceLabel(int $years): string
    {
        $mod10 = $years % 10;
        $mod100 = $years % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            $unit = __('год', 'sage');
        } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            $unit = __('года', 'sage');
        } else {
            $unit = __('лет', 'sage');
        }

        return sprintf(__('Стаж работы %1$d %2$s', 'sage'), $years, $unit);
    }

    /**
     * Сертификаты в профиле врача.
     *
     * Реальные сканы задаются по слагу. Нет сканов — пустой список, и блок
     * в шаблоне не выводится: заглушек больше нет.
     *
     * @return array<int, array{image: string, full: string, width: int, height: int, alt: string, caption: string}>
     */
    public function doctorCertificates(string $slug): array
    {
        // ['image' => thumb URL, 'full' => full-size URL, 'width' => px, 'height' => px, 'alt' => …, 'caption' => …]
        $byDoctor = [];

        $items = $byDoctor[$slug] ?? [];

        return array_values(array_filter(array_map(static function (array $item): ?array {
            $image = $item['image'] ?? null;

            if (! $image) {
                return null;
            }

            return [
                'image' => $image,
                'full' => $item['full'] ?? $image,
                'width' => (int) ($item['width'] ?? 900),
                'height' => (int) ($item['height'] ?? 1200),
                'alt' => $item['alt'] ?? '',
                'caption' => $item['caption'] ?? ($item['alt'] ?? ''),
            ];
        }, $items)));
    }

    /**
     * Section 10 — patient testimonials (Swiper slider).
     *
     * Отзывы читаются по цепочке страница → город → глобально; услуга со своими
     * `service_reviews_*` важнее и подмешивается в serviceAcfData(). Пустой
     * список — прежние hardcoded-отзывы.
     */
    public function testimonialsData(): array
    {
        $items = [];

        foreach (Blocks::rows('block_testimonials_items') as $row) {
            $quote = trim((string) ($row['quote'] ?? ''));

            if ($quote === '') {
                continue;
            }

            $items[] = [
                'quote' => $quote,
                'author' => trim((string) ($row['author'] ?? '')),
                'date' => trim((string) ($row['date'] ?? '')),
                'avatar' => $this->attachmentUrl($row['avatar'] ?? 0),
            ];
        }

        return [
            'tag' => Blocks::text('block_testimonials_tag', __('ОТЗЫВЫ О КЛИНИКЕ', 'sage')),
            'title' => Blocks::text('block_testimonials_title', html_entity_decode(__('Отзывы наших пациентов', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            // ponytail: avatars are intentionally left as the neutral stand-ins —
            // the clinic does not publish patient photos, and using doctors' or
            // stock faces for real patient reviews would misrepresent them.
            'items' => $items ?: [
                [
                    'quote' => __('Ночью вызвал врача-нарколога на дом. Специалист приехал через 40 минут, быстро поставили капельницу, состояние стабилизировалось. Всё конфиденциально, никакой лишней информации. Спасибо клинике «Прометей»!', 'sage'),
                    'author' => 'Игорь',
                    'avatar' => '',
                ],
                [
                    'quote' => __('Прошла курс дезинтоксикации в домашних условиях, не выходя из дома, благодаря чему смогла совмещать лечение с работой и заботой о семье. Очень благодарна врачу и клинике за профессионализм и понимание.', 'sage'),
                    'author' => 'Марина',
                    'avatar' => '',
                ],
                [
                    'quote' => __('Мужу понадобилась экстренная помощь при ломке. Только вы знали, как правильно действовать. Теперь он проходит курс поддержки, и мы надеемся на полное выздоровление.', 'sage'),
                    'author' => 'Ольга',
                    'avatar' => '',
                ],
            ],
        ];
    }

    /**
     * Section 11 — "WHAT WE DO" counters row.
     */
    public function whatWeDoData(): array
    {
        $data = [
            'tag' => __('ТАРИФЫ', 'sage'),
            'title' => html_entity_decode(__('Тарифы на&nbsp;лечение в&nbsp;стационаре', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'button_text' => __('Записаться на приём', 'sage'),
            'button_url' => '#appointment',
            // Стоимость стационара: реальные тарифы с сайта клиники. V.I.P.
            // (от 19 850 ₽/сутки) не показан — секция рассчитана на три карточки.
            'items' => [
                [
                    'number' => 5600,
                    'suffix' => ' ₽/сутки',
                    'separator' => ' ',
                    'title' => __('Тариф «Стандарт»', 'sage'),
                    'description' => __('От 5 600 ₽ в сутки: три капельницы, медикаментозный сон, витаминный комплекс, успокаивающие препараты, круглосуточное наблюдение и трёхразовое диетическое питание.', 'sage'),
                    'image' => '',
                    'image_alt' => __('Стационар центра реабилитации «Прометей»', 'sage'),
                    'image_first' => true,
                ],
                [
                    'number' => 7200,
                    'suffix' => ' ₽/сутки',
                    'separator' => ' ',
                    'title' => __('Тариф «Усиленный»', 'sage'),
                    'description' => __('От 7 200 ₽ в сутки: всё из тарифа «Стандарт» плюс нейропротекторы для запуска работы мозга.', 'sage'),
                    'image' => '',
                    'image_alt' => __('Условия пребывания в клинике «Прометей»', 'sage'),
                    'image_first' => false,
                    'highlight' => true,
                ],
                [
                    'number' => 8300,
                    'suffix' => ' ₽/сутки',
                    'separator' => ' ',
                    'title' => __('Тариф «Интенсивный»', 'sage'),
                    'description' => __('От 8 300 ₽ в сутки: всё из тарифа «Усиленный» плюс гепатопротекторы для восстановления печени.', 'sage'),
                    'image' => '',
                    'image_alt' => __('Комфорт в стационаре центра «Прометей»', 'sage'),
                    'image_first' => true,
                ],
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «Тарифы». Пустой список карточек оставляет прежние три.
        $data['tag'] = Blocks::text('home_what_tag', $data['tag']);
        $data['title'] = Blocks::text('home_what_title', $data['title']);
        $data['button_text'] = Blocks::text('home_what_button_text', $data['button_text']);
        $data['button_url'] = $this->normalizeServiceUrl(Blocks::text('home_what_button_url', $data['button_url']));

        $items = Blocks::rows('home_what_items');
        if ($items) {
            $data['items'] = [];

            foreach (array_values($items) as $index => $row) {
                $separator = (string) ($row['separator'] ?? '');

                $data['items'][] = [
                    'number' => (int) ($row['number'] ?? 0),
                    // Без trim(): суффикс « ₽/сутки» начинается с пробела, а
                    // разделитель разрядов — это и есть пробел (text_raw).
                    'suffix' => (string) ($row['suffix'] ?? ''),
                    // Пустой разделитель = прежний вид «5 600» (пробел по умолчанию).
                    'separator' => $separator !== '' ? $separator : ' ',
                    'title' => trim((string) ($row['title'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                    'image' => $this->attachmentUrl($row['image'] ?? 0, 'large'),
                    'image_alt' => trim((string) ($row['image_alt'] ?? '')),
                    // Чередование «фото ↔ текст» задаётся позицией: колонки 1 и 3
                    // начинаются с фото, колонка 2 — с текста (см.
                    // sections/what-we-do.blade.php). Раньше это решал только
                    // чекбокс «Фото первым», а по умолчанию он пуст у всех строк —
                    // и блок вырождался в ряд цен и ряд фото. Чекбокс остался
                    // ручным переключателем: отмеченный поднимает фото вперёд.
                    // Колонка стала чекбоксом (`true_false`), но условия
                    // FILTER_VALIDATE_BOOLEAN хватает и для старого текстового
                    // «1»: уже сохранённые строки читаются без миграции.
                    'image_first' => filter_var($row['image_first'] ?? false, FILTER_VALIDATE_BOOLEAN)
                        || $index % 2 === 0,
                ];
            }
        }

        return $data;
    }

    /**
     * Section 12 — FAQ accordion and the "still have questions" card.
     */
    /**
     * «Вопрос-ответ» страницы «О центре».
     *
     * Данные блока живут в композере, а не в шаблоне: тот же список читает
     * Schema.org (FAQPage в App\Schema). Иначе вопросы, отрисованные из
     * hardcoded-фолбэка, не попадали бы в разметку, пока редактор не заполнит
     * поля. Читается с городским оверрайдом (App\CityOverrides), как остальные
     * поля страницы.
     *
     * @return array{title: string, intro: string, aside: string, items: array<int, array{question: string, answer: string}>}
     */
    public function aboutFaqData(): array
    {
        $acf = static fn (string $key) => CityOverrides::value($key);

        $title = trim((string) $acf('about_faq_title')) ?: __('Вопрос-ответ', 'sage');
        $intro = trim((string) $acf('about_faq_intro')) ?: __('В этом разделе публикуем ответы на популярные вопросы.', 'sage');
        $aside = trim((string) $acf('about_faq_aside_text')) ?: __('Не нашли ответов на свой вопрос? Свяжитесь с нами по телефону, почте или в мессенджерах для консультации. Расскажем о вариантах лечения и подберём индивидуальные условия для сотрудничества.', 'sage');

        $items = [];

        foreach ((array) $acf('about_faq_items') as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => $question, 'answer' => $answer];
            }
        }

        if (! $items) {
            $items = [
                [
                    'question' => __('Какие подходы входят в вашу программу?', 'sage'),
                    'answer' => __('Медикаментозная поддержка, сессии с психологом/психотерапевтом, кодирование и реабилитационные модули. Подбираем всё индивидуально, применяем сертифицированные методы.', 'sage'),
                ],
                [
                    'question' => __('Что делать, если близкий отказывается лечиться?', 'sage'),
                    'answer' => __('Варианты — судебное решение о госпитализации или экстренная помощь, если есть опасность для жизни. Мы организуем консультацию, подготовим документы и юридически корректно оформим процесс.', 'sage'),
                ],
                [
                    'question' => __('Адрес клиники в Казани? Что входит в лечение и реабилитацию?', 'sage'),
                    'answer' => __('Центр расположен в Казани, открыт 24/7. Есть охраняемая парковка и комфортные палаты стационара. Сначала детокс, затем психокоррекционная работа и этап социальной адаптации. Реабилитация проходит в стационаре или амбулаторно; после выписки сопровождаем пациента.', 'sage'),
                ],
                [
                    'question' => __('Что получает пациент и на что может рассчитывать?', 'sage'),
                    'answer' => __('Полная анонимность, индивидуальная схема лечения и постреабилитационное сопровождение. Если в течение 1 года случится срыв, мы включаемся и работаем с рецидивом по гарантии.', 'sage'),
                ],
            ];
        }

        return ['title' => $title, 'intro' => $intro, 'aside' => $aside, 'items' => $items];
    }

    public function faqData(): array
    {
        $data = [
            'tag' => __('ВОПРОСЫ И ОТВЕТЫ', 'sage'),
            'title' => html_entity_decode(__('Частые вопросы о&nbsp;лечении зависимости', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'items' => [
                [
                    'question' => $this->cityReplace(__('Где находится клиника «Прометей» [city_pred]?', 'sage')),
                    'answer' => sprintf(
                        __('Клиника расположена по адресу: %1$s. Перед посещением рекомендуем предварительно записаться по телефону %2$s.', 'sage'),
                        $this->cityContact('address', self::DEFAULT_ADDRESS),
                        $this->cityContact('phone', self::DEFAULT_PHONE)
                    ),
                ],
                [
                    'question' => __('Можно ли положить человека в наркологию без его согласия?', 'sage'),
                    'answer' => __('По закону принудительная реабилитация возможна только по решению суда. Мы предлагаем альтернативу — мотивационную сессию с психологом, которая помогает человеку осознать проблему и сделать первый шаг к выздоровлению.', 'sage'),
                ],
                [
                    'question' => __('Как проходит лечение и реабилитация зависимости?', 'sage'),
                    'answer' => __('Сначала оказываем срочную наркологическую помощь: выводим токсины, восстанавливаем работу органов, прорабатываем причины зависимости. Затем переводим пациента в реабилитационный центр для закрепления результата.', 'sage'),
                ],
                [
                    'question' => __('Какой режим работы у клиники?', 'sage'),
                    'answer' => sprintf(
                        __('Мы работаем круглосуточно, без выходных. Выездная служба и стационар принимают 24/7, консультации специалистов — по предварительной записи. Телефон %s.', 'sage'),
                        $this->cityContact('phone', self::DEFAULT_PHONE)
                    ),
                ],
                [
                    'question' => __('Какие методы лечения использует центр?', 'sage'),
                    'answer' => __('Для каждого пациента составляется индивидуальная программа: медикаментозная помощь, психотерапия, программа «12 шагов», тренинги самоконтроля, гештальт- и арт-терапия, а также когнитивно-поведенческая терапия.', 'sage'),
                ],
                [
                    'question' => __('Предоставляете ли вы гарантии анонимности?', 'sage'),
                    'answer' => __('Да. Услуги предоставляются с соблюдением полной анонимности: мы не передаём сведения третьим лицам и не ставим пациента на учёт.', 'sage'),
                ],
            ],
            'aside' => [
                'icon' => 'headset',
                'title' => __('Остались вопросы?', 'sage'),
                'image' => '',
            ],
        ];

        if (! $this->frontAcf()) {
            return $data;
        }

        // Поля вкладки «Вопрос-ответ»: список вопросов — повторитель.
        $data['tag'] = Blocks::text('home_faq_tag', $data['tag']);
        $data['title'] = Blocks::text('home_faq_title', $data['title']);

        $items = Blocks::rows('home_faq_items');
        if ($items) {
            $data['items'] = array_map(static fn (array $row): array => [
                'question' => trim((string) ($row['question'] ?? '')),
                'answer' => trim((string) ($row['answer'] ?? '')),
            ], $items);
        }

        $data['aside']['icon'] = Blocks::text('home_faq_aside_icon', $data['aside']['icon']);
        $data['aside']['title'] = Blocks::text('home_faq_aside_title', $data['aside']['title']);
        $data['aside']['image'] = Blocks::imageUrl('home_faq_aside_image', $data['aside']['image']);

        return $data;
    }

    /**
     * Section 13 — latest blog posts. Renders the freshest published posts and an
     * empty state until anything is published.
     */
    public function insightsData(): array
    {
        $query = new \WP_Query([
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => 3,
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
        ]);

        $posts = [];

        foreach ($query->posts as $post) {
            $posts[] = $this->postCardPayload($post);
        }

        wp_reset_postdata();

        $data = [
            'tag' => __('БЛОГ', 'sage'),
            'title' => html_entity_decode(__('Полезные материалы о&nbsp;лечении и восстановлении', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'link_text' => __('Читать далее', 'sage'),
            'posts' => $posts,
            'empty_text' => __('Пока нет опубликованных статей.', 'sage'),
        ];

        if ($this->frontAcf()) {
            // Вкладка «Блог»: только шапка, список статей остаётся динамическим.
            $data['tag'] = Blocks::text('home_blog_tag', $data['tag']);
            $data['title'] = Blocks::text('home_blog_title', $data['title']);
        }

        return $data;
    }

    /**
     * Public URL of the blog archive.
     *
     * Reads the page set as «Страница записей»; falls back to /blog/ so the nav
     * link and the post breadcrumb still resolve when no posts page is set.
     */
    public function blogUrl(): string
    {
        $postsPage = (int) get_option('page_for_posts');

        return $postsPage ? (string) get_permalink($postsPage) : home_url('/blog/');
    }

    /**
     * Blog archive (/blog/) data for home.blade.php.
     *
     * Uses the main query instead of a second WP_Query: WordPress has already
     * run the posts-page query and paged it, so paginate_links() gets the real
     * page count and page 2+ cannot disagree with what is listed.
     */
    public function blogData(): array
    {
        global $wp_query;

        $posts = [];
        foreach ($wp_query->posts as $post) {
            $posts[] = $this->postCardPayload($post);
        }

        return [
            'title' => __('Наш блог', 'sage'),
            'breadcrumbs' => [
                ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
                ['label' => __('Блог', 'sage')],
            ],
            'link_text' => __('Читать далее', 'sage'),
            'posts' => $posts,
            'pagination' => $this->blogPagination((int) $wp_query->max_num_pages),
            'empty_text' => __('Пока нет опубликованных статей.', 'sage'),
        ];
    }

    /**
     * Build paginate_links() markup for the blog archive.
     *
     * Returns '' for a single page so the template can render the nav
     * unconditionally.
     */
    protected function blogPagination(int $totalPages): string
    {
        if ($totalPages < 2) {
            return '';
        }

        $links = paginate_links([
            'total' => $totalPages,
            'current' => max(1, (int) get_query_var('paged')),
            'mid_size' => 1,
            'prev_text' => __('Назад', 'sage'),
            'next_text' => __('Вперёд', 'sage'),
            'type' => 'array',
        ]);

        return is_array($links) ? implode('', $links) : '';
    }

    /**
     * Normalise one post into the shape components/post-card.blade.php expects.
     *
     * Shared by insightsData() (homepage) and blogData() (archive) so the same
     * card cannot render differently depending on which list it is in.
     */
    protected function postCardPayload(\WP_Post $post): array
    {
        $terms = get_the_terms($post, 'category');
        $thumbnail = get_the_post_thumbnail_url($post, 'large');

        return [
            'title' => get_the_title($post),
            'url' => get_permalink($post),
            'image' => $thumbnail,
            'date' => get_the_date('d.m.Y', $post),
            'category' => $terms && ! is_wp_error($terms) ? $terms[0]->name : '',
            'excerpt' => wp_trim_words(get_the_excerpt($post), 18, '…'),
        ];
    }

    /**
     * Canonical list of the clinic services.
     *
     * Single source of truth shared by the service sidebar, the /uslugi/
     * archive and (later) the footer links. Slugs match the `service` CPT
     * post names, so `/uslugi/<slug>/` is the public URL of each page.
     *
     * @return array<int, array{slug: string, title: string, description: string, icon: string}>
     */
    public function servicesList(): array
    {
        $posts = get_posts([
            'post_type' => 'service',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
            'no_found_rows' => true,
        ]);

        return array_map(static function ($post): array {
            $id = (int) $post->ID;
            $icon = trim((string) get_post_meta($id, 'service_icon', true));

            $imageId = (int) get_post_meta($id, 'service_intro_image', true);
            $imageUrl = $imageId ? (string) wp_get_attachment_image_url($imageId, 'large') : '';

            if ($imageUrl === '') {
                $imageUrl = (string) get_the_post_thumbnail_url($post, 'large');
            }

            return [
                'id' => $id,
                'slug' => (string) $post->post_name,
                'title' => get_the_title($post),
                'description' => trim((string) $post->post_excerpt),
                'icon' => $icon !== '' ? $icon : 'medical-detox',
                'image' => $imageUrl,
            ];
        }, $posts);
    }

    /**
     * Service detail page data, keyed by the service slug.
     *
     * Only `lechenie-dvoynogo-diagnoza` is ported. Every other slug falls back to
     * an empty `[]` — a page with the hero, the contact bar and the CTA band only.
     * There is deliberately NO fallback to another service's copy: that blanket
     * fallback is exactly what used to make all five pages read as the
     * dual-diagnosis page.
     *
     * Every block is rendered by single-service.blade.php and hides itself when its
     * key is blank (key absent, `[]`, or `''`). To prune a block for a service, just
     * empty its key — nobody has to edit Blade or comment anything out.
     *
     * PER-SERVICE keys (fill per slug):
     *   intro   ['title'?, 'image', 'image_alt', 'content' => HTML, 'link' => ['text', 'url']?]
     *   process ['tag', 'title', 'text', 'duration'?, 'price_note'?,
     *            'items' => [['number', 'title', 'description'], ...]]
     *   faq     ['tag', 'title', 'items' => [['question', 'answer'], ...]]
     *
     * `intro.content` is HTML, not a paragraph array: the body of the block is
     * a single wysiwyg field (`service_intro_content`), so the fallback below
     * carries the same `<p>`/`<ul>` markup the editor would produce.
     * `intro.title` is optional — the fallback for `lechenie-dvoynogo-diagnoza`
     * deliberately has none, and the block then renders exactly as it did before
     * the field existed.
     *
     * These three are the only keys the hardcoded fallback still carries: they
     * are what the four non-ACF fallback services render. The dead per-service
     * keys (`indications`, `support`, `empower`, `family`, `pricing`, `seo`) and
     * the site-wide `serviceShared()` set (`first_call`, `anonymity`, `trust`)
     * were removed together with the partials that were their only consumers.
     *
     * When no slug is passed, the current post name is used, so the section
     * partials can call `$serviceData()` without threading the slug through.
     */
    public function serviceData(?string $slug = null): array
    {
        $postId = is_singular('service') ? (int) get_queried_object_id() : 0;

        if (empty($slug)) {
            $slug = get_post_field('post_name', get_queried_object_id()) ?: 'lechenie-dvoynogo-diagnoza';
        }

        $list = $this->servicesList();

        $current = null;
        foreach ($list as $service) {
            if ($service['slug'] === $slug) {
                $current = $service;
                break;
            }
        }

        $current = $current ?? ($list[0] ?? ['slug' => $slug, 'title' => '', 'description' => '', 'icon' => 'medical-detox']);

        $services = [
            'lechenie-dvoynogo-diagnoza' => [
                'intro' => [
                    // ponytail: stand-in photo — the reference `service-featured-image.jpg`
                    // has no local equivalent and needs real clinic photography.
                    'image' => '',
                    'image_alt' => __('Приём пациента в центре реабилитации «Прометей»', 'sage'),
                    // Тот же HTML, что выдал бы визуальный редактор: два абзаца
                    // (см. `content` выше — поле стало одним wysiwyg).
                    'content' => '<p>'.__('Преодоление зависимости — это не универсальный путь, одинаковый для всех. У одних зависимость формируется на фоне хронической боли, у других — на фоне тревоги, депрессии или посттравматического расстройства. Поэтому лечение двойного диагноза начинается не с назначения препаратов, а с внимательной диагностики: мы ищем первопричину, а не только следствие.', 'sage').'</p>'
                        .'<p>'.__('В нашей клинике мы лечим человека, а не только зависимость. Психиатр-нарколог, психотерапевт и клинический психолог работают вместе: подбирают медикаментозную поддержку, снимают тревогу и стабилизируют состояние, а затем помогают восстановить сон, отношения и способность справляться со стрессом без веществ.', 'sage').'</p>',
                ],
                // «Как проходит лечение» — медицинские этапы и сроки. Аудитория: обе
                // (срочный хочет знать, что будет делать врач; вдумчивый — сколько это
                // займёт и как совместить с работой).
                'process' => [
                    'tag' => __('КАК ПРОХОДИТ ЛЕЧЕНИЕ', 'sage'),
                    'title' => __('Как проходит лечение', 'sage'),
                    'text' => __('Устойчивый результат складывается из точной диагностики, последовательного лечения и атмосферы, в которой человеку не приходится защищаться.', 'sage'),
                    'duration' => __('Сроки подбираются индивидуально: детоксикация занимает от 1 до 5 суток, полная программа — чаще всего от 1 до 3 месяцев', 'sage'),
                    'price_note' => __('Точную стоимость врач называет до начала лечения — без скрытых платежей.', 'sage'),
                    'items' => [
                        [
                            'number' => '01',
                            'title' => __('Диагностика и план', 'sage'),
                            'description' => __('Психиатр-нарколог и психотерапевт оценивают состояние, ищут первопричину и составляют персональную программу.', 'sage'),
                        ],
                        [
                            'number' => '02',
                            'title' => __('Стабилизация состояния', 'sage'),
                            'description' => __('Снимаем интоксикацию и абстиненцию, подбираем медикаментозную поддержку и нормализуем сон.', 'sage'),
                        ],
                        [
                            'number' => '03',
                            'title' => __('Терапия и восстановление', 'sage'),
                            'description' => __('Работаем с тягой, тревогой и отношениями, возвращаем способность справляться со стрессом без веществ.', 'sage'),
                        ],
                    ],
                ],
                'faq' => [
                    'tag' => __('ВОПРОСЫ И ОТВЕТЫ', 'sage'),
                    'title' => __('Что важно знать о&nbsp;лечении двойного диагноза', 'sage'),
                    'items' => [
                        [
                            'question' => __('Какие виды зависимости вы лечите?', 'sage'),
                            'answer' => __('Мы работаем с алкогольной зависимостью, зависимостью от опиоидов, стимуляторов, каннабиноидов и других психоактивных веществ, а также с сочетанными состояниями — когда зависимость сопровождается тревогой, депрессией или последствиями психотравмы. Точный план подбирается после диагностики, а не по одному названию вещества.', 'sage'),
                        ],
                        [
                            'question' => __('Сколько длится типичная программа лечения?', 'sage'),
                            'answer' => __('Срок зависит от стажа употребления, состояния здоровья и сопутствующих диагнозов. Детоксикация обычно занимает от одного до пяти суток, а полная программа с психотерапией и реабилитацией подбирается индивидуально — чаще всего это от одного до трёх месяцев. После выписки мы продолжаем сопровождение.', 'sage'),
                        ],
                        [
                            'question' => __('Как понять, что мне нужна помощь?', 'sage'),
                            'answer' => __('Поводом обратиться может стать не только тяжёлое состояние. Если попытки сократить употребление не удаются, появляется раздражительность и бессонница без вещества, страдают работа, здоровье и отношения — это уже достаточные основания для разговора со специалистом. Консультация анонимна и ни к чему не обязывает: вы можете просто обсудить ситуацию и понять возможные варианты.', 'sage'),
                        ],
                        [
                            'question' => __('Какие программы вы предлагаете?', 'sage'),
                            'answer' => __('Мы предлагаем детоксикацию и капельницы, реабилитацию в круглосуточном стационаре, лечение двойного диагноза, индивидуальную и групповую психотерапию, а также программы холистической поддержки и сопровождения после выписки. Программа собирается из этих направлений под конкретную ситуацию, а не назначается всем одинаково.', 'sage'),
                        ],
                    ],
                ],
            ],
        ];

        // Содержимое страницы услуги читается из ACF. Если полей нет (услуги,
        // заведённые вручную и не переведённые на ACF), берём прежний
        // hardcoded-набор — так остальные услуги продолжают работать как раньше,
        // а блоки без данных сами себя скрывают.
        $page = $this->serviceAcfData($postId);

        if (empty($page)) {
            $page = $services[$slug] ?? [];
        }

        // `hero` собирается отдельно: его breadcrumb — общий для всех услуг.
        $hero = $page['hero'] ?? [];
        unset($page['hero']);

        return array_merge($page, [
            'slug' => $current['slug'],
            'title' => $current['title'],
            'hero' => array_merge([
                'breadcrumb' => [
                    ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
                    ['label' => __('Услуги', 'sage'), 'url' => home_url('/uslugi/')],
                ],
            ], $hero),
        ]);
    }

    /**
     * Содержимое страницы услуги из ACF-полей.
     *
     * Читает значения полей группы «Содержимое услуги» (см. app/Fields/
     * service-fields.php) и приводит их к той же форме массива, которую уже
     * ожидают Blade-партиалы. Возвращает `[]`, если у поста нет ни одного
     * заполненного поля, — тогда serviceData() берёт прежний hardcoded-набор.
     *
     * Повторяющиеся блоки хранятся кастомным полем `prometey_repeater` как
     * массив строк; изображения — attachment ID (родное ACF Image поле), здесь
     * они превращаются в URL.
     */
    protected function serviceAcfData(int $postId): array
    {
        if (! $postId || ! function_exists('get_field')) {
            return [];
        }

        $data = [];

        // ---- Hero ----------------------------------------------------------
        $heroTitle = $this->acfText('service_hero_title', $postId);
        $heroLead = $this->acfText('service_hero_lead', $postId);
        $heroPrice = $this->acfText('service_hero_price', $postId);
        $heroImage = $this->acfImageUrl('service_hero_image', $postId);
        // `srcset` строится из того же поля: на DPR 2 браузер возьмёт размер
        // крупнее вместо растянутого «large».
        $heroImageSrcset = $this->attachmentSrcset(CityOverrides::value('service_hero_image', $postId));
        $heroOdds = [];
        foreach ($this->acfRows('service_hero_odds', $postId) as $row) {
            $number = trim((string) ($row['number'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            if ($number !== '' || $text !== '') {
                $heroOdds[] = ['number' => $number, 'text' => $text];
            }
        }

        if ($heroTitle || $heroLead || $heroPrice || $heroImage || $heroOdds) {
            $data['hero'] = [
                'title' => $heroTitle,
                'lead' => $heroLead,
                'price' => $heroPrice,
                'image' => $heroImage,
                'image_srcset' => $heroImageSrcset,
                'odds' => $heroOdds,
            ];
        }

        // ---- Intro (бывший layout `odds`) ----------------------------------
        // Необязательный заголовок блока. Он не участвует в проверке «есть ли
        // что показывать»: заголовок без текста и фото дал бы висящую шапку,
        // поэтому блок по-прежнему открывают только image/content/link.
        $introTitle = $this->acfText('service_intro_title', $postId);
        $introImage = $this->acfImageUrl('service_intro_image', $postId);
        // Текст вступления — одно поле wysiwyg: абзацы, подводка и список
        // выходят из редактора готовой разметкой. Раньше это были три поля
        // (абзацы, подводка, повторитель чек-листа), а шаблон собирал из них
        // отдельные плашки; теперь состав текста задаёт редактор.
        $introContent = $this->acfHtml('service_intro_content', $postId);
        $introLinkText = $this->acfText('service_intro_link_text', $postId);
        $introLinkUrl = $this->normalizeServiceUrl($this->acfText('service_intro_link_url', $postId));

        if ($introImage || $introContent || $introLinkText) {
            $data['intro'] = [
                'title' => $introTitle,
                'image' => $introImage,
                'image_alt' => $this->acfText('service_intro_image_alt', $postId),
                'content' => $introContent,
                'link' => ($introLinkText && $introLinkUrl) ? ['text' => $introLinkText, 'url' => $introLinkUrl] : [],
            ];
        }

        // ---- Offers (`services_manual`) ------------------------------------
        $offerItems = [];
        foreach ($this->acfRows('service_offers_items', $postId) as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $offerItems[] = [
                'title' => $title,
                'price' => trim((string) ($row['price'] ?? '')),
                'image' => $this->attachmentUrl($row['image'] ?? 0),
                'url' => $this->normalizeServiceUrl((string) ($row['url'] ?? '')),
            ];
        }
        if ($offerItems) {
            $data['offers'] = [
                'tag' => $this->acfText('service_offers_tag', $postId),
                'title' => $this->acfText('service_offers_title', $postId),
                'description' => $this->acfText('service_offers_description', $postId),
                'button' => [
                    'text' => $this->acfText('service_offers_button_text', $postId),
                    'url' => $this->normalizeServiceUrl($this->acfText('service_offers_button_url', $postId)),
                ],
                'items' => $offerItems,
            ];
        }

        // ---- Process (бывший layout `steps`) ------------------------------
        $processItems = [];
        foreach ($this->acfRows('service_process_items', $postId) as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $processItems[] = [
                'number' => trim((string) ($row['number'] ?? '')),
                'title' => $title,
                'description' => trim((string) ($row['description'] ?? '')),
                'image' => $this->attachmentUrl($row['image'] ?? 0),
            ];
        }
        $processTitle = $this->acfText('service_process_title', $postId);
        if ($processItems || $processTitle) {
            $data['process'] = [
                'tag' => $this->acfText('service_process_tag', $postId),
                'title' => $processTitle,
                'text' => $this->acfText('service_process_text', $postId),
                'items' => $processItems,
            ];
        }

        // ---- Appointment (бывший layout `form`) ----------------------------
        $appointmentTitle = $this->acfText('service_appointment_title', $postId);
        $appointmentDescription = $this->acfText('service_appointment_description', $postId);
        $appointmentButtonText = $this->acfText('service_appointment_button_text', $postId);
        $appointmentImage = $this->acfImageUrl('service_appointment_image', $postId);
        if ($appointmentTitle || $appointmentDescription || $appointmentImage) {
            $defaults = $this->appointmentData();
            $data['appointment'] = array_merge($defaults, array_filter([
                'title' => $appointmentTitle,
                'description' => $appointmentDescription,
                'button_text' => $appointmentButtonText,
                'image' => $appointmentImage,
            ]));
        }

        // ---- Tariffs -------------------------------------------------------
        $tariffItems = [];
        foreach ($this->acfRows('service_tariffs_items', $postId) as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $tariffItems[] = [
                'title' => $title,
                'title_url' => $this->normalizeServiceUrl((string) ($row['title_url'] ?? '')),
                'price' => trim((string) ($row['price'] ?? '')),
                'subtitle' => trim((string) ($row['subtitle'] ?? '')),
                'features' => $this->splitLines((string) ($row['features'] ?? '')),
                'button_text' => trim((string) ($row['button_text'] ?? '')),
                'button_url' => $this->normalizeServiceUrl((string) ($row['button_url'] ?? '')),
            ];
        }
        if ($tariffItems) {
            $data['tariffs'] = [
                'tag' => $this->acfText('service_tariffs_tag', $postId),
                'title' => $this->acfText('service_tariffs_title', $postId),
                'items' => $tariffItems,
            ];
        }

        // ---- Gallery -------------------------------------------------------
        $galleryItems = [];
        foreach ($this->acfRows('service_gallery_items', $postId) as $row) {
            // Миниатюра слайдера — `large`, а лайтбокс открывает сам исходник:
            // PhotoSwipe нужен именно полноразмерный файл вместе с его
            // собственными пикселями (см. attachmentImage()).
            $thumb = $this->attachmentImage($row['image'] ?? 0, 'large');
            if (! $thumb['url']) {
                continue;
            }

            $full = $this->attachmentImage($row['image'] ?? 0, 'full');

            $galleryItems[] = [
                'image' => $thumb['url'],
                'srcset' => $this->attachmentSrcset($row['image'] ?? 0),
                'full' => $full['url'] ?: $thumb['url'],
                'width' => $full['width'] ?: $thumb['width'],
                'height' => $full['height'] ?: $thumb['height'],
                'alt' => trim((string) ($row['alt'] ?? '')),
            ];
        }
        if ($galleryItems) {
            $data['gallery'] = [
                'tag' => $this->acfText('service_gallery_tag', $postId),
                'title' => $this->acfText('service_gallery_title', $postId),
                'items' => $galleryItems,
                // Кнопка «Смотреть всю галерею» ведёт на общую страницу — она
                // не относится к конкретной услуге, поэтому берётся из общего
                // galleryData(), а не дублируется в ACF.
                'button' => $this->galleryData()['button'],
            ];
        }

        // ---- Reviews (testimonials) ----------------------------------------
        $reviewItems = [];
        foreach ($this->acfRows('service_reviews_items', $postId) as $row) {
            $quote = trim((string) ($row['quote'] ?? ''));
            if ($quote === '') {
                continue;
            }
            $reviewItems[] = [
                'quote' => $quote,
                'author' => trim((string) ($row['author'] ?? '')),
                'date' => trim((string) ($row['date'] ?? '')),
                'avatar' => $this->attachmentUrl($row['avatar'] ?? 0),
            ];
        }
        if ($reviewItems) {
            $data['testimonials'] = [
                'tag' => $this->acfText('service_reviews_tag', $postId),
                'title' => $this->acfText('service_reviews_title', $postId),
                'items' => $reviewItems,
            ];
        }

        // ---- Team (employees_list) -----------------------------------------
        $members = [];
        foreach ($this->acfRows('service_team_items', $postId) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $members[] = [
                'name' => $name,
                'role' => trim((string) ($row['role'] ?? '')),
                'photo' => $this->attachmentUrl($row['photo'] ?? 0),
                'url' => $this->normalizeServiceUrl((string) ($row['url'] ?? '')),
                'experience' => (int) ($row['experience'] ?? 0),
                'specializations' => $this->splitCommaList((string) ($row['specializations'] ?? '')),
            ];
        }
        $defaults = $this->teamData();
        $serviceTeamTag = $this->acfText('service_team_tag', $postId);
        $serviceTeamTitle = $this->acfText('service_team_title', $postId);
        $serviceTeamText = $this->acfText('service_team_text', $postId);

        $data['team'] = [
            'tag' => $serviceTeamTag !== '' ? $serviceTeamTag : $defaults['tag'],
            'title' => $serviceTeamTitle !== '' ? $serviceTeamTitle : $defaults['title'],
            'text' => $serviceTeamText !== '' ? $serviceTeamText : $defaults['text'],
            'button' => $defaults['button'],
            'members' => $members ?: $defaults['members'],
        ];

        // ---- FAQ -----------------------------------------------------------
        $faqItems = [];
        foreach ($this->acfRows('service_faq_items', $postId) as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            if ($question === '') {
                continue;
            }
            $faqItems[] = [
                'question' => $question,
                'answer' => trim((string) ($row['answer'] ?? '')),
            ];
        }
        if ($faqItems) {
            $data['faq'] = [
                'tag' => $this->acfText('service_faq_tag', $postId),
                'title' => $this->acfText('service_faq_title', $postId),
                'items' => $faqItems,
            ];
        }

        // ---- SEO-текст (перед финальным баннером) ---------------------------
        // У блока нет hardcoded-фолбэка, в отличие от intro/process/faq: текст
        // живёт только в ACF, и пустое значение просто прячет блок целиком.
        $seoContent = $this->acfHtml('service_seo_content', $postId);
        if ($seoContent) {
            $data['seo'] = [
                'title' => $this->acfText('service_seo_title', $postId),
                'content' => $seoContent,
            ];
        }

        // ---- Closing banner (cta-band) -------------------------------------
        $bannerTitle = $this->acfText('service_banner_title', $postId);
        $bannerText = $this->acfText('service_banner_text', $postId);
        $bannerButtonText = $this->acfText('service_banner_button_text', $postId);
        $bannerButtonUrl = $this->normalizeServiceUrl($this->acfText('service_banner_button_url', $postId));
        $bannerImage = $this->acfImageUrl('service_banner_image', $postId);
        if ($bannerTitle || $bannerText || $bannerButtonText || $bannerImage) {
            $data['banner'] = [
                'title' => $bannerTitle,
                'text' => $bannerText,
                'button_text' => $bannerButtonText,
                'button_url' => $bannerButtonUrl,
                'image' => $bannerImage,
            ];
        }

        return $data;
    }

    /**
     * Скалярное ACF-значение строкой.
     *
     * Читается через App\CityOverrides: если у текущего города есть свой
     * оверрайд поля (суффикс `__city_ID`), он выигрывает у базового значения
     * услуги. Так работают все четыре хелпера ниже.
     */
    protected function acfText(string $name, int $postId): string
    {
        $value = CityOverrides::value($name, $postId);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Строки ACF-повторителя.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function acfRows(string $name, int $postId): array
    {
        $value = CityOverrides::value($name, $postId);

        return is_array($value) ? array_values($value) : [];
    }

    /**
     * ID статической главной — только на самом запросе главной.
     *
     * Секции главной рендерятся исключительно на главной, поэтому и читать их
     * поля осмысленно только здесь; на любой другой странице вернётся 0, и
     * getters отдадут hardcoded-массивы. `is_home()` отсекает экран записей:
     * он тоже `is_front_page()`, но полей там нет.
     *
     * Сам ID больше не используется для чтения полей — значения по цепочке
     * «город → главная → hardcoded» достаёт App\Blocks (главную он находит как
     * текущую страницу запроса). Метод остался гейтом «мы на главной», чтобы
     * не трогать ACF на остальных страницах.
     */
    protected function frontPageId(): int
    {
        if (! is_front_page() || is_home()) {
            return 0;
        }

        return (int) get_option('page_on_front');
    }

    /**
     * Доступны ли поля главной на текущем запросе.
     */
    protected function frontAcf(): bool
    {
        return $this->frontPageId() > 0 && function_exists('get_field');
    }

    /**
     * Значение ACF-поля `wysiwyg` как HTML.
     *
     * Повторно форматировать нечего: `get_field()` для wysiwyg сам прогоняет
     * значение через фильтр `acf_the_content` (wpautop, wptexturize,
     * convert_smilies, do_shortcode) — тот же набор, что висит на `the_content`
     * у записи. Возвращаем его как есть; санитайзит шаблон, на выходе.
     *
     * Пустым считается не только пустая строка: TinyMCE сохраняет «пусто» как
     * `<p>&nbsp;</p>`, и такой же абзац остаётся после очистки поля в редакторе.
     * Если отдать его в шаблон, блок отрисует пустую разметку вместо того,
     * чтобы скрыться, поэтому значение приводится к ''.
     */
    protected function acfHtml(string $name, int $postId): string
    {
        $value = CityOverrides::value($name, $postId);

        if (! is_scalar($value)) {
            return '';
        }

        $html = trim((string) $value);

        $text = str_replace(["\u{00A0}", '&nbsp;'], ' ', wp_strip_all_tags($html));

        return trim($text) === '' ? '' : $html;
    }

    /**
     * URL изображения из ACF Image поля (там хранится attachment ID).
     */
    protected function acfImageUrl(string $name, int $postId): string
    {
        return $this->attachmentUrl(CityOverrides::value($name, $postId), 'large');
    }

    /**
     * URL вложения по ID. Принимает и массив ACF (`['ID' => 12]`), и число.
     */
    protected function attachmentUrl($value, string $size = 'large'): string
    {
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['id'] ?? 0;
        }

        $id = (int) $value;

        if (! $id) {
            return '';
        }

        $url = wp_get_attachment_image_url($id, $size);

        return $url ?: '';
    }

    /**
     * `srcset` вложения: набор размеров, которые WordPress уже нарезал.
     *
     * Нужен там, где картинка занимает заметную часть экрана (герой, галерея,
     * карточки): без `srcset`/`sizes` браузер на DPR 2 либо мылит картинку,
     * либо качает один и тот же «large» и на телефоне, и на десктопе.
     * Принимает ID, числовую строку или массив ACF (`['ID' => 12]`).
     */
    protected function attachmentSrcset($value, string $size = 'full'): string
    {
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['id'] ?? 0;
        }

        $id = (int) $value;

        if (! $id) {
            return '';
        }

        $srcset = wp_get_attachment_image_srcset($id, $size);

        return $srcset ?: '';
    }

    /**
     * Вложение в виде полного набора для лайтбокса: URL + собственные размеры.
     *
     * Возвращает те же данные, что и `attachmentUrl()`, плюс ширину и высоту
     * исходника. Они нужны PhotoSwipe как контракт `data-pswp-width` /
     * `data-pswp-height`: без них библиотека не знает пропорций кадра и
     * раскрывает его в схлопнутом виде.
     *
     * @return array{url: string, width: int, height: int}
     */
    protected function attachmentImage($value, string $size = 'large'): array
    {
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['id'] ?? 0;
        }

        $id = (int) $value;

        if (! $id) {
            return ['url' => '', 'width' => 0, 'height' => 0];
        }

        $src = wp_get_attachment_image_src($id, $size);

        if (! $src) {
            return ['url' => '', 'width' => 0, 'height' => 0];
        }

        return ['url' => (string) $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2]];
    }

    /**
     * Текст построчно (для списков «по одному пункту в строке»).
     *
     * @return array<int, string>
     */
    protected function splitLines(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }

    /**
     * Строка «а, б, в» в массив.
     *
     * @return array<int, string>
     */
    protected function splitCommaList(string $text): array
    {
        $parts = explode(',', $text);

        return array_values(array_filter(array_map('trim', $parts), fn ($part) => $part !== ''));
    }

    /**
     * Приводит ссылку из ACF к рабочему виду: относительный путь прогоняем через
     * home_url(), якоря и внешние URL оставляем как есть.
     */
    protected function normalizeServiceUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        if (preg_match('~^(https?:|mailto:|tel:|#)~i', $url)) {
            return $url;
        }

        return home_url('/'.ltrim($url, '/'));
    }

    /**
     * Contacts page (`/kontakty/`) data.
     *
     * Reuses contactBar() and footerData() so the page cannot drift from the
     * quick-contact bar and the footer. Карточка «Горячая линия» (почта)
     * намеренно не выводится — по просьбе заказчика в блоке три карточки,
     * а почта остаётся в контактной строке и подвале.
     *
     * Ключ Яндекс.Карт живёт в настройках темы («Настройки темы → Глобальные»),
     * а не в Blade-шаблоне и не в `.env`: файла `.env` на сервере нет, и ключ
     * оставался пустым — карта не инициализировалась. Переменная окружения
     * оставлена запасным вариантом для локальной разработки. Пустой ключ
     * безопасен: шаблон отдаёт адрес и ссылку «Открыть в Яндекс Картах».
     *
     * Адрес, телефон, почта, часы и координаты идут по цепочке
     * страница → город → глобально → Казань: городской уровень — это прежние
     * мета-поля города, а страница и глобальный блок добавлены сверху. Тексты
     * шапки, заголовки карточек и подписи карты читаются той же цепочкой.
     */
    public function contactsData(): array
    {
        $contactBar = $this->contactBar();
        $footer = $this->footerData();
        $address = $contactBar['location']['address'];

        // Координаты идут по той же цепочке, что и остальные контакты:
        // страница → существующая мета города → глобальный блок → Казань.
        $lat = $this->cityContact('lat', self::DEFAULT_LAT);
        $lng = $this->cityContact('lng', self::DEFAULT_LNG);

        $zoom = (int) Blocks::text('block_contacts_map_zoom', '16');

        // Yandex Maps expects `lon,lat` (note the order) for both `ll` and `pt`.
        $point = rawurlencode("{$lng},{$lat}");

        return [
            'intro' => [
                'tag' => Blocks::text('block_contacts_intro_tag', __('СВЯЖИТЕСЬ С НАМИ', 'sage')),
                'title' => Blocks::text('block_contacts_intro_title', html_entity_decode(__('Контактная информация', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'text' => Blocks::text('block_contacts_intro_text', __('Мы работаем круглосуточно и без выходных. Позвоните или напишите в Telegram — дежурный врач ответит на вопросы, подберёт программу и поможет сделать первый шаг. Анонимно и без осуждения.', 'sage')),
            ],
            'blocks' => [
                [
                    'icon' => 'phone',
                    'title' => Blocks::text('block_contacts_card_phone_title', __('Телефон', 'sage')),
                    'lines' => [
                        [
                            'text' => $contactBar['contact']['phone']['value'],
                            'url' => $contactBar['contact']['phone']['url'],
                        ],
                    ],
                ],
                // Карточка «Горячая линия» (почта) убрана по просьбе заказчика:
                // в блоке остаются ровно три карточки — телефон, адрес и режим
                // работы. Почта при этом никуда не делась — она живёт в
                // contactBar()/подвале, поэтому её ссылку здесь только перестали
                // выводить, а не удаляют из данных. Поле
                // block_contacts_card_hotline_title остаётся зарегистрированным
                // (ACF-контент не трогаем) и сейчас просто не используется.
                [
                    'icon' => 'map-pin',
                    'title' => Blocks::text('block_contacts_card_address_title', __('Адрес', 'sage')),
                    'lines' => [
                        ['text' => $address],
                    ],
                ],
                [
                    'icon' => 'clock',
                    'title' => Blocks::text('block_contacts_card_hours_title', __('Режим работы', 'sage')),
                    'lines' => array_map(
                        static fn (string $line) => ['text' => $line],
                        $this->hoursLines($contactBar['hours'])
                    ),
                ],
            ],
            'socials_title' => Blocks::text('block_contacts_socials_title', __('Мы в соцсетях:', 'sage')),
            'socials' => $footer['socials'],
            'map' => [
                'key' => trim((string) (get_option('prometey_yandex_maps_key') ?: env('YANDEX_MAPS_API_KEY', ''))),
                'lat' => $lat,
                'lng' => $lng,
                'zoom' => $zoom > 0 ? $zoom : 16,
                'title' => Blocks::text('block_contacts_map_title', __('Центр реабилитации зависимых «Прометей»', 'sage')),
                'address' => $address,
                'url' => "https://yandex.ru/maps/?ll={$point}&z=16&pt={$point}",
            ],
        ];
    }
}
