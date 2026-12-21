<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

/**
 * The fonts that come with the theme: the options of the font selects in the theme.json,
 * their files lie in app/storefront/dist/assets/font/<slug>/<slug>-<style>.woff2
 *
 * @phpstan-type ThemeFont array{value: string, name: string, fallback: string, slug: string, hasPreview: bool}
 */
class ZenThemeFontCatalog
{
    private const THEME_CONFIG = __DIR__ . '/../../Resources/theme.json';

    private const FONT_DIR = __DIR__ . '/../../Resources/app/storefront/dist/assets/font';

    private const SELECT_FIELDS = ['zen-font-family-base-default', 'zen-font-family-headline-default'];

    /**
     * @return list<ThemeFont>
     */
    public function getFonts(): array
    {
        $config = json_decode((string) file_get_contents(self::THEME_CONFIG), true);
        $fonts = [];

        foreach (self::SELECT_FIELDS as $field) {
            foreach ($config['config']['fields'][$field]['custom']['options'] ?? [] as $option) {
                $value = $option['value'] ?? null;

                if (!\is_string($value) || $value === 'custom' || isset($fonts[$value])) {
                    continue;
                }

                // "'Rubik', sans-serif [300, regular, 500]"
                $families = array_map(static fn (string $part): string => trim($part, " '\""), explode(',', explode('[', $value)[0]));
                $slug = self::slug($families[0]);

                $fonts[$value] = [
                    'value' => $value,
                    'name' => $families[0],
                    'fallback' => $families[\count($families) - 1],
                    'slug' => $slug,
                    'hasPreview' => $this->getPreviewFile($slug) !== null,
                ];
            }
        }

        usort($fonts, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $fonts;
    }

    /**
     * Path of the file of the regular style, or the first upright style, null if the font has no file of its own
     */
    public function getPreviewFile(string $slug): ?string
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }

        $files = glob(self::FONT_DIR . '/' . $slug . '/' . $slug . '-*.woff2') ?: [];
        $upright = array_values(array_filter($files, static fn (string $file): bool => !str_contains(basename($file), 'italic')));

        foreach ($upright as $file) {
            if (basename($file, '.woff2') === $slug . '-regular') {
                return $file;
            }
        }

        return $upright[0] ?? null;
    }

    private static function slug(string $name): string
    {
        return mb_strtolower(str_replace(' ', '-', $name));
    }
}
