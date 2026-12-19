<?php

declare(strict_types=1);

namespace SmartCompanion;

/**
 * Validated configuration of a single app, read from `storage/configuration/<identifier>.yml`.
 */
final readonly class AppConfiguration
{
    public const PLATFORMS = ['ios', 'android', 'windows', 'mac'];
    public const STORE_SCHEMES = ['https', 'http', 'itms-apps', 'market'];
    public const WEB_SCHEMES = ['https', 'http'];

    /** Allowed URL schemes per link, `fallback` is used for devices without a link of their own */
    public const LINK_SCHEMES = [
        'ios' => self::STORE_SCHEMES,
        'android' => self::STORE_SCHEMES,
        'windows' => self::WEB_SCHEMES,
        'mac' => self::WEB_SCHEMES,
        'fallback' => self::WEB_SCHEMES,
    ];

    public const REGEX_MAC_APP_STORE = '~^https?://(apps|itunes)\.apple\.com/~i';
    public const REGEX_MICROSOFT_STORE =
        '~^https?://((apps|get)\.microsoft\.com/|www\.microsoft\.com/([a-z-]+/)?(store|p)/)~i';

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
        foreach (self::LINK_SCHEMES as $name => $schemes) {
            if (!isset($rawLinks[$name])) {
                continue;
            }
            $link = $rawLinks[$name];
            if (!is_string($link) || !in_array(parse_url($link, PHP_URL_SCHEME), $schemes, true)) {
                throw new ConfigurationException(
                    "Link \"links.$name\" of app \"$identifier\" must be an absolute URL using one of: "
                    . implode(', ', $schemes)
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
        $title = self::optionalString($identifier, $page, 'title');
        if ($title === null) {
            throw new ConfigurationException("Configuration of app \"$identifier\" requires a \"page.title\"");
        }
        $baseUrl = self::optionalString($identifier, $page, 'base-url');

        return new self(
            identifier: $identifier,
            links: $links,
            title: $title,
            description: self::optionalString($identifier, $page, 'description'),
            baseUrl: $baseUrl !== null ? rtrim($baseUrl, '/') : null,
            backgroundColor: self::optionalString($identifier, $page, 'background-color'),
            appIcon: self::optionalString($identifier, $page, 'app-icon'),
        );
    }

    /**
     * Whether the `mac` link points to the Mac App Store and not to a download page.
     */
    public function hasMacAppStoreLink(): bool
    {
        return preg_match(self::REGEX_MAC_APP_STORE, $this->links['mac'] ?? '') === 1;
    }

    /**
     * Whether the `windows` link points to the Microsoft Store and not to a download page.
     */
    public function hasMicrosoftStoreLink(): bool
    {
        return preg_match(self::REGEX_MICROSOFT_STORE, $this->links['windows'] ?? '') === 1;
    }

    /**
     * @param array<mixed> $page
     * @throws ConfigurationException
     */
    private static function optionalString(string $identifier, array $page, string $key): ?string
    {
        $value = $page[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new ConfigurationException("Option \"page.$key\" of app \"$identifier\" must be a string");
        }
        return $value;
    }
}
