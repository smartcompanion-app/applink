<?php

declare(strict_types=1);

namespace SmartCompanion;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode as QRCodeGenerator;
use chillerlan\QRCode\QROptions;

/**
 * Renders a link as an inline SVG QR code for the landing page.
 */
class QrCode
{
    /**
     * Returns the SVG markup: black modules on a transparent background with a quiet zone,
     * so the page has to put it on a light background.
     */
    public function svg(string $link): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
            'drawLightModules' => false,
            'connectPaths' => true,
        ]);

        $svg = (new QRCodeGenerator($options))->render($link);
        if (!is_string($svg)) {
            throw new \UnexpectedValueException('QR code could not be rendered as SVG');
        }
        return $svg;
    }
}
