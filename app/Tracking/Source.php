<?php

namespace App\Tracking;

/** Turns a referrer and campaign tags into a source name and a channel. */
class Source
{
    /** Host pattern => [name, channel]. The first match wins. */
    private const KNOWN = [
        '/^mail\.google\.|^com\.google\.android\.gm$/' => ['Gmail', 'E-post'],
        '/(^|\.)outlook\.|^mail\./' => ['E-post', 'E-post'],
        '/^gemini\.google\./' => ['Gemini', 'KI-assistenter'],
        '/(^|\.)google\.[a-z.]+$|^com\.google\.android\.googlequicksearchbox$/' => ['Google', 'Søk'],
        '/(^|\.)copilot\.microsoft\.com$/' => ['Copilot', 'KI-assistenter'],
        '/(^|\.)(chatgpt|chat\.openai)\.com$/' => ['ChatGPT', 'KI-assistenter'],
        '/(^|\.)claude\.ai$/' => ['Claude', 'KI-assistenter'],
        '/(^|\.)perplexity\.ai$/' => ['Perplexity', 'KI-assistenter'],
        '/(^|\.)bing\.com$/' => ['Bing', 'Søk'],
        '/(^|\.)duckduckgo\.com$/' => ['DuckDuckGo', 'Søk'],
        '/(^|\.)ecosia\.org$/' => ['Ecosia', 'Søk'],
        '/(^|\.)yahoo\.(com|co\.jp)$/' => ['Yahoo', 'Søk'],
        '/(^|\.)kvasir\.no$/' => ['Kvasir', 'Søk'],
        '/(^|\.)yandex\.(com|com\.tr|ru|kz|by|uz)$|^ya\.ru$/' => ['Yandex', 'Søk'],
        '/(^|\.)baidu\.com$/' => ['Baidu', 'Søk'],
        '/(^|\.)naver\.com$/' => ['Naver', 'Søk'],
        '/(^|\.)seznam\.cz$/' => ['Seznam', 'Søk'],
        '/(^|\.)qwant\.com$/' => ['Qwant', 'Søk'],
        '/(^|\.)startpage\.com$/' => ['Startpage', 'Søk'],
        '/^search\.brave\.com$/' => ['Brave Search', 'Søk'],
        '/(^|\.)(facebook\.com|fb\.me|fb\.com)$|^com\.facebook\./' => ['Facebook', 'Sosiale medier'],
        '/(^|\.)instagram\.com$|^com\.instagram\./' => ['Instagram', 'Sosiale medier'],
        '/(^|\.)(linkedin\.com|lnkd\.in)$|^com\.linkedin\./' => ['LinkedIn', 'Sosiale medier'],
        '/(^|\.)(twitter\.com|x\.com)$|^t\.co$/' => ['X', 'Sosiale medier'],
        '/(^|\.)tiktok\.com$/' => ['TikTok', 'Sosiale medier'],
        '/(^|\.)snapchat\.com$/' => ['Snapchat', 'Sosiale medier'],
        '/(^|\.)pinterest\./' => ['Pinterest', 'Sosiale medier'],
        '/(^|\.)(youtube\.com|youtu\.be)$/' => ['YouTube', 'Sosiale medier'],
        '/(^|\.)reddit\.com$/' => ['Reddit', 'Sosiale medier'],
        '/(^|\.)(threads\.net|threads\.com)$/' => ['Threads', 'Sosiale medier'],
        '/(^|\.)bsky\.app$/' => ['Bluesky', 'Sosiale medier'],
        '/(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp/' => ['WhatsApp', 'Sosiale medier'],
        '/^t\.me$|^web\.telegram\.org$|^org\.telegram\./' => ['Telegram', 'Sosiale medier'],
        '/(^|\.)(vk\.com|vk\.ru)$/' => ['VK', 'Sosiale medier'],
        '/(^|\.)weibo\.(com|cn)$/' => ['Weibo', 'Sosiale medier'],
        '/(^|\.)xing\.com$/' => ['XING', 'Sosiale medier'],
        '/(^|\.)yelp\.[a-z.]+$/' => ['Yelp', 'Kataloger'],
        '/(^|\.)tripadvisor\.[a-z.]+$/' => ['Tripadvisor', 'Kataloger'],
        '/(^|\.)trustpilot\.com$/' => ['Trustpilot', 'Kataloger'],
        '/(^|\.)yell\.com$/' => ['Yell', 'Kataloger'],
        '/(^|\.)gelbeseiten\.de$/' => ['Gelbe Seiten', 'Kataloger'],
        '/(^|\.)pagesjaunes\.fr$/' => ['PagesJaunes', 'Kataloger'],
        '/(^|\.)gulesider\.no$/' => ['Gule Sider', 'Kataloger'],
        '/(^|\.)1881\.no$/' => ['1881', 'Kataloger'],
        '/(^|\.)proff\.no$/' => ['Proff', 'Kataloger'],
        '/(^|\.)mittanbud\.no$/' => ['Mittanbud', 'Kataloger'],
        '/(^|\.)finn\.no$/' => ['FINN', 'Kataloger'],
    ];

    /** @return array{source: string, channel: string} */
    public static function classify(string $referrerHost, string $utmSource, string $utmMedium, bool $paid): array
    {
        [$source, $channel] = self::fromHost(mb_strtolower($referrerHost));

        if ($referrerHost === '' && $utmSource !== '') {
            [$source, $channel] = [$utmSource, 'Andre nettsteder'];
        }

        $medium = mb_strtolower($utmMedium);
        $channel = match (true) {
            $paid, preg_match('/^(cpc|ppc|cpm|paid.*|annonse|display)$/', $medium) === 1 => 'Annonser',
            preg_match('/^(e-?mail|e-?post|newsletter|nyhetsbrev)$/', $medium) === 1 => 'E-post',
            preg_match('/^(social|sosiale?.*)$/', $medium) === 1 => 'Sosiale medier',
            default => $channel,
        };

        return ['source' => $source, 'channel' => $channel];
    }

    private static function fromHost(string $host): array
    {
        if ($host === '') {
            return ['Direkte', 'Direkte'];
        }
        foreach (self::KNOWN as $pattern => $match) {
            if (preg_match($pattern, $host)) {
                return $match;
            }
        }

        return [readable_host(preg_replace('/^www\./', '', $host)), 'Andre nettsteder'];
    }
}
