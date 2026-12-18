<?php declare(strict_types=1);

namespace zenit\PlatformHorizon;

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

        if (version_compare($updateContext->getCurrentPluginVersion(), '5.4.0', '<')) {
            $customFieldRepository = $this->container->get('custom_field.repository');
            $customFieldSetRepository = $this->container->get('custom_field_set.repository');
            $customFields = new CustomFieldsHelper($customFieldRepository, $customFieldSetRepository);
            $customFields->getCustomFields($this->container, $updateContext->getContext());

            $this->setConfigDefaultsDetails($updateContext->getContext());
            $this->setConfigDefaultsDocuments($updateContext->getContext());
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
