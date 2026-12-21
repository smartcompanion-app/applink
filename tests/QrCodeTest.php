<?php

declare(strict_types=1);

namespace SmartCompanion\Tests;

use PHPUnit\Framework\TestCase;
use SmartCompanion\QrCode;

class QrCodeTest extends TestCase
{
    public function testRendersInlineSvg(): void
    {
        $svg = (new QrCode())->svg('https://applink.example.com/myapp');

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringNotContainsString('<?xml', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        $this->assertStringContainsString('fill="#000"', $svg);
        // Only the dark modules are drawn, the page provides the light background
        $this->assertSame(1, substr_count($svg, '<path'));
    }

    public function testDifferentLinksGiveDifferentCodes(): void
    {
        $qrCode = new QrCode();

        $this->assertSame(
            $qrCode->svg('https://applink.example.com/myapp'),
            $qrCode->svg('https://applink.example.com/myapp')
        );
        $this->assertNotSame(
            $qrCode->svg('https://applink.example.com/myapp'),
            $qrCode->svg('https://applink.example.com/myapp?c=autumn')
        );
    }
}
