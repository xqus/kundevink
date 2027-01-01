<?php

namespace App\Tracking;

/** Turns a referrer and campaign tags into a source name and a channel. */
class Source
{
    /** Host pattern => [name, channel]. The first match wins. */
    private const KNOWN = [
        '/^mail\.google\.|^com\.google\.android\.gm$/' => ['Gmail', 'email'],
        '/(^|\.)outlook\.|^mail\./' => ['email', 'email'],
        '/^gemini\.google\./' => ['Gemini', 'ai'],
        '/(^|\.)google\.[a-z.]+$|^com\.google\.android\.googlequicksearchbox$/' => ['Google', 'search'],
        '/(^|\.)copilot\.microsoft\.com$/' => ['Copilot', 'ai'],
        '/(^|\.)(chatgpt|chat\.openai)\.com$/' => ['ChatGPT', 'ai'],
        '/(^|\.)claude\.ai$/' => ['Claude', 'ai'],
        '/(^|\.)perplexity\.ai$/' => ['Perplexity', 'ai'],
        '/(^|\.)bing\.com$/' => ['Bing', 'search'],
        '/(^|\.)duckduckgo\.com$/' => ['DuckDuckGo', 'search'],
        '/(^|\.)ecosia\.org$/' => ['Ecosia', 'search'],
        '/(^|\.)yahoo\.(com|co\.jp)$/' => ['Yahoo', 'search'],
        '/(^|\.)kvasir\.no$/' => ['Kvasir', 'search'],
        '/(^|\.)yandex\.(com|com\.tr|ru|kz|by|uz)$|^ya\.ru$/' => ['Yandex', 'search'],
        '/(^|\.)baidu\.com$/' => ['Baidu', 'search'],
        '/(^|\.)naver\.com$/' => ['Naver', 'search'],
        '/(^|\.)seznam\.cz$/' => ['Seznam', 'search'],
        '/(^|\.)qwant\.com$/' => ['Qwant', 'search'],
        '/(^|\.)startpage\.com$/' => ['Startpage', 'search'],
        '/^search\.brave\.com$/' => ['Brave Search', 'search'],
        '/(^|\.)(facebook\.com|fb\.me|fb\.com)$|^com\.facebook\./' => ['Facebook', 'social'],
        '/(^|\.)instagram\.com$|^com\.instagram\./' => ['Instagram', 'social'],
        '/(^|\.)(linkedin\.com|lnkd\.in)$|^com\.linkedin\./' => ['LinkedIn', 'social'],
        '/(^|\.)(twitter\.com|x\.com)$|^t\.co$/' => ['X', 'social'],
        '/(^|\.)tiktok\.com$/' => ['TikTok', 'social'],
        '/(^|\.)snapchat\.com$/' => ['Snapchat', 'social'],
        '/(^|\.)pinterest\./' => ['Pinterest', 'social'],
        '/(^|\.)(youtube\.com|youtu\.be)$/' => ['YouTube', 'social'],
        '/(^|\.)reddit\.com$/' => ['Reddit', 'social'],
        '/(^|\.)(threads\.net|threads\.com)$/' => ['Threads', 'social'],
        '/(^|\.)bsky\.app$/' => ['Bluesky', 'social'],
        '/(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp/' => ['WhatsApp', 'social'],
        '/^t\.me$|^web\.telegram\.org$|^org\.telegram\./' => ['Telegram', 'social'],
        '/(^|\.)(vk\.com|vk\.ru)$/' => ['VK', 'social'],
        '/(^|\.)weibo\.(com|cn)$/' => ['Weibo', 'social'],
        '/(^|\.)xing\.com$/' => ['XING', 'social'],
        '/(^|\.)yelp\.[a-z.]+$/' => ['Yelp', 'directory'],
        '/(^|\.)tripadvisor\.[a-z.]+$/' => ['Tripadvisor', 'directory'],
        '/(^|\.)trustpilot\.com$/' => ['Trustpilot', 'directory'],
        '/(^|\.)yell\.com$/' => ['Yell', 'directory'],
        '/(^|\.)gelbeseiten\.de$/' => ['Gelbe Seiten', 'directory'],
        '/(^|\.)pagesjaunes\.fr$/' => ['PagesJaunes', 'directory'],
        '/(^|\.)gulesider\.no$/' => ['Gule Sider', 'directory'],
        '/(^|\.)1881\.no$/' => ['1881', 'directory'],
        '/(^|\.)proff\.no$/' => ['Proff', 'directory'],
        '/(^|\.)mittanbud\.no$/' => ['Mittanbud', 'directory'],
        '/(^|\.)finn\.no$/' => ['FINN', 'directory'],
    ];

    /** @return array{source: string, channel: string} */
    public static function classify(string $referrerHost, string $utmSource, string $utmMedium, bool $paid): array
    {
        [$source, $channel] = self::fromHost(mb_strtolower($referrerHost));

        if ($referrerHost === '' && $utmSource !== '') {
            [$source, $channel] = [$utmSource, 'website'];
        }

        $medium = mb_strtolower($utmMedium);
        $channel = match (true) {
            $paid, preg_match('/^(cpc|ppc|cpm|paid.*|annonse|display)$/', $medium) === 1 => 'ads',
            preg_match('/^(e-?mail|e-?post|newsletter|nyhetsbrev)$/', $medium) === 1 => 'email',
            preg_match('/^(social|sosiale?.*)$/', $medium) === 1 => 'social',
            default => $channel,
        };

        return ['source' => $source, 'channel' => $channel];
    }

    private static function fromHost(string $host): array
    {
        if ($host === '') {
            return ['direct', 'direct'];
        }
        foreach (self::KNOWN as $pattern => $match) {
            if (preg_match($pattern, $host)) {
                return $match;
            }
        }

        return [readable_host(preg_replace('/^www\./', '', $host)), 'website'];
    }
}
