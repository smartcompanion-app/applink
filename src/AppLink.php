<?php

declare(strict_types=1);

namespace SmartCompanion;

use Jaybizzle\CrawlerDetect\CrawlerDetect;

class AppLink
{
    public const REGEX_IOS_USER_AGENT = '/iPhone|iPad|iPod/';
    public const REGEX_ANDROID_USER_AGENT = '/Android/';
    public const REGEX_WINDOWS_USER_AGENT = '/Windows NT/';
    public const REGEX_MAC_USER_AGENT = '/Macintosh/';

    private ?CrawlerDetect $crawlerDetect = null;

    /**
     * Returns the link to redirect to: the link of the platform, else the `fallback` link.
     * Null means that the landing page has to be shown.
     *
     * Crawlers always get the landing page, because it contains the link preview. This includes
     * search engines that crawl with a phone user agent, such as Googlebot Smartphone and Applebot.
     *
     * @param array<string, string> $links
     */
    public function resolveLink(array $links, string $userAgent): ?string
    {
        if ($this->isCrawler($userAgent)) {
            return null;
        }

        $platform = $this->detectPlatform($userAgent);
        if (isset($links[$platform]) && in_array($platform, ['ios', 'android'], true)) {
            return $links[$platform];
        }
        if ($this->resolveMacLinks($links, $userAgent) !== null) {
            return null;
        }
        return $links[$platform] ?? $links['fallback'] ?? null;
    }

    /**
     * Returns the links for a Mac user agent if Macs and iPads have to be sent to different places, otherwise null.
     *
     * iPads on iPadOS 13+ identify as a Mac, so the landing page has to tell them apart on the client side.
     *
     * @param array<string, string> $links
     * @return array{mac: string|null, ipad: string|null}|null
     */
    public function resolveMacLinks(array $links, string $userAgent): ?array
    {
        if ($this->detectPlatform($userAgent) !== 'mac' || $this->isCrawler($userAgent)) {
            return null;
        }

        $fallback = $links['fallback'] ?? null;
        $macLinks = ['mac' => $links['mac'] ?? $fallback, 'ipad' => $links['ios'] ?? $fallback];

        return $macLinks['mac'] !== $macLinks['ipad'] ? $macLinks : null;
    }

    /**
     * @return 'ios'|'android'|'windows'|'mac'|'other'
     */
    public function detectPlatform(string $userAgent): string
    {
        return match (1) {
            preg_match(self::REGEX_IOS_USER_AGENT, $userAgent) => 'ios',
            preg_match(self::REGEX_ANDROID_USER_AGENT, $userAgent) => 'android',
            preg_match(self::REGEX_WINDOWS_USER_AGENT, $userAgent) => 'windows',
            preg_match(self::REGEX_MAC_USER_AGENT, $userAgent) => 'mac',
            default => 'other',
        };
    }

    /**
     * Search engines, link previews of messengers and other bots, detected with the maintained
     * pattern list of Crawler-Detect.
     */
    public function isCrawler(string $userAgent): bool
    {
        // An empty user agent would make Crawler-Detect read the one of the current request instead
        if (trim($userAgent) === '') {
            return false;
        }
        // Headers are given, so that it does not read them from $_SERVER, the user agent is passed per call
        $this->crawlerDetect ??= new CrawlerDetect(['HTTP_USER_AGENT' => '']);
        return $this->crawlerDetect->isCrawler($userAgent);
    }
}
