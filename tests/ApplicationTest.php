<?php

declare(strict_types=1);

namespace SmartCompanion\Tests;

use PHPUnit\Framework\TestCase;
use SmartCompanion\Application;
use SmartCompanion\Configuration;
use SmartCompanion\QrCode;

class ApplicationTest extends TestCase
{
    protected Application $application;

    protected function setUp(): void
    {
        $configuration = new Configuration();
        $configuration->setConfigurationDirectoryPath(__DIR__ . '/test_configuration_directory');
        $this->application = new Application($configuration);
    }

    public function testRedirectsIPhoneToAppStore(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/myapp',
            'HTTP_USER_AGENT' => AppLinkTest::UA_IPHONE,
        ]);

        $this->assertSame(302, $response->status);
        $this->assertSame('https://itunes.apple.com/us/app/myapp/id123456789', $response->headers['Location']);
        $this->assertSame('User-Agent', $response->headers['Vary']);
        $this->assertSame('no-store', $response->headers['Cache-Control']);
    }

    public function testRedirectsAndroidToGooglePlay(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/?app=myapp',
            'HTTP_USER_AGENT' => AppLinkTest::UA_ANDROID_PHONE,
        ]);

        $this->assertSame(302, $response->status);
        $this->assertSame('https://play.google.com/store/apps/details?id=com.myapp', $response->headers['Location']);
    }

    public function testShowsLandingPageOnDesktop(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/myapp',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
            'HTTP_HOST' => 'localhost:9080',
        ]);

        $this->assertSame(200, $response->status);
        $this->assertSame('User-Agent', $response->headers['Vary']);
        $this->assertStringContainsString('<title>My App</title>', $response->body);
        $this->assertStringContainsString('content="http://localhost:9080/myapp"', $response->body);
        $this->assertStringContainsString('content="http://localhost:9080/icons/myapp.png"', $response->body);
        $this->assertStringContainsString('href="https://itunes.apple.com/us/app/myapp/id123456789"', $response->body);
        $this->assertStringContainsString('style="background: #f0f0f0"', $response->body);
    }

    public function testLandingPageScriptMatchesContentSecurityPolicy(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/desktop',
            'HTTP_USER_AGENT' => AppLinkTest::UA_MAC,
        ]);

        $csp = $response->headers['Content-Security-Policy'];

        if (preg_match("/script-src 'nonce-([^']+)'/", $csp, $match) !== 1) {
            $this->fail("Content-Security-Policy has no script nonce: $csp");
        }
        $this->assertStringContainsString('nonce="' . $match[1] . '"', $response->body);
        $this->assertStringContainsString('data-mac-link="https://example.com/mac?a=1&amp;b=2"', $response->body);
        $this->assertStringContainsString('data-ipad-link="https://apps.apple.com/app/id1"', $response->body);
        $this->assertStringContainsString("img-src 'self' https: data:", $csp);
        $this->assertSame('nosniff', $response->headers['X-Content-Type-Options']);
    }

    public function testRedirectsToDesktopAndFallbackLinks(): void
    {
        $locations = [
            AppLinkTest::UA_WINDOWS => 'https://example.com/windows',
            AppLinkTest::UA_LINUX => 'https://example.com',
            AppLinkTest::UA_ANDROID_PHONE => 'https://example.com',
        ];
        foreach ($locations as $userAgent => $location) {
            $response = $this->application->handle(['REQUEST_URI' => '/desktop', 'HTTP_USER_AGENT' => $userAgent]);

            $this->assertSame(302, $response->status);
            $this->assertSame($location, $response->headers['Location']);
            $this->assertSame('User-Agent', $response->headers['Vary']);
        }
    }

    public function testRedirectsWithCampaign(): void
    {
        $locations = [
            AppLinkTest::UA_IPHONE => 'https://apps.apple.com/app/id1?pt=123456&ct=autumn&mt=8',
            AppLinkTest::UA_ANDROID_PHONE => 'https://play.google.com/store/apps/details?id=com.campaign'
                . '&referrer=utm_source%3Dapplink%26utm_campaign%3Dautumn',
        ];
        foreach ($locations as $userAgent => $location) {
            $response = $this->application->handle([
                'REQUEST_URI' => '/campaign?c=autumn',
                'HTTP_USER_AGENT' => $userAgent,
            ]);

            $this->assertSame(302, $response->status);
            $this->assertSame($location, $response->headers['Location']);
        }
    }

    public function testLandingPageLinksContainCampaign(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/campaign?c=autumn',
            'HTTP_USER_AGENT' => AppLinkTest::UA_MAC,
        ]);

        $this->assertSame(200, $response->status);
        $this->assertStringContainsString(
            'href="https://apps.apple.com/app/id1?pt=123456&amp;ct=autumn&amp;mt=8"',
            $response->body
        );
        $this->assertStringContainsString(
            'data-mac-link="https://apps.apple.com/app/id2?pt=123456&amp;ct=autumn&amp;mt=12"',
            $response->body
        );
        $this->assertStringContainsString('referrer=utm_source%3Dapplink%26utm_campaign%3Dautumn', $response->body);
        // The link preview keeps the plain link
        $this->assertStringContainsString('content="https://applink.example.com/campaign"', $response->body);
    }

    public function testLandingPageShowsQrCodeOfOwnLink(): void
    {
        $qrCode = new QrCode();
        $response = $this->application->handle([
            'REQUEST_URI' => '/campaign',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
        ]);

        $this->assertStringContainsString($qrCode->svg('https://applink.example.com/campaign'), $response->body);
        $this->assertStringContainsString('aria-label="QR code of this link"', $response->body);
    }

    public function testLandingPageQrCodeKeepsCampaign(): void
    {
        $qrCode = new QrCode();
        $response = $this->application->handle([
            'REQUEST_URI' => '/campaign?c=autumn',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
        ]);

        $this->assertStringContainsString(
            $qrCode->svg('https://applink.example.com/campaign?c=autumn'),
            $response->body
        );
    }

    public function testLandingPageQrCodeUsesRequestHost(): void
    {
        $qrCode = new QrCode();
        $response = $this->application->handle([
            'REQUEST_URI' => '/myapp',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
            'HTTP_HOST' => 'localhost:9080',
        ]);

        $this->assertStringContainsString($qrCode->svg('http://localhost:9080/myapp'), $response->body);
    }

    public function testLandingPageWithoutQrCode(): void
    {
        $withoutHost = $this->application->handle([
            'REQUEST_URI' => '/myapp',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
        ]);
        $disabled = $this->application->handle([
            'REQUEST_URI' => '/no-qr-code',
            'HTTP_USER_AGENT' => AppLinkTest::UA_WINDOWS,
        ]);

        $this->assertSame(200, $withoutHost->status);
        $this->assertStringNotContainsString('<svg', $withoutHost->body);
        $this->assertSame(200, $disabled->status);
        $this->assertStringNotContainsString('<svg', $disabled->body);
    }

    public function testInvalidCampaignIsIgnored(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/campaign?c=' . rawurlencode('x&id=other'),
            'HTTP_USER_AGENT' => AppLinkTest::UA_IPHONE,
        ]);

        $this->assertSame(302, $response->status);
        $this->assertSame('https://apps.apple.com/app/id1', $response->headers['Location']);
    }

    public function testShowsLandingPageWithoutScriptToCrawlers(): void
    {
        foreach ([AppLinkTest::UA_SKYPE_PREVIEW, AppLinkTest::UA_IMESSAGE_PREVIEW] as $userAgent) {
            $response = $this->application->handle(['REQUEST_URI' => '/desktop', 'HTTP_USER_AGENT' => $userAgent]);

            $this->assertSame(200, $response->status);
            $this->assertStringContainsString('og:title', $response->body);
            $this->assertStringContainsString('windows-badge.svg', $response->body);
            $this->assertStringContainsString('mac-badge.svg', $response->body);
            $this->assertStringNotContainsString('<script', $response->body);
            $this->assertStringContainsString("script-src 'none'", $response->headers['Content-Security-Policy']);
        }
    }

    public function testShowsLandingPageWithoutUserAgent(): void
    {
        $response = $this->application->handle(['REQUEST_URI' => '/myapp']);

        $this->assertSame(200, $response->status);
        $this->assertStringNotContainsString('og:url', $response->body);
    }

    public function testShowsLandingPageForMissingPlatformLink(): void
    {
        $response = $this->application->handle([
            'REQUEST_URI' => '/minimal',
            'HTTP_USER_AGENT' => AppLinkTest::UA_IPHONE,
        ]);

        $this->assertSame(200, $response->status);
        $this->assertStringContainsString('google-play-badge.svg', $response->body);
        $this->assertStringNotContainsString('app-store-badge.svg', $response->body);
        $this->assertStringNotContainsString('<body style=', $response->body);
        $this->assertStringNotContainsString('app-icon', $response->body);
    }

    public function testLandingPageEscapesConfiguration(): void
    {
        $response = $this->application->handle(['REQUEST_URI' => '/escaping', 'HTTP_HOST' => 'ignored.example.com']);

        $this->assertSame(200, $response->status);
        $this->assertStringNotContainsString('<script>alert', $response->body);
        $this->assertStringNotContainsString('"><script>', $response->body);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', $response->body);
        $this->assertStringContainsString('Tom &amp; Jerry&apos;s &quot;App&quot;', $response->body);
        $this->assertStringContainsString('href="https://apps.apple.com/app/id1?a=1&amp;b=2"', $response->body);
        $this->assertStringContainsString('content="https://applink.example.com/icons/my%20icon.png"', $response->body);
    }

    public function testUnknownAppReturnsNotFound(): void
    {
        $response = $this->application->handle(['REQUEST_URI' => '/does-not-exist']);

        $this->assertSame(404, $response->status);
        $this->assertStringContainsString('App not found', $response->body);
    }

    public function testRootReturnsNotFound(): void
    {
        $this->assertSame(404, $this->application->handle(['REQUEST_URI' => '/'])->status);
        $this->assertSame(404, $this->application->handle([])->status);
    }

    public function testInvalidConfigurationReturnsServerError(): void
    {
        $errorLog = ini_set('error_log', '/dev/null');
        try {
            $response = $this->application->handle(['REQUEST_URI' => '/broken-yaml']);
        } finally {
            ini_set('error_log', (string) $errorLog);
        }

        $this->assertSame(500, $response->status);
        $this->assertStringContainsString('Something went wrong', $response->body);
        $this->assertStringNotContainsString('unclosed', $response->body);
    }

    public function testHealthCheck(): void
    {
        $response = $this->application->handle(['REQUEST_URI' => '/healthz']);

        $this->assertSame(200, $response->status);
        $this->assertSame("ok\n", $response->body);
    }
}
