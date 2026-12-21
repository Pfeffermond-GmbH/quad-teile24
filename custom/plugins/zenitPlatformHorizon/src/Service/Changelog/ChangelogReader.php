<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Changelog;

/**
 * Reads the changelog of the plugin and returns the versions of its latest minor line,
 * e.g. 5.10.1 and 5.10.0 when 5.10.1 is the top entry.
 */
class ChangelogReader
{
    private const DEFAULT_FILE = 'CHANGELOG.md';

    private const LOCALE_FILES = [
        'de-DE' => 'CHANGELOG_de-DE.md',
    ];

    // entry type (any language) => type key the Administration translates
    private const TYPES = [
        'feature' => 'feature',
        'funktion' => 'feature',
        'optimization' => 'optimization',
        'optimierung' => 'optimization',
        'bugfix' => 'bugfix',
        'compatibility' => 'compatibility',
        'kompatibilität' => 'compatibility',
        'accessibility' => 'accessibility',
        'barrierefreiheit' => 'accessibility',
        'breaking change' => 'breaking',
        'info' => 'info',
    ];

    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? \dirname(__DIR__, 3);
    }

    /**
     * @return list<array{version: string, entries: list<array{type: string|null, text: string, tags: list<string>}>}>
     */
    public function read(string $locale): array
    {
        $file = $this->directory . '/' . (self::LOCALE_FILES[$locale] ?? self::DEFAULT_FILE);
        $lines = is_file($file) ? file($file, \FILE_IGNORE_NEW_LINES) : false;

        if ($lines === false) {
            return [];
        }

        $versions = [];
        $line = null;
        $current = null;

        foreach ($lines as $row) {
            if (preg_match('/^#\s+(\d+)\.(\d+)\.\d+\s*$/', $row, $match) === 1) {
                $minorLine = $match[1] . '.' . $match[2];
                $line ??= $minorLine;

                // everything below the first version of another minor line is older
                if ($minorLine !== $line) {
                    break;
                }

                $versions[] = ['version' => trim(substr($row, 1)), 'entries' => []];
                $current = array_key_last($versions);

                continue;
            }

            if ($current !== null && preg_match('/^[-–]\s+(.+)$/u', $row, $match) === 1) {
                $versions[$current]['entries'][] = $this->parseEntry($match[1]);
            }
        }

        return $versions;
    }

    /**
     * @return array{type: string|null, text: string, tags: list<string>}
     */
    private function parseEntry(string $entry): array
    {
        $type = null;

        if (preg_match('/^([\p{L} ]{3,20}):\s+(.+)$/u', $entry, $match) === 1) {
            $type = self::TYPES[mb_strtolower($match[1])] ?? null;

            if ($type !== null) {
                $entry = $match[2];
            }
        }

        $tags = [];

        // "| Pro-Version | Cloud Version" at the end of an entry marks the editions it is for
        if (preg_match('/^(.*?)((?:\s\|\s(?:Pro|Cloud)[^|]*)+)$/u', $entry, $match) === 1) {
            $entry = $match[1];
            $tags = array_values(array_filter(array_map('trim', explode('|', $match[2]))));
        }

        return ['type' => $type, 'text' => trim($entry), 'tags' => $tags];
    }
}
