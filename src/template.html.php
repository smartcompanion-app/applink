<?php

/**
 * Landing page, shown when there is no link to redirect the device to.
 *
 * @var \SmartCompanion\AppConfiguration $app
 * @var array<string, string> $links the links of the app, with the campaign of the request
 * @var string|null $qrCode SVG markup of the QR code
 * @var string|null $baseUrl
 * @var array{mac: string|null, ipad: string|null}|null $macLinks
 * @var string|null $nonce
 * @var \Closure(string|null): string $e
 */

$iconPath = $app->appIcon !== null ? 'icons/' . rawurlencode($app->appIcon) : null;
$bodyStyle = $app->backgroundColor !== null ? ' style="background: ' . $e($app->backgroundColor) . '"' : '';
?>
<!DOCTYPE html>
<html lang="en" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($app->title) ?></title>
    <meta property="og:title" content="<?= $e($app->title) ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary">
    <?php if ($app->description !== null) : ?>
    <meta name="description" content="<?= $e($app->description) ?>">
    <meta property="og:description" content="<?= $e($app->description) ?>">
    <?php endif; ?>
    <?php if ($baseUrl !== null) : ?>
    <meta property="og:url" content="<?= $e($baseUrl . '/' . $app->identifier) ?>">
        <?php if ($iconPath !== null) : ?>
    <meta property="og:image" content="<?= $e($baseUrl . '/' . $iconPath) ?>">
        <?php endif; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="./style.css">
    <?php if ($iconPath !== null) : ?>
    <link rel="icon" href="./<?= $e($iconPath) ?>">
    <link rel="apple-touch-icon" href="./<?= $e($iconPath) ?>">
    <?php endif; ?>
</head>
<body<?= $bodyStyle ?>>
    <main class="card">
        <?php if ($iconPath !== null) : ?>
        <img class="app-icon" src="./<?= $e($iconPath) ?>" alt="<?= $e($app->title) ?> App Icon">
        <?php endif; ?>
        <h1><?= $e($app->title) ?></h1>
        <?php if ($app->description !== null) : ?>
        <p class="description"><?= $e($app->description) ?></p>
        <?php endif; ?>
        <nav class="badges">
            <?php if (isset($links['ios'])) : ?>
            <a class="badge" id="ios-link" href="<?= $e($links['ios']) ?>">
                <img src="./assets/app-store-badge.svg" alt="Download on the App Store">
            </a>
            <?php endif; ?>
            <?php if (isset($links['android'])) : ?>
            <a class="badge" id="android-link" href="<?= $e($links['android']) ?>">
                <img src="./assets/google-play-badge.svg" alt="Get it on Google Play">
            </a>
            <?php endif; ?>
            <?php if (isset($links['windows'])) : ?>
            <a class="badge" id="windows-link" href="<?= $e($links['windows']) ?>">
                <?php if ($app->hasMicrosoftStoreLink()) : ?>
                <img
                    class="bordered"
                    src="./assets/microsoft-store-badge.svg"
                    alt="Download from the Microsoft Store"
                >
                <?php else : ?>
                <img src="./assets/windows-badge.svg" alt="Download for Windows">
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if (isset($links['mac'])) : ?>
            <a class="badge" id="mac-link" href="<?= $e($links['mac']) ?>">
                <?php if ($app->hasMacAppStoreLink()) : ?>
                <img src="./assets/mac-app-store-badge.svg" alt="Download on the Mac App Store">
                <?php else : ?>
                <img src="./assets/mac-badge.svg" alt="Download for Mac">
                <?php endif; ?>
            </a>
            <?php endif; ?>
        </nav>
        <?php if ($qrCode !== null) : ?>
        <figure class="qr-code">
            <div class="qr-code-image" role="img" aria-label="QR code of this link"><?= $qrCode ?></div>
            <figcaption>Scan with your phone to install</figcaption>
        </figure>
        <?php endif; ?>
    </main>
    <?php if ($macLinks !== null) : ?>
    <script
        nonce="<?= $e($nonce) ?>"
        data-mac-link="<?= $e($macLinks['mac']) ?>"
        data-ipad-link="<?= $e($macLinks['ipad']) ?>"
    >
        // iPadOS 13+ identifies as a Mac in the user agent, only touch support gives it away
        var links = document.currentScript.dataset;
        var link = navigator.maxTouchPoints > 1 ? links.ipadLink : links.macLink;
        if (link) {
            window.location.replace(link);
        }
    </script>
    <?php endif; ?>
</body>
</html>
