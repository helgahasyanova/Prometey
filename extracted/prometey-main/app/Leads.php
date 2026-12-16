<?php

namespace App;

class Leads
{
    public const ACTION = 'prometey_lead';

    public const NONCE = 'prometey_lead';

    public const EMAIL_OPTION = 'prometey_leads_email';

    public const HONEYPOT = 'prometey_hp';

    public static function register(): void
    {
        add_action('wp_ajax_'.self::ACTION, [self::class, 'handle']);
        add_action('wp_ajax_nopriv_'.self::ACTION, [self::class, 'handle']);
    }

    public static function handle(): void
    {
        if (! check_ajax_referer(self::NONCE, 'nonce', false)) {
            wp_send_json_error(['message' => 'Сессия истекла. Обновите страницу и отправьте ещё раз.'], 403);
        }

        if (trim((string) wp_unslash($_POST[self::HONEYPOT] ?? '')) !== '') {
            wp_send_json_success(['ok' => true]);
        }

        $lead = self::payload();
        $error = self::error($lead);

        if ($error !== null) {
            wp_send_json_error(['message' => $error, 'field' => 'phone'], 400);
        }

        $mailOk = self::notifyEmail($lead);
        $telegramOk = Telegram::send(Telegram::leadText($lead));

        if (! $mailOk && ! $telegramOk) {
            wp_send_json_error(['message' => 'Не удалось отправить. Позвоните в клинику или попробуйте ещё раз.'], 500);
        }

        wp_send_json_success(['ok' => true]);
    }

    protected static function payload(): array
    {
        $field = static function (string $key): string {
            return sanitize_text_field((string) wp_unslash($_POST[$key] ?? ''));
        };

        $phone = $field('phone');

        if ($phone === '') {
            $phone = $field('user_phone');
        }

        return [
            'name' => $field('name') ?: $field('user_name'),
            'phone' => $phone,
            'comment' => $field('comment'),
            'page' => esc_url_raw((string) wp_unslash($_POST['page'] ?? '')),
        ];
    }

    protected static function error(array $lead): ?string
    {
        if (strlen((string) preg_replace('/\D+/', '', (string) ($lead['phone'] ?? ''))) < 11) {
            return 'Укажите номер из 11 цифр, начиная с +7.';
        }

        return null;
    }

    protected static function notifyEmail(array $lead): bool
    {
        $to = trim((string) get_option(self::EMAIL_OPTION));

        if ($to === '' || ! is_email($to)) {
            return false;
        }

        $lines = ['Телефон: '.($lead['phone'] ?? '')];

        foreach (['name' => 'Имя', 'comment' => 'Комментарий', 'page' => 'Страница'] as $key => $label) {
            $value = trim((string) ($lead[$key] ?? ''));

            if ($value !== '') {
                $lines[] = $label.': '.$value;
            }
        }

        return (bool) wp_mail($to, 'Заявка с сайта: '.($lead['phone'] ?? ''), implode("\n", $lines));
    }
}
