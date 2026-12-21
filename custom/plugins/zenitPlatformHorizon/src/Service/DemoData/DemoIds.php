<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

/**
 * There is no tracking table: a record counts as demo data if its id is one of the ids derived
 * here. Import and cleanup both derive them from the same seeds, so this is the single place
 * where the seed formats live.
 */
final class DemoIds
{
    public const MEDIA_FOLDER_KEYS = ['product', 'category', 'manufacturer', 'cms'];

    // Media file names, which Shopware requires to be unique across all folders
    public const MEDIA_FILE_PREFIX = 'zen-';

    public static function generate(string $seed): string
    {
        return md5($seed);
    }

    // validate the spelled name for e.g. of properties to create ids from it without problems
    public static function slug(string $value): string
    {
        $value = strtr($value, [
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
            'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue',
        ]);
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? $value;

        return trim($value, '_');
    }

    public static function relativePath(string $path): string
    {
        return (string) preg_replace('#^.*/zen-demodata/[^/]+/#', '', $path);
    }

    // Seeds are the texts a media id is made from (see generate()): same file, same seed, same id.
    public static function fileMediaSeed(string $setName, string $path): string
    {
        return 'demo_media_' . $setName . ':' . self::relativePath($path);
    }

    public static function categoryMediaSeed(string $setName, string $categoryTechnicalName): string
    {
        return $setName . '_category_' . $categoryTechnicalName . '_image';
    }

    public static function cmsMediaSeed(string $setName, string $pageTechnicalName, string $key): string
    {
        return $setName . '_' . $pageTechnicalName . '_media_' . $key;
    }

    public static function datasheetSeed(string $setName): string
    {
        return 'demo_' . $setName . '_datasheet_one';
    }

    public static function unitId(string $code): string
    {
        return self::generate('demo_unit_' . $code);
    }

    public static function mediaFolderRootId(): string
    {
        return self::generate('demo_media_folder_demodata');
    }

    public static function mediaFolderRootConfigId(): string
    {
        return self::generate('demo_media_folder_config_demodata');
    }

    public static function mediaFolderId(string $key): string
    {
        return self::generate('demo_media_folder_' . $key);
    }

    public static function mediaFolderConfigId(string $key): string
    {
        return self::generate('demo_media_folder_config_' . $key);
    }
}