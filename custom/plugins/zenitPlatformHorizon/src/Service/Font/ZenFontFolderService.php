<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Media\Aggregate\MediaFolder\MediaFolderCollection;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Content\Media\MediaService;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Every subfolder of the media folder "Fonts" is one font family, the folder name is the font name.
 */
class ZenFontFolderService
{
    final public const DEFAULT_FOLDER_ENTITY = 'zen_font';

    // a font that is installed on the devices of the visitors, without files of its own
    final public const CUSTOM_FIELD_SYSTEM = 'zen_font_system';

    final public const CONTENT_TYPES = [
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
    ];

    /**
     * @param EntityRepository<MediaFolderCollection> $mediaFolderRepository
     * @param EntityRepository<MediaCollection> $mediaRepository
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly EntityRepository $mediaFolderRepository,
        private readonly EntityRepository $mediaRepository,
        private readonly MediaService $mediaService,
    ) {
    }

    public function findFontFolderId(string $name): ?string
    {
        $id = $this->connection->fetchOne(
            'SELECT LOWER(HEX(`folder`.`id`))
            FROM `media_folder` `folder`
            INNER JOIN `media_folder` `root` ON `root`.`id` = `folder`.`parent_id`
            INNER JOIN `media_default_folder` `default` ON `default`.`id` = `root`.`default_folder_id`
            WHERE `default`.`entity` = :entity AND `folder`.`name` = :name',
            ['entity' => self::DEFAULT_FOLDER_ENTITY, 'name' => $name]
        );

        return $id === false ? null : (string) $id;
    }

    /**
     * @param array<string, mixed> $customFields
     */
    public function createFontFolder(string $name, Context $context, array $customFields = []): string
    {
        $root = $this->getRootFolder() ?? $this->createRootFolder();

        $id = Uuid::randomHex();

        $this->mediaFolderRepository->create([[
            'id' => $id,
            'name' => $name,
            'parentId' => $root['id'],
            'configurationId' => $root['configurationId'],
            'useParentConfiguration' => true,
            'customFields' => $customFields ?: null,
        ]], $context);

        return $id;
    }

    /**
     * @return array{id: string, configurationId: string}|null
     */
    private function getRootFolder(): ?array
    {
        $root = $this->connection->fetchAssociative(
            'SELECT LOWER(HEX(`folder`.`id`)) AS `id`, LOWER(HEX(`folder`.`media_folder_configuration_id`)) AS `configurationId`
            FROM `media_folder` `folder`
            INNER JOIN `media_default_folder` `default` ON `default`.`id` = `folder`.`default_folder_id`
            WHERE `default`.`entity` = :entity',
            ['entity' => self::DEFAULT_FOLDER_ENTITY]
        );

        return $root === false ? null : $root;
    }

    /**
     * Creates the media folder "Fonts" with the first font, it is shared with the other zenit extensions
     *
     * @return array{id: string, configurationId: string}
     */
    private function createRootFolder(): array
    {
        $defaultFolderId = $this->connection->fetchOne(
            'SELECT LOWER(HEX(`id`)) FROM `media_default_folder` WHERE `entity` = :entity',
            ['entity' => self::DEFAULT_FOLDER_ENTITY]
        );
        $now = (new \DateTime())->format(Defaults::STORAGE_DATE_TIME_FORMAT);

        if ($defaultFolderId === false) {
            $defaultFolderId = Uuid::randomHex();
            $this->connection->insert('media_default_folder', [
                'id' => Uuid::fromHexToBytes($defaultFolderId),
                'entity' => self::DEFAULT_FOLDER_ENTITY,
                'created_at' => $now,
            ]);
        }

        $root = ['id' => Uuid::randomHex(), 'configurationId' => Uuid::randomHex()];

        $this->connection->insert('media_folder_configuration', [
            'id' => Uuid::fromHexToBytes($root['configurationId']),
            'create_thumbnails' => 0,
            'private' => 0,
            'created_at' => $now,
        ]);

        $this->connection->insert('media_folder', [
            'id' => Uuid::fromHexToBytes($root['id']),
            'default_folder_id' => Uuid::fromHexToBytes((string) $defaultFolderId),
            'name' => 'Fonts',
            'media_folder_configuration_id' => Uuid::fromHexToBytes($root['configurationId']),
            'use_parent_configuration' => 0,
            'created_at' => $now,
        ]);

        return $root;
    }

    final public const CUSTOM_FIELD_SUBSET = 'zen_font_subset';

    final public const CUSTOM_FIELD_UNICODE_RANGE = 'zen_font_unicode_range';

    /**
     * File name that encodes weight (or weight range), style and subset, e.g. "Open-Sans-300-800italic-latin"
     */
    public static function buildFileName(string $fontName, int $weightMin, int $weightMax, string $style, ?string $subset = null): string
    {
        $slug = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $fontName), '-');
        $weight = $weightMin === $weightMax ? (string) $weightMin : $weightMin . '-' . $weightMax;

        return $slug . '-' . $weight . ($style === 'italic' ? 'italic' : '') . ($subset ? '-' . $subset : '');
    }

    /**
     * File names are unique across all media, so a counter is appended on collision.
     *
     * @param array<string, string> $customFields
     */
    public function saveFile(string $blob, string $extension, string $folderId, string $fileName, Context $context, array $customFields = []): string
    {
        $mediaId = Uuid::randomHex();
        $this->mediaRepository->create([[
            'id' => $mediaId,
            'private' => false,
            'mediaFolderId' => $folderId,
            'customFields' => $customFields ?: null,
        ]], $context);

        for ($attempt = 1; ; ++$attempt) {
            try {
                return $this->mediaService->saveFile($blob, $extension, self::CONTENT_TYPES[$extension], $attempt === 1 ? $fileName : $fileName . '-' . $attempt, $context, null, $mediaId, false);
            } catch (\Throwable $e) {
                if (!$e instanceof MediaException || $e->getErrorCode() !== MediaException::MEDIA_DUPLICATED_FILE_NAME || $attempt >= 20) {
                    $this->mediaRepository->delete([['id' => $mediaId]], $context);

                    throw $e;
                }
            }
        }
    }

    /**
     * Deleting a media folder only detaches its files, so they are deleted explicitly
     */
    public function deleteFontFolder(string $folderId, Context $context): void
    {
        $mediaIds = $this->connection->fetchFirstColumn(
            'SELECT LOWER(HEX(`id`)) FROM `media` WHERE `media_folder_id` = :id',
            ['id' => Uuid::fromHexToBytes($folderId)]
        );

        if ($mediaIds !== []) {
            $this->mediaRepository->delete(array_map(static fn (string $id): array => ['id' => $id], $mediaIds), $context);
        }

        $this->mediaFolderRepository->delete([['id' => $folderId]], $context);
    }
}
