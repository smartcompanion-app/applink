<?php

declare(strict_types=1);

namespace SmartCompanion\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCompanion\Campaign;

class CampaignTest extends TestCase
{
    protected Campaign $campaign;

    protected function setUp(): void
    {
        $this->campaign = new Campaign();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function linkProvider(): array
    {
        return [
            'Google Play' => [
                'android',
                'https://play.google.com/store/apps/details?id=app.atlastrails',
                'https://play.google.com/store/apps/details?id=app.atlastrails'
                    . '&referrer=utm_source%3Dapplink%26utm_campaign%3Dautumn',
            ],
            'App Store' => [
                'ios',
                'https://apps.apple.com/app/atlas-trails/id6450123456',
                'https://apps.apple.com/app/atlas-trails/id6450123456?pt=123456&ct=autumn&mt=8',
            ],
            'Mac App Store' => [
                'mac',
                'https://apps.apple.com/app/atlas-trails/id6450123457',
                'https://apps.apple.com/app/atlas-trails/id6450123457?pt=123456&ct=autumn&mt=12',
            ],
            'Microsoft Store' => [
                'windows',
                'https://apps.microsoft.com/detail/9NATLASTRAILS',
                'https://apps.microsoft.com/detail/9NATLASTRAILS?cid=autumn',
            ],
            'download page' => [
                'mac',
                'https://example.com/download',
                'https://example.com/download?utm_source=applink&utm_campaign=autumn',
            ],
            'fallback website' => [
                'fallback',
                'https://example.com/?lang=de#top',
                'https://example.com/?lang=de&utm_source=applink&utm_campaign=autumn#top',
            ],
            'existing campaign parameters are replaced' => [
                'ios',
                'https://apps.apple.com/us/app/id1?uo=4&ct=old&pt=1&mt=8',
                'https://apps.apple.com/us/app/id1?uo=4&pt=123456&ct=autumn&mt=8',
            ],
            'existing referrer is replaced' => [
                'android',
                'https://play.google.com/store/apps/details?referrer=utm_source%3Dold&id=a&hl=de',
                'https://play.google.com/store/apps/details?id=a&hl=de'
                    . '&referrer=utm_source%3Dapplink%26utm_campaign%3Dautumn',
            ],
        ];
    }

    #[DataProvider('linkProvider')]
    public function testAddsCampaignInTheFormatOfTheMarket(string $name, string $link, string $expected): void
    {
        $this->assertSame($expected, $this->campaign->applyToLink($name, $link, 'autumn', '123456'));
    }

    public function testAppleLinksAreUnchangedWithoutProviderToken(): void
    {
        $links = [
            'ios' => 'https://apps.apple.com/app/id1',
            'mac' => 'https://apps.apple.com/app/id2',
            'windows' => 'https://apps.microsoft.com/detail/9X',
        ];

        $this->assertSame([
            'ios' => 'https://apps.apple.com/app/id1',
            'mac' => 'https://apps.apple.com/app/id2',
            'windows' => 'https://apps.microsoft.com/detail/9X?cid=autumn',
        ], $this->campaign->apply($links, 'autumn'));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function campaignProvider(): array
    {
        return [
            'simple' => ['autumn', true],
            'with separators' => ['flyer_2026-autumn.v2', true],
            '30 characters' => [str_repeat('a', 30), true],
            '31 characters' => [str_repeat('a', 31), false],
            'empty' => ['', false],
            'space' => ['autumn sale', false],
            'umlaut' => ['herbst-ä', false],
            'url' => ['https://evil.example.com', false],
            'query injection' => ['autumn&id=other', false],
        ];
    }

    #[DataProvider('campaignProvider')]
    public function testValidCampaigns(string $campaign, bool $valid): void
    {
        $this->assertSame($valid, Campaign::isValid($campaign));
    }
}
