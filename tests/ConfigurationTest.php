<?php

declare(strict_types=1);

namespace SmartCompanion\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartCompanion\AppConfiguration;
use SmartCompanion\Configuration;
use SmartCompanion\ConfigurationException;

class ConfigurationTest extends TestCase
{
    protected Configuration $configuration;

    protected function setUp(): void
    {
        $this->configuration = new Configuration();
        $this->configuration->setConfigurationDirectoryPath(__DIR__ . '/test_configuration_directory');
    }

    protected function tearDown(): void
    {
        putenv('APPLINK_STORAGE');
    }

    public function testReadAppConfiguration(): void
    {
        $configuration = $this->configuration->readAppConfiguration('myapp');

        $this->assertSame('myapp', $configuration->identifier);
        $this->assertSame('My App', $configuration->title);
        $this->assertSame('#f0f0f0', $configuration->backgroundColor);
        $this->assertSame('myapp.png', $configuration->appIcon);
        $this->assertSame('https://play.google.com/store/apps/details?id=com.myapp', $configuration->links['android']);
        $this->assertNull($configuration->baseUrl);
        $this->assertNull($configuration->description);
    }

    public function testReadMinimalAppConfiguration(): void
    {
        $configuration = $this->configuration->readAppConfiguration('minimal');

        $this->assertSame(
            ['android' => 'https://play.google.com/store/apps/details?id=com.minimal'],
            $configuration->links
        );
        $this->assertNull($configuration->backgroundColor);
        $this->assertNull($configuration->appIcon);
    }

    public function testBaseUrlTrailingSlashIsRemoved(): void
    {
        $this->assertSame(
            'https://applink.example.com',
            $this->configuration->readAppConfiguration('escaping')->baseUrl
        );
    }

