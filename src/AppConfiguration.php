<?php

declare(strict_types=1);

namespace SmartCompanion;

/**
 * Validated configuration of a single app, read from `storage/configuration/<identifier>.yml`.
 */
final readonly class AppConfiguration
{
    public const PLATFORMS = ['ios', 'android', 'windows', 'mac'];

    /** `fallback` is used for devices without a link of their own */
    public const LINKS = [...self::PLATFORMS, 'fallback'];

    public const REGEX_APPLE_APP_STORE = '~^https://(apps|itunes)\.apple\.com/~i';
    public const REGEX_GOOGLE_PLAY = '~^https://play\.google\.com/~i';
    public const REGEX_MICROSOFT_STORE =
        '~^https://((apps|get)\.microsoft\.com/|www\.microsoft\.com/([a-z-]+/)?(store|p)/)~i';

    /**
     * @param array<'ios'|'android'|'windows'|'mac'|'fallback', string> $links
     */
    public function __construct(
        public string $identifier,
        public array $links,
        public string $title,
        public ?string $description = null,
        public ?string $baseUrl = null,
        public ?string $backgroundColor = null,
        public ?string $appIcon = null,
        public ?string $appleProviderToken = null,
        public bool $qrCode = true,
    ) {
    }

    /**
     * Creates the configuration from the parsed YAML file and validates it.
     *
     * @throws ConfigurationException
     */
    public static function fromArray(string $identifier, mixed $data): self
    {
        if (!is_array($data)) {
            throw new ConfigurationException("Configuration of app \"$identifier\" must be a YAML mapping");
        }

        $links = [];
        $rawLinks = $data['links'] ?? null;
        if (!is_array($rawLinks)) {
            throw new ConfigurationException("Configuration of app \"$identifier\" requires a \"links\" mapping");
        }
        foreach (self::LINKS as $name) {
            if (!isset($rawLinks[$name])) {
                continue;
            }
            $link = $rawLinks[$name];
            if (
                !is_string($link)
                || parse_url($link, PHP_URL_SCHEME) !== 'https'
                || (string) parse_url($link, PHP_URL_HOST) === ''
            ) {
                throw new ConfigurationException(
                    "Link \"links.$name\" of app \"$identifier\" must be an absolute https URL, "
                    . 'e.g. https://play.google.com/store/apps/details?id=com.example'
                );
            }
            $links[$name] = $link;
        }
        if (array_intersect(self::PLATFORMS, array_keys($links)) === []) {
            throw new ConfigurationException(
                "Configuration of app \"$identifier\" requires at least one of: links."
                . implode(', links.', self::PLATFORMS)
            );
        }

        $page = $data['page'] ?? [];
        if (!is_array($page)) {
            throw new ConfigurationException("Option \"page\" of app \"$identifier\" must be a mapping");
        }
        $title = self::optionalString($identifier, 'page', $page, 'title');
        if ($title === null) {
            throw new ConfigurationException("Configuration of app \"$identifier\" requires a \"page.title\"");
        }
        $baseUrl = self::optionalString($identifier, 'page', $page, 'base-url');
        $qrCode = $page['qr-code'] ?? true;
        if (!is_bool($qrCode)) {
            throw new ConfigurationException("Option \"page.qr-code\" of app \"$identifier\" must be true or false");
        }

        $campaign = $data['campaign'] ?? [];
        if (!is_array($campaign)) {
            throw new ConfigurationException("Option \"campaign\" of app \"$identifier\" must be a mapping");
        }
        $appleProviderToken = $campaign['apple-provider-token'] ?? null;
        if (is_int($appleProviderToken)) {
            $appleProviderToken = (string) $appleProviderToken;
        }
        if (
            $appleProviderToken !== null
            && (!is_string($appleProviderToken) || !preg_match('/^[0-9]+$/', $appleProviderToken))
        ) {
            throw new ConfigurationException(
                "Option \"campaign.apple-provider-token\" of app \"$identifier\" must be a number"
            );
        }

        return new self(
            identifier: $identifier,
            links: $links,
            title: $title,
            description: self::optionalString($identifier, 'page', $page, 'description'),
            baseUrl: $baseUrl !== null ? rtrim($baseUrl, '/') : null,
            backgroundColor: self::optionalString($identifier, 'page', $page, 'background-color'),
            appIcon: self::optionalString($identifier, 'page', $page, 'app-icon'),
            appleProviderToken: $appleProviderToken,
            qrCode: $qrCode,
        );
    }

    /**
     * Whether the `mac` link points to the Mac App Store and not to a download page.
     */
    public function hasMacAppStoreLink(): bool
    {
        return preg_match(self::REGEX_APPLE_APP_STORE, $this->links['mac'] ?? '') === 1;
    }

    /**
     * Whether the `windows` link points to the Microsoft Store and not to a download page.
     */
    public function hasMicrosoftStoreLink(): bool
    {
        return preg_match(self::REGEX_MICROSOFT_STORE, $this->links['windows'] ?? '') === 1;
    }

    /**
     * @param array<mixed> $options
     * @throws ConfigurationException
     */
    private static function optionalString(string $identifier, string $section, array $options, string $key): ?string
    {
        $value = $options[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new ConfigurationException("Option \"$section.$key\" of app \"$identifier\" must be a string");
        }
        return $value;
    }
}
