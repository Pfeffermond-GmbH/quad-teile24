<?php declare(strict_types=1);

namespace zenit\PlatformHorizon;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Media\Subscriber\MediaDeletionSubscriber;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Framework\ThemeInterface;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;
use zenit\PlatformHorizon\Core\CustomFieldsHelper;
use zenit\PlatformHorizon\Service\Font\ZenFontFolderService;
use zenit\PlatformHorizon\Service\Font\ZenLegacyFontUpdateNotifier;
use zenit\PlatformHorizon\Service\Font\ZenThemeFontService;

class zenitPlatformHorizon extends Plugin implements ThemeInterface
{
    private const THEME_INSTANCE = 'horizon';

    public function getThemeConfigPath(): string
    {
        return 'theme.json';
    }

    public function install(InstallContext $installContext): void
    {
        parent::install($installContext);

        $customFieldRepository = $this->container->get('custom_field.repository');
        $customFieldSetRepository = $this->container->get('custom_field_set.repository');
        $customFields = new CustomFieldsHelper($customFieldRepository, $customFieldSetRepository);
        $customFields->getCustomFields($this->container, $installContext->getContext());

        $this->setConfigDefaultsDetails($installContext->getContext());
        $this->setConfigDefaultsDocuments($installContext->getContext());
    }

    public function update(UpdateContext $updateContext): void
    {
        parent::update($updateContext);

        if (version_compare($updateContext->getCurrentPluginVersion(), '5.7.0', '<')) {
            $customFieldRepository = $this->container->get('custom_field.repository');
            $customFieldSetRepository = $this->container->get('custom_field_set.repository');
            $customFields = new CustomFieldsHelper($customFieldRepository, $customFieldSetRepository);
            $customFields->getCustomFields($this->container, $updateContext->getContext());

            $this->setConfigDefaultsDetails($updateContext->getContext());
            $this->setConfigDefaultsDocuments($updateContext->getContext());
        }
    }

    public function postUpdate(UpdateContext $updateContext): void
    {
        parent::postUpdate($updateContext);

        // a failed notice must not abort the update
        try {
            (new ZenLegacyFontUpdateNotifier(
                $this->container->get(Connection::class),
                $this->container->get('notification.repository')
            ))->notify($updateContext->getContext());
        } catch (\Throwable) {
        }
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        $customFieldRepository = $this->container->get('custom_field.repository');
        $customFieldSetRepository = $this->container->get('custom_field_set.repository');
        $customFields = new CustomFieldsHelper($customFieldRepository, $customFieldSetRepository);
        $customFields->deleteCustomFields($uninstallContext->getContext());

        $this->removeFonts($uninstallContext);

        // not a field of config.xml, so Shopware does not remove it with the plugin configuration
        $this->container->get(SystemConfigService::class)->delete(ZenThemeFontService::LEGACY_IMPORT_THEME_IDS_CONFIG_PATH);
    }

    /**
     * @param ContainerBuilder $container
     * @throws \Exception
     */
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $loader = new XmlFileLoader($container, new FileLocator($this->getPath() . '/Core/Content/DependencyInjection'));
        $loader->load('services.xml');
    }

    /**
     * Removes the media folder "Fonts" with all fonts, unless another zenit extension is installed that shares it
     */
    private function removeFonts(UninstallContext $uninstallContext): void
    {
        $connection = $this->container->get(Connection::class);
        $context = $uninstallContext->getContext();

        $isShared = $connection->fetchOne(
            'SELECT 1 FROM `plugin` WHERE `name` LIKE :prefix AND `name` NOT LIKE :self AND `installed_at` IS NOT NULL LIMIT 1',
            ['prefix' => 'zenitPlatform%', 'self' => $this->getName() . '%']
        );

        if ($isShared) {
            return;
        }

        $root = $connection->fetchAssociative(
            'SELECT LOWER(HEX(`folder`.`id`)) AS `id`, `folder`.`media_folder_configuration_id` AS `configurationId`
            FROM `media_folder` `folder`
            INNER JOIN `media_default_folder` `default` ON `default`.`id` = `folder`.`default_folder_id`
            WHERE `default`.`entity` = :entity',
            ['entity' => ZenFontFolderService::DEFAULT_FOLDER_ENTITY]
        );

        if ($root !== false) {
            // all levels below "Fonts": deleting a folder only detaches the media of its subfolders
            $folderIds = [$root['id']];
            $parentIds = $folderIds;

            while ($parentIds !== []) {
                $parentIds = $connection->fetchFirstColumn(
                    'SELECT LOWER(HEX(`id`)) FROM `media_folder` WHERE LOWER(HEX(`parent_id`)) IN (:ids)',
                    ['ids' => $parentIds],
                    ['ids' => ArrayParameterType::STRING]
                );
                $folderIds = [...$folderIds, ...$parentIds];
            }

            // the files are deleted synchronously, as the message queue may not be processed in time or at all
            $context->addState(MediaDeletionSubscriber::SYNCHRONE_FILE_DELETE);

            $mediaIds = $connection->fetchFirstColumn(
                'SELECT LOWER(HEX(`id`)) FROM `media` WHERE LOWER(HEX(`media_folder_id`)) IN (:ids)',
                ['ids' => $folderIds],
                ['ids' => ArrayParameterType::STRING]
            );

            if ($mediaIds !== []) {
                $this->container->get('media.repository')->delete(array_map(static fn (string $id): array => ['id' => $id], $mediaIds), $context);
            }

            $this->container->get('media_folder.repository')->delete([['id' => $root['id']]], $context);
            $connection->executeStatement('DELETE FROM `media_folder_configuration` WHERE `id` = :id', ['id' => $root['configurationId']]);
        }

        $connection->executeStatement(
            'DELETE FROM `media_default_folder` WHERE `entity` = :entity',
            ['entity' => ZenFontFolderService::DEFAULT_FOLDER_ENTITY]
        );
    }

    private function setConfigDefaultsDocuments($context): void
    {
        $customFieldTechnicalNames = [
            'zenit_' . self::THEME_INSTANCE . '_datasheet_one',
            'zenit_' . self::THEME_INSTANCE . '_datasheet_two',
            'zenit_' . self::THEME_INSTANCE . '_datasheet_three'
        ];

        $this->setConfigDefaults($customFieldTechnicalNames, 'zenitPlatformHorizon.config.productDatasheetsCustomFields', $context);
    }

    private function setConfigDefaultsDetails($context): void
    {
        $customFieldTechnicalNames = [
            'zenit_' . self::THEME_INSTANCE . '_custom_details_1',
            'zenit_' . self::THEME_INSTANCE . '_custom_details_2',
            'zenit_' . self::THEME_INSTANCE . '_custom_details_3'
        ];

        $this->setConfigDefaults($customFieldTechnicalNames, 'zenitPlatformHorizon.config.productDetailsCustomFields', $context);
    }

    private function setConfigDefaults(array $customFieldTechnicalNames, $configKey, $context): void
    {
        $customFieldRepository = $this->container->get('custom_field.repository');
        $customFieldSetRepository = $this->container->get('custom_field_set.repository');
        $customFields = new CustomFieldsHelper($customFieldRepository, $customFieldSetRepository);

        $customFieldIds = $customFields->getCustomFieldIdsByName($customFieldTechnicalNames, $context);

        $systemConfigService = $this->container->get(SystemConfigService::class);

        if ($systemConfigService->get($configKey) === null) {
            $systemConfigService->set($configKey, $customFieldIds);
        }
    }
}
