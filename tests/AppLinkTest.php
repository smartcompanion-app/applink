<?php

declare(strict_types=1);

namespace SmartCompanion\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCompanion\AppLink;

class AppLinkTest extends TestCase
{
    // phpcs:disable Generic.Files.LineLength
    public const UA_IPHONE = 'Mozilla/5.0 (iPhone14,6; U; CPU iPhone OS 15_4 like Mac OS X) AppleWebKit/602.1.50 (KHTML, like Gecko) Version/10.0 Mobile/19E241 Safari/602.1';
    public const UA_IPAD_LEGACY = 'Mozilla/5.0 (iPad; CPU OS 12_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148';
    public const UA_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';
    public const UA_ANDROID_PHONE = 'Mozilla/5.0 (Linux; Android 13; SM-S901B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/112.0.0.0 Mobile Safari/537.36';
    public const UA_ANDROID_TABLET = 'Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
    public const UA_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/42.0.2311.135 Safari/537.36 Edge/12.246';
    public const UA_LINUX = 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0';
    public const UA_SKYPE_PREVIEW = 'Mozilla/5.0 (Windows NT 6.1; WOW64) SkypeUriPreview Preview/0.5';
    public const UA_GOOGLEBOT_SMARTPHONE = 'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.6778.204 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
    public const UA_FACEBOOK_IN_APP = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/470.0.0.40.98;FBDV/iPhone15,2;FBMD/iPhone;FBSN/iOS;FBSV/17.5;FBSS/3;FBID/phone;FBLC/de_DE;FBOP/5]';
    public const UA_INSTAGRAM_IN_APP = 'Mozilla/5.0 (Linux; Android 14; SM-S918B Build/UP1A.231005.007; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.6778.39 Mobile Safari/537.36 Instagram 356.0.0.41.101 Android (34/14; 480dpi; 1080x2340; samsung; SM-S918B; dm3q; qcom; de_DE; 657014431)';
    public const UA_IMESSAGE_PREVIEW = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_11_1) AppleWebKit/601.2.4 (KHTML, like Gecko) Version/9.0.1 Safari/601.2.4 facebookexternalhit/1.1 Facebot Twitterbot/1.0';
    // phpcs:enable

    protected AppLink $appLink;

    protected function setUp(): void
    {
        $this->appLink = new AppLink();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function userAgentProvider(): array
    {
        return [
            'iPhone' => [self::UA_IPHONE, 'ios'],
            'iPad (iOS 12)' => [self::UA_IPAD_LEGACY, 'ios'],
            'Mac, or iPad on iPadOS 13+' => [self::UA_MAC, 'mac'],
            'Android phone' => [self::UA_ANDROID_PHONE, 'android'],
            'Android tablet' => [self::UA_ANDROID_TABLET, 'android'],
            'Windows' => [self::UA_WINDOWS, 'windows'],
            'Linux' => [self::UA_LINUX, 'other'],
            'empty' => ['', 'other'],
        ];
    }

    #[DataProvider('userAgentProvider')]
    public function testDetectPlatform(string $userAgent, string $expectedPlatform): void
    {
        $this->assertSame($expectedPlatform, $this->appLink->detectPlatform($userAgent));
    }

    public function testResolveLink(): void
    {
        $links = [
            'ios' => 'https://apps.apple.com/app/id1',
            'android' => 'https://play.google.com/store/apps/details?id=a',
        ];

        $this->assertSame($links['ios'], $this->appLink->resolveLink($links, self::UA_IPHONE));
        $this->assertSame($links['android'], $this->appLink->resolveLink($links, self::UA_ANDROID_PHONE));
        $this->assertNull($this->appLink->resolveLink($links, self::UA_WINDOWS));
    }

    public function testResolveLinkWithoutLinkForPlatform(): void
    {
        $links = ['android' => 'https://play.google.com/store/apps/details?id=a'];

        $this->assertNull($this->appLink->resolveLink($links, self::UA_IPHONE));
    }

    public function testResolveDesktopAndFallbackLinks(): void
    {
        $links = [
            'ios' => 'https://example.com/ios',
            'windows' => 'https://example.com/windows',
            'fallback' => 'https://example.com',
        ];

        $this->assertSame($links['ios'], $this->appLink->resolveLink($links, self::UA_IPHONE));
        $this->assertSame($links['windows'], $this->appLink->resolveLink($links, self::UA_WINDOWS));
        $this->assertSame($links['fallback'], $this->appLink->resolveLink($links, self::UA_LINUX));
        $this->assertSame($links['fallback'], $this->appLink->resolveLink($links, self::UA_ANDROID_PHONE));
        $this->assertSame($links['fallback'], $this->appLink->resolveLink($links, ''));
    }

    /**
     * @return array<string, array{array<string, string>, string|null, array{mac: string|null, ipad: string|null}|null}>
     */
    public static function macLinksProvider(): array
    {
        return [
            'ios only' => [['ios' => 'i'], null, ['mac' => null, 'ipad' => 'i']],
            'mac only' => [['mac' => 'm'], null, ['mac' => 'm', 'ipad' => null]],
            'ios and mac' => [['ios' => 'i', 'mac' => 'm'], null, ['mac' => 'm', 'ipad' => 'i']],
            'ios and fallback' => [['ios' => 'i', 'fallback' => 'f'], null, ['mac' => 'f', 'ipad' => 'i']],
            'mac and fallback' => [['mac' => 'm', 'fallback' => 'f'], null, ['mac' => 'm', 'ipad' => 'f']],
            'same link for both' => [['ios' => 'x', 'mac' => 'x'], 'x', null],
            'android and fallback' => [['android' => 'a', 'fallback' => 'f'], 'f', null],
            'android only' => [['android' => 'a'], null, null],
        ];
    }

    /**
     * @param array<string, string> $links
     * @param array{mac: string|null, ipad: string|null}|null $expectedMacLinks
     */
    #[DataProvider('macLinksProvider')]
    public function testMacLinks(array $links, ?string $expectedLink, ?array $expectedMacLinks): void
    {
        $this->assertSame($expectedLink, $this->appLink->resolveLink($links, self::UA_MAC));
        $this->assertSame($expectedMacLinks, $this->appLink->resolveMacLinks($links, self::UA_MAC));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function crawlerProvider(): array
    {
        return [
            'Skype and Teams' => [self::UA_SKYPE_PREVIEW, true],
            'iMessage' => [self::UA_IMESSAGE_PREVIEW, true],
            'WhatsApp' => ['WhatsApp/2.23.20.0 A', true],
            'Slack' => ['Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)', true],
            'Telegram' => ['TelegramBot (like TwitterBot)', true],
            'Windows' => [self::UA_WINDOWS, false],
            'Mac' => [self::UA_MAC, false],
            'Cubot phone' => ['Mozilla/5.0 (Linux; Android 11; CUBOT X50) AppleWebKit/537.36', false],
            'Facebook in-app browser' => [self::UA_FACEBOOK_IN_APP, false],
            'Instagram in-app browser' => [self::UA_INSTAGRAM_IN_APP, false],
            'Empty user agent' => ['', false],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mobileCrawlerProvider(): array
    {
        return [
            'Googlebot Smartphone' => [self::UA_GOOGLEBOT_SMARTPHONE],
            'Bingbot mobile' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 7_0 like Mac OS X) AppleWebKit/537.51.1 (KHTML, like Gecko) '
                . 'Version/7.0 Mobile/11A465 Safari/9537.53 '
                . '(compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            ],
            'Applebot' => [
                'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) '
                . 'Version/17.0 Mobile/15E148 Safari/604.1 (Applebot/0.1; +http://www.apple.com/go/applebot)',
            ],
        ];
    }

    #[DataProvider('mobileCrawlerProvider')]
    public function testCrawlersWithPhoneUserAgentGetLandingPage(string $userAgent): void
    {
        $links = [
            'ios' => 'https://apps.apple.com/app/id1',
            'android' => 'https://play.google.com/store/apps/details?id=com.example',
        ];

        $this->assertNull($this->appLink->resolveLink($links, $userAgent));
    }

    #[DataProvider('crawlerProvider')]
    public function testCrawlersGetLandingPageInsteadOfFallback(string $userAgent, bool $isCrawler): void
    {
        $links = ['windows' => 'https://example.com', 'fallback' => 'https://example.com'];

        $this->assertSame($isCrawler ? null : 'https://example.com', $this->appLink->resolveLink($links, $userAgent));
        $this->assertSame($isCrawler, $this->appLink->isCrawler($userAgent));
    }
}
