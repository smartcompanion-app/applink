# applink

> One shareable link to all your app market listings: it opens the App Store on iPhones and iPads, Google Play on Android, optionally your Windows and Mac downloads, and a landing page everywhere else.

[![CI](https://github.com/smartcompanion-app/applink/actions/workflows/ci.yml/badge.svg)](https://github.com/smartcompanion-app/applink/actions/workflows/ci.yml)
[![release](https://img.shields.io/github/v/release/smartcompanion-app/applink?sort=semver)](https://github.com/smartcompanion-app/applink/releases)
[![image](https://img.shields.io/badge/image-ghcr.io-2496ed?logo=docker&logoColor=white)](https://github.com/smartcompanion-app/applink/pkgs/container/applink)
[![platforms](https://img.shields.io/badge/platforms-amd64%20%7C%20arm64-lightgrey.svg)](#-quick-start)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777bb4.svg)](composer.json)
[![license](https://img.shields.io/github/license/smartcompanion-app/applink.svg)](LICENSE)

<p align="center">
  <img src="docs/applink-hero.jpg" alt="applink: a single link that opens the App Store, Google Play, Microsoft Store or Mac App Store, depending on the device" width="100%">
</p>

## ✨ Features

 - 📱 **Automatic device detection**: sends users straight to the right store (Google Play or Apple App Store) based on their device, including iPads that identify as a Mac
 - 🖥️ **Desktop links**: optionally send Windows and Mac users to their own download, and everyone else to your website
 - 🪧 **Landing page**: devices without a link get a clean page with your app icon, title, description and badges for the App Store, Google Play, Microsoft Store and Mac App Store
 - 🔳 **QR code for computers**: the landing page shows a QR code of the link on computers, so visitors can open it on their phone. Generated on the server, without external services
 - 📣 **Campaign attribution**: add `?c=<campaign>` to the link, and installs show up per campaign in App Store Connect, Google Play Console and Partner Center
 - 💬 **Rich link previews**: Open Graph and Twitter Card tags give your link a proper preview in messengers and social media
 - 🗂️ **Many apps, one service**: one YAML file per app, no database, no admin UI
 - 🐳 **Easy deployment**: a single Docker image for `amd64` and `arm64` that runs as non-root and has a health check
 - 🔒 **Secure by default**: strict Content Security Policy, escaped output and validated configuration, with caching headers that keep CDNs from mixing up devices

## 💡 Use cases

 - **Marketing campaigns**: share a single link in emails, social media posts or ads
 - **Print materials**: one QR code for brochures, posters and flyers that works on every phone
 - **In-app recommendations**: let users share your app via messengers with a link that works for their friends, whatever phone they use

## Maintainers

| Maintainer  | GitHub                                      | Social                                                          |
| ----------- | ------------------------------------------- | --------------------------------------------------------------- |
| Stefan Huber | [stefanhuber](https://github.com/stefanhuber) | [Linkedin](https://www.linkedin.com/in/stefan-huber/) |

## 🚀 Quick start

Run the service with the example configuration from this repository:

```shell
git clone https://github.com/smartcompanion-app/applink.git && cd applink
docker run --rm -p 9080:80 -v "$(pwd)/docs/example_storage:/applink/storage:ro" ghcr.io/smartcompanion-app/applink
```

Open [http://localhost:9080/atlas-trails](http://localhost:9080/atlas-trails). A desktop browser shows the landing page; a phone is redirected to its app store.

<table>
  <tr>
    <th>Phone app, on a computer</th>
    <th>Desktop app, on a device without a link</th>
  </tr>
  <tr>
    <td>
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/landing-page-mobile-dark.jpg">
        <img src="docs/landing-page-mobile-light.jpg" alt="applink landing page with App Store and Google Play badges and a QR code" width="400">
      </picture>
    </td>
    <td>
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/landing-page-desktop-dark.jpg">
        <img src="docs/landing-page-desktop-light.jpg" alt="applink landing page with Microsoft Store and Mac App Store badges" width="400">
      </picture>
    </td>
  </tr>
</table>

On the left, the example app with `ios` and `android` links: a computer gets the store badges and a QR code to open the link on the phone. On the right, the same app with `windows` and `mac` links, as shown to a device without a link of its own, e.g. a Linux PC. Windows PCs and Macs are redirected to their store directly.

The image is published to the GitHub Container Registry as [`ghcr.io/smartcompanion-app/applink`](https://github.com/smartcompanion-app/applink/pkgs/container/applink). Tags follow the release version: `0.2.0` (exact), `0.2` (latest patch) and `latest`.

### Verify the image

Every image comes with a signed [SLSA build provenance](https://slsa.dev/provenance) attestation, which proves that it was built from this repository by its release workflow, and an SBOM. Check it with the [GitHub CLI](https://cli.github.com/) before deploying:

```shell
gh attestation verify oci://ghcr.io/smartcompanion-app/applink:0.2 -R smartcompanion-app/applink
```

### Docker Compose

```yaml
services:
  applink:
    image: ghcr.io/smartcompanion-app/applink:0.2
    ports:
      - "9080:80"
    volumes:
      - ./storage:/applink/storage:ro
    restart: unless-stopped
```

## Configuration

All configuration lives in a storage directory that is mounted into the container at `/applink/storage`:

```
storage/
├── configuration/
│   ├── myapp.yml        → https://applink.example.com/myapp
│   └── otherapp.yml     → https://applink.example.com/otherapp
└── icons/
    ├── myapp.png        → https://applink.example.com/icons/myapp.png
    └── otherapp.png
```

Each `.yml` file in `configuration/` is one app, and its filename is the path of the link. Identifiers may contain letters, digits, `-` and `_`. The query form `https://applink.example.com/?app=myapp` works too. Images in `icons/` are served as they are. Changes take effect immediately, without a restart.

### Example

A full example, the fictitious *Atlas Trails* app, is available in [`docs/example_storage`](docs/example_storage):

```yaml
links:
  ios: https://apps.apple.com/app/atlas-trails/id6450123456
  android: https://play.google.com/store/apps/details?id=app.atlastrails
page:
  base-url: http://localhost:9080
  title: Atlas Trails
  description: Discover 20,000 hiking trails with offline maps, live navigation and summit stories.
  background-color: 'radial-gradient(circle at 15% 20%, #34d399 0%, transparent 45%), radial-gradient(circle at 85% 85%, #0ea5e9 0%, transparent 50%), linear-gradient(135deg, #064e3b 0%, #0f172a 100%)'
  app-icon: atlas-trails.png
```

### Options

| Option | Required | Description |
| --- | --- | --- |
| `links.ios` | at least one platform | App Store link. iPhones, iPads and iPods are redirected here. |
| `links.android` | at least one platform | Google Play link. Android devices are redirected here. |
| `links.windows` | at least one platform | Microsoft Store link or download page. Windows PCs are redirected here. |
| `links.mac` | at least one platform | Mac App Store link or download page. Macs are redirected here. |
| `links.fallback` | no | Website for all devices without a link of their own, including phones. Without it, they see the landing page. |
| `campaign.apple-provider-token` | no | Provider token (`pt`) of your Apple developer account, needed for campaigns in the App Store and Mac App Store. See [Campaigns](#campaigns). |
| `page.title` | yes | App name, shown on the landing page and in link previews. |
| `page.description` | no | Short description for the landing page, search engines and link previews. |
| `page.app-icon` | no | Filename of the icon in `icons/`, used on the landing page, as favicon and as preview image. |
| `page.background-color` | no | Any CSS `background` value: a color, gradient or image, e.g. `url(https://example.com/bg.jpg) center / cover`. Images must be served over `https` (or from `icons/`). |
| `page.qr-code` | no | Show a QR code of the link on the landing page, only on computers (devices with a mouse). It contains `page.base-url`, or the URL of the request, and the campaign. Default `true`, set `false` to hide it. |
| `page.base-url` | no | Public URL of the service, e.g. `https://applink.example.com`. Link previews need absolute URLs, so set it if requests do not reach applink with the public host name. Without it, the URL is derived from the request (`Host` and `X-Forwarded-Proto`). |

Links have to be absolute `https` URLs. An invalid configuration is reported in the container log, and the link responds with an error page instead of a broken one.

### Campaigns

Add a campaign to the link with the `c` parameter, e.g. for a flyer:

```
https://applink.example.com/atlas-trails?c=autumn-flyer
```

applink passes the campaign on to the app market in the format it expects, so you see the installs per campaign in the statistics of the market:

| Link | Gets | Statistics |
| --- | --- | --- |
| Google Play | `referrer=utm_source=applink&utm_campaign=autumn-flyer` (encoded) | Google Play Console, and in the app with the Install Referrer API |
| App Store | `pt=<token>&ct=autumn-flyer&mt=8` | App Store Connect, App Analytics → Campaigns |
| Mac App Store | `pt=<token>&ct=autumn-flyer&mt=12` | App Store Connect |
| Microsoft Store | `cid=autumn-flyer` | Partner Center |
| Any other website | `utm_source=applink&utm_campaign=autumn-flyer` | Your web analytics |

Apple only attributes campaigns together with the provider token of your developer account. You find it in App Store Connect when you create a campaign link (the `pt` parameter of that link). Add it to the configuration, otherwise App Store links stay without campaign:

```yaml
campaign:
  apple-provider-token: 123456
```

Campaign names may contain up to 30 letters, digits, `-`, `_` and `.`. Other values are ignored, and the link works without campaign. The campaign is added to the redirect and to the store badges of the landing page, but not to the link preview.

### Environment variables

| Variable | Default | Description |
| --- | --- | --- |
| `APPLINK_STORAGE` | `/applink/storage` in the container, `storage/` of the checkout otherwise | Path of the storage directory, with `configuration/` and `icons/`. |

## How it works

| Request | Response |
| --- | --- |
| iPhone, iPad (iOS ≤ 12) or iPod with an `ios` link | `302` redirect to the App Store |
| Android device with an `android` link | `302` redirect to Google Play |
| Windows PC with a `windows` link | `302` redirect to that link |
| Mac, or iPad on iPadOS 13+ | Landing page, which forwards Macs to the `mac` link and iPads to the App Store with JavaScript, since these iPads identify as a Mac and can only be detected by their touch screen. `302` redirect if both have the same destination |
| Anything else, or no link for the platform | `302` redirect to the `fallback` link, or `200` landing page with store badges if there is none |
| Link preview or search engine crawler, detected with [Crawler-Detect](https://github.com/JayBizzle/Crawler-Detect) | `200` landing page instead of any redirect, also for crawlers with a phone user agent such as Googlebot Smartphone, so that link previews keep working |
| Unknown app | `404` error page |
| Invalid configuration | `500` error page, details in the container log (or the PHP-FPM log) |
| `/healthz` | `200 ok`, used by the Docker health check |

## Deployment

applink serves plain HTTP on port 80 and expects a reverse proxy or load balancer in front of it for TLS, for example Traefik, Caddy, nginx or a cloud load balancer. Forward the `Host` header and set `X-Forwarded-Proto`, or set `page.base-url` per app.

### Without Docker (nginx and PHP-FPM)

applink also runs directly on a server, next to other PHP applications. It needs PHP 8.4+ with PHP-FPM and the `mbstring` extension, Composer and nginx. Install a release and create the storage directory outside the checkout, so that updates leave it alone:

<!-- x-release-please-start-version -->
```shell
git clone --branch v0.4.0 https://github.com/smartcompanion-app/applink.git /var/www/applink
cd /var/www/applink && composer install --no-dev --classmap-authoritative
sudo mkdir -p /var/lib/applink/storage/configuration /var/lib/applink/storage/icons
```
<!-- x-release-please-end -->

Add a site to nginx from [`docs/example_nginx.conf`](docs/example_nginx.conf), e.g. with `sudo cp docs/example_nginx.conf /etc/nginx/sites-available/applink`, and adjust the server name, the three paths and the PHP-FPM socket.

It is the counterpart of the Caddyfile of the Docker image: only `public/` is served, app icons come straight from `storage/icons/`, and everything else goes to `public/index.php`. nginx sets `APPLINK_STORAGE` for PHP, which only needs to read the storage.

Enable the site with `sudo ln -s /etc/nginx/sites-available/applink /etc/nginx/sites-enabled/`, run `sudo nginx -t && sudo systemctl reload nginx`, and add TLS, e.g. with `sudo certbot --nginx -d links.example.com`. Errors are written to the PHP-FPM log. Turn off `display_errors` and `expose_php` in production, as the Docker image does.

To update, run `git fetch --tags && git checkout v<version>`, then `composer install --no-dev --classmap-authoritative` again and reload PHP-FPM, so that OPcache picks up the new code.

### Caching

App responses send `Vary: User-Agent` and `Cache-Control: no-store`. If you put a CDN in front of applink, keep those headers intact. Otherwise the CDN may send every visitor to the store of whoever opened the link first.

## Development

Requires PHP 8.4+ and Composer:

```shell
composer install
composer serve    # http://localhost:8080/atlas-trails with docs/example_storage
composer check    # code style, PHPStan and tests
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the project layout, testing and the release process.

## License

[BSD 2-Clause](LICENSE) © SmartCompanion
