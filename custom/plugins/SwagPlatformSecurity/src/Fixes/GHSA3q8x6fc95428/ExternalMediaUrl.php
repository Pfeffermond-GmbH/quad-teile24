<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA3q8x6fc95428;

use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('discovery')]
final class ExternalMediaUrl
{
    /**
     * The check of `MediaUploadService::isExternalUrl()`, which only exists from Shopware 6.7.9.0 on.
     */
    public static function isExternal(string $url): bool
    {
        return (bool) preg_match('/^https?:\/\/.+/', $url);
    }

    /**
     * Stricter than isExternal(): also rejects URLs that the filesystem would normalize onto a local path.
     *
     * Deliberate deviation from core: the request-level guards validate before the DAL strips tags (strip_tags() before
     * 6.7.16.0, HTMLPurifier since) and before `MediaCreationSubscriber` strips control characters plus high bytes (before
     * 6.7.10.0) or Unicode format characters. Rejecting `<` keeps both tag strippers from changing the value, so neither
     * `.<b>.</b>` nor `<![CDATA[..]]>` can become a dot segment. Core 6.7.16.1 is covered by its filesystem guards, which are not ported.
     */
    public static function isStrict(string $url): bool
    {
        $candidates = [
            $url,
            preg_replace('/[\x00-\x1F\x7F\p{Cf}]/u', '', $url),
            preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $url),
        ];

        foreach ($candidates as $candidate) {
            if (!\is_string($candidate) || !self::passesStrictChecks($candidate)) {
                return false;
            }
        }

        return true;
    }

    private static function passesStrictChecks(string $url): bool
    {
        if (!self::isExternal($url)) {
            return false;
        }

        // A `<` starts the DAL's tag stripping; Flysystem turns backslashes into separators and resolves dot segments
        if (str_contains($url, '<') || str_contains($url, '\\') || stripos($url, '%2e') !== false) {
            return false;
        }

        foreach (explode('/', $url) as $segment) {
            if ($segment === '.' || $segment === '..') {
                return false;
            }
        }

        $host = parse_url($url, \PHP_URL_HOST);

        return \is_string($host) && $host !== '';
    }
}