    public function testHasAppConfiguration(): void
    {
        $this->assertTrue($this->configuration->hasAppConfiguration('myapp'));
        $this->assertTrue($this->configuration->hasAppConfiguration('my-other_app123'));
        $this->assertFalse($this->configuration->hasAppConfiguration('badexample&%$'));
        $this->assertFalse($this->configuration->hasAppConfiguration('does-not-exist'));
        $this->assertFalse($this->configuration->hasAppConfiguration(''));
        $this->assertFalse($this->configuration->hasAppConfiguration('../ConfigurationTest'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidConfigurationProvider(): array
    {
        return [
            'empty file' => ['my-other_app123', 'must be a YAML mapping'],
            'unsafe link scheme' => ['invalid-link', 'must be an absolute https URL'],
            'missing title' => ['no-title', 'requires a "page.title"'],
            'yaml syntax error' => ['broken-yaml', 'Error reading configuration file'],
            'unknown app' => ['does-not-exist', 'No configuration found'],
            'path traversal' => ['../ConfigurationTest', 'No configuration found'],
        ];
    }

    #[DataProvider('invalidConfigurationProvider')]
    public function testInvalidConfigurationThrows(string $appIdentifier, string $expectedMessage): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->configuration->readAppConfiguration($appIdentifier);
    }

    public function testDesktopAndFallbackLinks(): void
    {
        $this->assertSame([
            'ios' => 'https://apps.apple.com/app/id1',
            'windows' => 'https://example.com/windows',
            'mac' => 'https://example.com/mac?a=1&b=2',
            'fallback' => 'https://example.com',
        ], $this->configuration->readAppConfiguration('desktop')->links);
    }

    /**
     * @return array<string, array{string, string, bool, bool}>
     */
    public static function storeLinkProvider(): array
    {
        return [
            'stores' => ['https://apps.microsoft.com/detail/9X', 'https://apps.apple.com/app/id1', true, true],
            'legacy store urls' => [
                'https://www.microsoft.com/en-us/p/app/9X',
                'https://itunes.apple.com/app/id1',
                true,
                true,
            ],
            'download pages' => ['https://example.com/windows', 'https://example.com/mac', false, false],
            'other pages of the vendors' => ['https://www.microsoft.com/edge', 'https://www.apple.com/', false, false],
            'lookalike hosts' => [
                'https://apps.microsoft.com.example.com/',
                'https://apps.apple.com.example.com/',
                false,
                false,
            ],
        ];
    }

    #[DataProvider('storeLinkProvider')]
    public function testDetectsStoreLinks(string $windows, string $mac, bool $isMicrosoftStore, bool $isMacStore): void
    {
        $configuration = AppConfiguration::fromArray('app', [
            'links' => ['windows' => $windows, 'mac' => $mac],
            'page' => ['title' => 'x'],
        ]);

        $this->assertSame($isMicrosoftStore, $configuration->hasMicrosoftStoreLink());
        $this->assertSame($isMacStore, $configuration->hasMacAppStoreLink());
    }

    public function testFallbackLinkMustBeWebUrl(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Link "links.fallback" of app "app" must be an absolute https URL');

        AppConfiguration::fromArray('app', [
            'links' => ['ios' => 'https://example.com', 'fallback' => 'market://details?id=a'],
            'page' => ['title' => 'x'],
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonHttpsLinkProvider(): array
    {
        return [
            'http' => ['http://play.google.com/store/apps/details?id=a'],
            'market' => ['market://details?id=a'],
            'itms-apps' => ['itms-apps://apps.apple.com/app/id1'],
            'without host' => ['https:///details?id=a'],
            'relative' => ['/details?id=a'],
        ];
    }

    #[DataProvider('nonHttpsLinkProvider')]
    public function testLinksMustUseHttps(string $link): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Link "links.android" of app "app" must be an absolute https URL');

        AppConfiguration::fromArray('app', ['links' => ['android' => $link], 'page' => ['title' => 'x']]);
    }

    public function testAppleProviderToken(): void
    {
        $this->assertSame('123456', $this->configuration->readAppConfiguration('campaign')->appleProviderToken);
        $this->assertNull($this->configuration->readAppConfiguration('myapp')->appleProviderToken);

        $configuration = AppConfiguration::fromArray('app', [
            'links' => ['ios' => 'https://apps.apple.com/app/id1'],
            'campaign' => ['apple-provider-token' => '0123'],
            'page' => ['title' => 'x'],
        ]);
        $this->assertSame('0123', $configuration->appleProviderToken);
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidCampaignProvider(): array
    {
        return [
            'not a mapping' => ['autumn', 'Option "campaign" of app "app" must be a mapping'],
            'token with letters' => [
                ['apple-provider-token' => '12ab'],
                'Option "campaign.apple-provider-token" of app "app" must be a number',
            ],
            'token as list' => [
                ['apple-provider-token' => [1]],
                'Option "campaign.apple-provider-token" of app "app" must be a number',
            ],
        ];
    }

    #[DataProvider('invalidCampaignProvider')]
    public function testInvalidCampaignOptionThrows(mixed $campaign, string $expectedMessage): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        AppConfiguration::fromArray('app', [
            'links' => ['ios' => 'https://apps.apple.com/app/id1'],
            'campaign' => $campaign,
            'page' => ['title' => 'x'],
        ]);
    }

    public function testQrCodeOption(): void
    {
        $this->assertTrue($this->configuration->readAppConfiguration('myapp')->qrCode);
        $this->assertFalse($this->configuration->readAppConfiguration('no-qr-code')->qrCode);
    }

    public function testInvalidQrCodeOptionThrows(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Option "page.qr-code" of app "app" must be true or false');

        AppConfiguration::fromArray('app', [
            'links' => ['ios' => 'https://apps.apple.com/app/id1'],
            'page' => ['title' => 'x', 'qr-code' => 'no'],
        ]);
    }

    public function testRequiresAtLeastOnePlatformLink(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('requires at least one of');

        AppConfiguration::fromArray('app', [
            'links' => ['fallback' => 'https://example.com'],
            'page' => ['title' => 'x'],
        ]);
    }

    public function testStoragePathFromConstructor(): void
    {
        $configuration = new Configuration(__DIR__ . '/../docs/example_storage');

        $this->assertTrue($configuration->hasAppConfiguration('atlas-trails'));
    }

    public function testStoragePathFromEnvironment(): void
    {
        putenv('APPLINK_STORAGE=' . __DIR__ . '/../docs/example_storage');

        $this->assertSame(__DIR__ . '/../docs/example_storage', Configuration::defaultStoragePath());
        $this->assertTrue((new Configuration())->hasAppConfiguration('atlas-trails'));
    }

    public function testExampleConfigurationIsValid(): void
    {
        $configuration = (new Configuration(__DIR__ . '/../docs/example_storage'))
            ->readAppConfiguration('atlas-trails');

        $this->assertSame('Atlas Trails', $configuration->title);
    }
}
