<?php

namespace App;

class Telegram
{
    public const TOKEN_OPTION = 'prometey_tg_bot_token';

    public const CHAT_OPTION = 'prometey_tg_chat_id';

    public static function token(): string
    {
        return trim((string) get_option(self::TOKEN_OPTION));
    }

    public static function chat(): string
    {
        return trim((string) get_option(self::CHAT_OPTION));
    }

    public static function enabled(): bool
    {
        return self::token() !== '' && self::chat() !== '';
    }

    public static function send(string $text): bool
    {
        if (! self::enabled()) {
            return false;
        }

        if (function_exists('mb_strlen') && mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 3990)."\n…";
        }

        $response = wp_remote_post('https://api.telegram.org/bot'.self::token().'/sendMessage', [
            'timeout' => 10,
            'body' => ['chat_id' => self::chat(), 'text' => $text],
        ]);

        if (is_wp_error($response)) {
            error_log('Prometey telegram: '.$response->get_error_message());

            return false;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code < 200 || $code >= 300) {
            error_log('Prometey telegram HTTP '.$code.': '.wp_remote_retrieve_body($response));

            return false;
        }

        return true;
    }

    public static function leadText(array $lead): string
    {
        $text = "🔔 НОВАЯ ЗАЯВКА С САЙТА\n━━━━━━━━━━━━━━━━\n\n";

        foreach (['name' => '👤 Имя', 'phone' => '📞 Телефон', 'comment' => '💬 Комментарий'] as $key => $label) {
            $value = trim((string) ($lead[$key] ?? ''));

            if ($value !== '') {
                $text .= $label.': '.$value."\n";
            }
        }

        $page = trim((string) ($lead['page'] ?? ''));

        if ($page !== '') {
            $text .= "\n📄 Страница: ".$page."\n";
        }

        return $text."\n━━━━━━━━━━━━━━━━\n🕒 ".current_time('d.m.Y H:i');
    }
}
