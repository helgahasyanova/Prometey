<?php

namespace App;

use App\View\Composers\App as AppComposer;

/**
 * Schema.org (JSON-LD) для клиники — порт подхода из проекта narcology.
 *
 * Весь граф собирается в один `@graph` и печатается в `<head>` (см.
 * layouts/app.blade.php): одна сущность на `@id`, никаких дублей. SEO-плагина
 * на сайте нет (ни Yoast, ни Rank Math), поэтому вывод самодостаточный —
 * как fallback-ветка narcology.
 *
 * Что НЕ дублируется: крошки (`BreadcrumbList` уже печатает x-page-hero) и
 * навигация (`SiteNavigationElement` — из шапки). Отзывы клиники о себе самой
 * в разметку не отдаются по той же причине, что и в narcology: Google не
 * показывает звёзды для self-serving review/AggregateRating у Organization,
 * а Search Console ругается на такой вложенный объект.
 *
 * Как и в narcology, сущности берутся из данных, которые уже есть в теме:
 * контакты и координаты — из композера (City/Blocks-цепочка с откатом на
 * Казань), услуги — из serviceData(), врачи — из teamData(), цены — из
 * pricesData(). Отдельного источника правды не заводится.
 */
class Schema
{
    public function __construct(protected AppComposer $app)
    {
    }

