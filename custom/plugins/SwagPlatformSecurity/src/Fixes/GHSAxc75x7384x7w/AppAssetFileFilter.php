<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Shopware\Core\Framework\Log\Package;

/**
 * Decides which files an app may publish into the public filesystem.
 *
 * Apps are not allowed to publish executable files or web server configuration
 * into the document root. Extensions configured in shopware.filesystem.allowed_extensions
 * stay publishable as long as they are not executable.
 *
 * @internal
 */
#[Package('framework')]
class AppAssetFileFilter
{
    /**
     * Static web asset extensions that apps need for public and theme bundles.
     *
     * @var list<string>
     */
    private const PUBLIC_ASSET_EXTENSIONS = [
        'css',
        'js',
        'mjs',
        'cjs',
        'map',
        'json',
        'wasm',
        'webmanifest',
        'woff',
        'woff2',
        'ttf',
        'otf',
        'eot',
        'ico',
        // pdf.js viewer data files shipped by app themes (e.g. CMap tables and viewer localization).
        'bcmap',
        'properties',
    ];

    /**
     * Extensions that web servers or runtimes may execute or interpret as configuration,
     * also when placed before another extension (for example image.php.jpg under Apache).
     *
     * @var array<string, true>
     */
    private const EXECUTABLE_EXTENSIONS = [
        'php' => true,
        'php3' => true,
        'php4' => true,
        'php5' => true,
        'php7' => true,
        'php8' => true,
        'phtml' => true,
        'phtm' => true,
        'phar' => true,
        'phps' => true,
        'pht' => true,
        'pgif' => true,
        'shtml' => true,
        'shtm' => true,
        'stm' => true,
        'cgi' => true,
        'fcgi' => true,
        'pl' => true,
        'py' => true,
        'rb' => true,
        'sh' => true,
        'bash' => true,
        'jsp' => true,
        'jspx' => true,
        'asp' => true,
        'aspx' => true,
        'cfm' => true,
        'cfc' => true,
        'ashx' => true,
        'asmx' => true,
        'asa' => true,
        'cer' => true,
        'cshtml' => true,
        'inc' => true,
        'htaccess' => true,
        'htpasswd' => true,
        'ini' => true,
        'config' => true,
        'env' => true,
        'exe' => true,
        'dll' => true,
        'bat' => true,
        'cmd' => true,
        'com' => true,
        'msi' => true,
        'ps1' => true,
        'vbs' => true,
        'wsf' => true,
        'scr' => true,
        'swf' => true,
    ];

    /**
     * @var array<string, true>
     */
    private const FORBIDDEN_FILENAMES = [
        '.htaccess' => true,
        '.htpasswd' => true,
        '.user.ini' => true,
        'web.config' => true,
    ];

    /**
     * @var array<string, true>
     */
    private readonly array $allowedExtensions;

    /**
     * @param list<string> $allowedExtensions
     */
    public function __construct(array $allowedExtensions = [])
    {
        $allowed = [];
        foreach ([...self::PUBLIC_ASSET_EXTENSIONS, ...$allowedExtensions] as $extension) {
            $normalized = mb_strtolower(trim($extension, ". \t\n\r\0\x0B"));
            if ($normalized === '' || isset(self::EXECUTABLE_EXTENSIONS[$normalized])) {
                continue;
            }

            $allowed[$normalized] = true;
        }

        $this->allowedExtensions = $allowed;
    }

    public function isPublishable(string $path): bool
    {
        $normalizedPath = str_replace('\\', '/', $path);
        if (\in_array('..', explode('/', $normalizedPath), true)) {
            return false;
        }

        $baseName = basename($normalizedPath);
        if ($baseName === '' || str_starts_with($baseName, '.')) {
            return false;
        }

        $lower = mb_strtolower($baseName);
        if (isset(self::FORBIDDEN_FILENAMES[$lower])) {
            return false;
        }

        $parts = explode('.', $lower);
        if (\count($parts) < 2) {
            return false;
        }

        array_shift($parts);
        foreach ($parts as $index => $part) {
            $part = trim($part);
            if ($part === '' || isset(self::EXECUTABLE_EXTENSIONS[$part])) {
                return false;
            }

            $parts[$index] = $part;
        }

        $extension = $parts[\count($parts) - 1];

        return isset($this->allowedExtensions[$extension]);
    }
}
