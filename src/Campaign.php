<?php

declare(strict_types=1);

namespace SmartCompanion;

/**
 * Adds the campaign of an applink (`?c=<campaign>`) to the links, in the format each app market expects,
 * so that installs can be attributed in the market's own statistics.
 */
class Campaign
{
    public const QUERY_PARAMETER = 'c';
    public const UTM_SOURCE = 'applink';

    /** Apple allows at most 30 characters for the campaign token */
    public const REGEX_CAMPAIGN = '/^[A-Za-z0-9._-]{1,30}$/';

    public static function isValid(string $campaign): bool
    {
        return preg_match(self::REGEX_CAMPAIGN, $campaign) === 1;
    }

    /**
     * @template T of string
     * @param array<T, string> $links
     * @return array<T, string>
     */
    public function apply(array $links, string $campaign, ?string $appleProviderToken = null): array
    {
        foreach ($links as $name => $link) {
            $links[$name] = $this->applyToLink($name, $link, $campaign, $appleProviderToken);
        }
        return $links;
    }

    public function applyToLink(string $name, string $link, string $campaign, ?string $appleProviderToken): string
    {
        if (preg_match(AppConfiguration::REGEX_GOOGLE_PLAY, $link)) {
            // Google Play passes the referrer on to the app (Install Referrer API) and the Play Console
            return self::withQuery($link, [
                'referrer' => self::buildQuery(['utm_source' => self::UTM_SOURCE, 'utm_campaign' => $campaign]),
            ]);
        }
        if (preg_match(AppConfiguration::REGEX_APPLE_APP_STORE, $link)) {
            // Apple attributes campaigns only together with the provider token of the developer account
            if ($appleProviderToken === null) {
                return $link;
            }
            return self::withQuery($link, [
                'pt' => $appleProviderToken,
                'ct' => $campaign,
                'mt' => $name === 'mac' ? '12' : '8',
            ]);
        }
        if (preg_match(AppConfiguration::REGEX_MICROSOFT_STORE, $link)) {
            return self::withQuery($link, ['cid' => $campaign]);
        }
        return self::withQuery($link, ['utm_source' => self::UTM_SOURCE, 'utm_campaign' => $campaign]);
    }

    /**
     * Sets query parameters of a URL, replacing existing ones with the same name and keeping all others as they are.
     *
     * @param array<string, string> $parameters
     */
    public static function withQuery(string $url, array $parameters): string
    {
        $fragment = '';
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }
        $parts = explode('?', $url, 2);
        $query = $parts[1] ?? '';

        $pairs = array_filter(
            explode('&', $query),
            fn (string $pair): bool => $pair !== ''
                && !array_key_exists(urldecode(explode('=', $pair, 2)[0]), $parameters)
        );
        $pairs[] = self::buildQuery($parameters);

        return $parts[0] . '?' . implode('&', $pairs) . $fragment;
    }

    /**
     * @param array<string, string> $parameters
     */
    public static function buildQuery(array $parameters): string
    {
        $pairs = [];
        foreach ($parameters as $key => $value) {
            $pairs[] = rawurlencode($key) . '=' . rawurlencode($value);
        }
        return implode('&', $pairs);
    }
}