    /**
     * Готовый `<script type="application/ld+json">` для текущего запроса.
     */
    public function script(): string
    {
        $graph = array_values(array_filter($this->graph(), static fn ($node) => is_array($node) && $node !== []));

        if ($graph === []) {
            return '';
        }

        return '<script type="application/ld+json">'.json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ).'</script>';
    }

    /**
     * Набор узлов для текущей страницы.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function graph(): array
    {
        $nodes = [
            $this->websiteNode(),
            $this->webpageNode(),
            $this->organizationNode(),
        ];

        if (is_singular('service')) {
            $service = $this->serviceNode();

            if ($service !== []) {
                $offers = $this->offerCatalogNode();

                if ($offers !== []) {
                    $service['offers'] = $offers;
                }

                $nodes[] = $service;
            }

            $nodes[] = $this->procedureNode();
            $nodes[] = $this->roadmapNode();
            $nodes[] = $this->faqNode('service');
        } elseif (is_front_page()) {
            $nodes[] = $this->faqNode('home');
        } elseif (is_page('about')) {
            $nodes[] = $this->faqNode('about');
        }

        if (is_singular(\App\Doctors::POST_TYPE)) {
            $nodes[] = $this->physicianNode();
        } elseif (is_singular('post')) {
            $nodes[] = $this->articleNode();
        }

        if (is_post_type_archive('service')) {
            $nodes[] = $this->servicesListNode();
        }

        if (is_page(\App\Doctors::STAFF_SLUG)) {
            $nodes[] = $this->doctorsListNode();
        }

        return array_values(array_filter($nodes, static fn ($node) => is_array($node) && $node !== []));
    }

    // ---- Узлы ---------------------------------------------------------------

    /**
     * Клиника: MedicalClinic (@id #organization) — адрес, телефон, почта,
     * часы, координаты, соцсети. Контакты и координаты идут той же цепочкой,
     * что и на странице контактов (композер), поэтому разметка не разъезжается
     * с видимым контактами.
     */
    protected function organizationNode(): array
    {
        $bar = $this->app->contactBar();
        $contacts = $this->app->contactsData();

        $node = $this->clean([
            '@type' => 'MedicalClinic',
            '@id' => $this->siteUrl().'/#organization',
            'url' => $this->siteUrl().'/',
            'name' => $this->app->siteName(),
            'telephone' => $bar['contact']['phone']['value'] ?? '',
            'email' => $bar['contact']['hotline']['value'] ?? '',
            'address' => $this->addressNode((string) ($bar['location']['address'] ?? '')),
            'openingHoursSpecification' => $this->openingHours((string) ($bar['hours']['schedule'] ?? '')),
            'areaServed' => ['@type' => 'City', 'name' => City::im()],
            'medicalSpecialty' => ['Psychiatric'],
            'priceRange' => $this->priceRange(),
        ]);

        $lat = (float) ($contacts['map']['lat'] ?? 0);
        $lng = (float) ($contacts['map']['lng'] ?? 0);

        if ($lat !== 0.0 && $lng !== 0.0) {
            $node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng];
        }

        $logo = $this->app->siteLogo();

        if ($logo !== '') {
            $node['logo'] = ['@type' => 'ImageObject', 'url' => $logo];
            $node['image'] = $logo;
        }

        $sameAs = array_values(array_filter(array_map(
            static fn ($social) => trim((string) ($social['url'] ?? '')),
            $contacts['socials'] ?? []
        )));

        if ($sameAs !== []) {
            $node['sameAs'] = $sameAs;
        }

        return $this->clean($node);
    }

    protected function websiteNode(): array
    {
        return $this->clean([
            '@type' => 'WebSite',
            '@id' => $this->siteUrl().'/#website',
            'url' => $this->siteUrl().'/',
            'name' => $this->app->siteName(),
            'inLanguage' => 'ru-RU',
        ]);
    }

    /**
     * Страница: MedicalWebPage на услугах и профилях врачей, иначе WebPage.
     */
    protected function webpageNode(): array
    {
        $isPhysician = is_singular(\App\Doctors::POST_TYPE);
        $isMedical = is_singular('service') || $isPhysician;

        $node = [
            '@type' => $isMedical ? 'MedicalWebPage' : 'WebPage',
            '@id' => $this->pageUrl(),
            'url' => $this->pageUrl(),
            'name' => $this->pageTitle(),
            'isPartOf' => ['@id' => $this->siteUrl().'/#website'],
            'inLanguage' => 'ru-RU',
        ];

        if (is_singular('service')) {
            $node['mainEntity'] = ['@id' => $this->pageUrl().'#service'];
        } elseif ($isPhysician) {
            $node['mainEntity'] = ['@id' => $this->pageUrl().'#physician'];
        }

        return $this->clean($node);
    }

    /**
     * Услуга: Service (@id #service).
     */
    protected function serviceNode(): array
    {
        $service = $this->app->serviceData();
        $name = trim((string) ($service['title'] ?? ''));

        if ($name === '') {
            return [];
        }

        return $this->clean([
            '@type' => 'Service',
            '@id' => $this->pageUrl().'#service',
            'name' => $name,
            'serviceType' => __('Наркологическая помощь', 'sage'),
            'provider' => ['@id' => $this->siteUrl().'/#organization'],
            'areaServed' => ['@type' => 'City', 'name' => City::im()],
            'description' => $this->excerpt($this->stripTags((string) ($service['intro']['content'] ?? ''))),
        ]);
    }

    /**
     * Медицинская процедура: то же лечение в терминах schema.org
     * (MedicalProcedure, @id #procedure).
     */
    protected function procedureNode(): array
    {
        $name = $this->pageTitle();

        if ($name === '') {
            return [];
        }

        $service = $this->app->serviceData();

        return $this->clean([
            '@type' => 'MedicalProcedure',
            '@id' => $this->pageUrl().'#procedure',
            'name' => $name,
            'description' => $this->excerpt($this->stripTags((string) ($service['hero']['lead'] ?? ''))),
        ]);
    }

    /**
     * Прейскурант услуги: OfferCatalog (@id #offers) из тарифов карточки.
     */
    protected function offerCatalogNode(): array
    {
        $service = $this->app->serviceData();
        $offers = [];

        foreach ($service['tariffs']['items'] ?? [] as $item) {
            $title = trim((string) ($item['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $offer = ['@type' => 'Offer', 'name' => $title, 'url' => $this->pageUrl(), 'priceCurrency' => 'RUB'];
            $price = preg_replace('/\D/', '', (string) ($item['price'] ?? '')) ?? '';

            if ($price !== '' && $price !== '0') {
                $offer['price'] = $price;
            }

            $offers[] = $offer;
        }

        if ($offers === []) {
            return [];
        }

        return $this->clean([
            '@type' => 'OfferCatalog',
            '@id' => $this->pageUrl().'#offers',
            'name' => trim((string) ($service['tariffs']['title'] ?? '')) ?: __('Цены и тарифы', 'sage'),
            'itemListElement' => $offers,
        ]);
    }

    /**
     * Этапы лечения: ItemList (@id #roadmap).
     */
    protected function roadmapNode(): array
    {
        $service = $this->app->serviceData();
        $items = [];

        foreach ($service['process']['items'] ?? [] as $step) {
            $title = trim((string) ($step['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $node = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $title,
            ];

            $description = $this->excerpt($this->stripTags((string) ($step['description'] ?? '')));

            if ($description !== '') {
                $node['description'] = $description;
            }

            $items[] = $node;
        }

        if ($items === []) {
            return [];
        }

        return $this->clean([
            '@type' => 'ItemList',
            '@id' => $this->pageUrl().'#roadmap',
            'name' => trim((string) ($service['process']['title'] ?? '')),
            'itemListElement' => $items,
        ]);
    }

    /**
     * Вопрос-ответ: FAQPage (@id #faq). Источник зависит от страницы: у услуги
     * свои вопросы, у главной — faqData(), у «О центре» — aboutFaqData().
     * Списки берутся из тех же методов, что рисуют блоки, поэтому в разметку
     * попадают и вопросы из hardcoded-фолбэка, пока ACF пуст.
     */
    protected function faqNode(string $context): array
    {
        if ($context === 'service') {
            $items = $this->app->serviceData()['faq']['items'] ?? [];
        } elseif ($context === 'about') {
            $items = $this->app->aboutFaqData()['items'];
        } else {
            $items = $this->app->faqData()['items'] ?? [];
        }

        $questions = [];

        foreach ($items as $item) {
            $q = trim((string) ($item['question'] ?? ''));
            $a = trim((string) ($item['answer'] ?? ''));

            if ($q === '' || $a === '') {
                continue;
            }

            $questions[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }

        if ($questions === []) {
            return [];
        }

        return ['@type' => 'FAQPage', '@id' => $this->pageUrl().'#faq', 'mainEntity' => $questions];
    }

    /**
     * Врач: Physician (@id #physician). Должность и фото — из тех же полей
     * записи «Сотрудники», что и карточка врача.
     */
    protected function physicianNode(): array
    {
        $id = (int) get_the_ID();
        $name = trim((string) get_the_title($id));

        if ($name === '') {
            return [];
        }

        $node = [
            '@type' => 'Physician',
            '@id' => $this->pageUrl().'#physician',
            'name' => $name,
            'url' => $this->pageUrl(),
            'worksFor' => ['@id' => $this->siteUrl().'/#organization'],
            'jobTitle' => trim((string) get_post_meta($id, 'doctor_position', true)),
        ];

        $image = (string) get_the_post_thumbnail_url($id, 'large');

        if ($image !== '') {
            $node['image'] = $image;
        }

        return $this->clean($node);
    }

    /**
     * Статья блога: BlogPosting на обычных записях.
     */
    protected function articleNode(): array
    {
        $id = (int) get_the_ID();
        $title = trim((string) get_the_title($id));

        if ($title === '') {
            return [];
        }

        $node = [
            '@type' => 'BlogPosting',
            '@id' => $this->pageUrl().'#article',
            'headline' => $this->excerpt($title, 110),
            'mainEntityOfPage' => ['@id' => $this->pageUrl()],
            'datePublished' => (string) get_the_date('c', $id),
            'dateModified' => (string) get_the_modified_date('c', $id),
            'inLanguage' => 'ru-RU',
            'author' => ['@id' => $this->siteUrl().'/#organization'],
            'publisher' => ['@id' => $this->siteUrl().'/#organization'],
        ];

        $image = (string) get_the_post_thumbnail_url($id, 'large');

        if ($image !== '') {
            $node['image'] = $image;
        }

        return $this->clean($node);
    }

    /**
     * Список услуг на /uslugi/: ItemList (@id #services).
     */
    protected function servicesListNode(): array
    {
        $items = [];

        foreach ($this->app->servicesList() as $service) {
            $title = trim((string) ($service['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $title,
                'url' => home_url('/uslugi/'.($service['slug'] ?? '').'/'),
            ];
        }

        if ($items === []) {
            return [];
        }

        return [
            '@type' => 'ItemList',
            '@id' => $this->pageUrl().'#services',
            'name' => $this->pageTitle(),
            'itemListElement' => $items,
        ];
    }

    /**
     * Список врачей на /nashi-sotrudniki/: ItemList (@id #doctors).
     */
    protected function doctorsListNode(): array
    {
        $items = [];

        foreach ($this->app->teamData()['members'] as $member) {
            $name = trim((string) ($member['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $name,
                'url' => (string) ($member['url'] ?? ''),
            ];
        }

        if ($items === []) {
            return [];
        }

        return [
            '@type' => 'ItemList',
            '@id' => $this->pageUrl().'#doctors',
            'name' => $this->pageTitle(),
            'itemListElement' => $items,
        ];
    }

    // ---- Хелперы ------------------------------------------------------------

    /**
     * Адрес строкой → PostalAddress. «г. Казань, ул. …, д. …» → locality первым
     * элементом; если первый элемент похож на улицу, locality не выдумываем.
     */
    protected function addressNode(string $address): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $address)), static fn ($p) => $p !== ''));

        if ($parts === []) {
            return [];
        }

        $node = ['@type' => 'PostalAddress', 'addressCountry' => 'RU'];
        $streetMarker = '/^(ул\.|улица|пр\.|просп\.|проспект|переул\.|пер\.|шоссе|проезд|д\.|дом|кв\.|корп\.|стр\.)/iu';

        if (count($parts) >= 2 && ! preg_match($streetMarker, $parts[0])) {
            $node['addressLocality'] = $parts[0];
            $node['streetAddress'] = implode(', ', array_slice($parts, 1));
        } else {
            $node['streetAddress'] = implode(', ', $parts);
        }

        return $node;
    }

    /**
     * Часы работы: круглосуточный режим превращаем в расписание 00:00–23:59.
     * Пустая/некруглосуточная строка — узла нет (лучше ничего, чем неверное).
     */
    protected function openingHours(string $hours): array
    {
        if (! preg_match('/круглосуточ|24\s*\/\s*7/iu', $hours)) {
            return [];
        }

        return [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens' => '00:00',
            'closes' => '23:59',
        ]];
    }

    /**
     * «от N ₽» по минимальной цене из прайса главной; пусто — цены нет.
     */
    protected function priceRange(): string
    {
        $min = 0;

        foreach ($this->app->pricesData()['items'] ?? [] as $item) {
            $price = (int) preg_replace('/\D/', '', (string) ($item['value'] ?? ''));

            if ($price > 0 && ($min === 0 || $price < $min)) {
                $min = $price;
            }
        }

        return $min > 0 ? sprintf(__('от %s ₽', 'sage'), number_format($min, 0, '.', ' ')) : '';
    }

    /** URL сайта без хвостового слэша. */
    protected function siteUrl(): string
    {
        return rtrim((string) home_url('/'), '/');
    }

    /** Канонический URL текущей страницы/архива. */
    protected function pageUrl(): string
    {
        if (is_singular()) {
            $url = (string) get_permalink();

            if ($url !== '') {
                return $url;
            }
        }

        if (is_post_type_archive()) {
            $url = (string) get_post_type_archive_link((string) get_query_var('post_type'));

            if ($url !== '') {
                return $url;
            }
        }

        if (is_category()) {
            $url = (string) get_category_link(get_queried_object_id());

            if ($url !== '') {
                return $url;
            }
        }

        if (is_front_page()) {
            return $this->siteUrl().'/';
        }

        $request = trim((string) (($GLOBALS['wp']->request ?? '')), '/');

        return $request !== '' ? $this->siteUrl().'/'.$request.'/' : $this->siteUrl().'/';
    }

    /** Заголовок текущей страницы/архива. */
    protected function pageTitle(): string
    {
        if (is_singular()) {
            $title = trim((string) get_the_title());

            if ($title !== '') {
                return $title;
            }
        }

        if (is_category()) {
            $title = trim((string) (get_queried_object()->name ?? ''));

            if ($title !== '') {
                return $title;
            }
        }

        if (is_post_type_archive()) {
            // Метка типа записи, а не `->name` запрошенного объекта: у архива
            // это, например, «Услуги», а не слаг «service».
            $object = get_post_type_object((string) get_query_var('post_type'));

            if ($object && isset($object->labels->name)) {
                return (string) $object->labels->name;
            }
        }

        return $this->app->siteName();
    }

    /** Убирает теги и лишние пробелы из текста блока. */
    protected function stripTags(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags($html)));
    }

    /** Обрезка длинного текста до лимита символов без потери слов. */
    protected function excerpt(string $text, int $limit = 300): string
    {
        $text = trim($text);

        if ($text === '' || mb_strlen($text) <= $limit) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $limit), " \t\n\r\0\x0B.,;:!?—-").'…';
    }

    /**
     * Рекурсивно выкидывает пустые значения: в разметку не должны попадать
     * пустые строки, null и пустые массивы (пустые ключи валидатор тоже видит).
     */
    protected function clean(mixed $value): mixed
    {
        if (is_array($value)) {
            $out = [];

            foreach ($value as $key => $item) {
                $item = $this->clean($item);

                if ($item === '' || $item === null || $item === []) {
                    continue;
                }

                $out[$key] = $item;
            }

            return $out;
        }

        return is_string($value) ? trim($value) : $value;
    }
}
