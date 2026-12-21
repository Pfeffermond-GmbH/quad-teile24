<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation;

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\DefaultTranslationProvider;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Installation\DocumentUninstaller as PickwareDocumentUninstaller;
use Pickware\DocumentBundle\Installation\PickwareDocumentTypeInstaller;
use Pickware\InstallationLibrary\AclRole\AclRolePrivilegeEnricher;
use Pickware\InstallationLibrary\CustomFieldSet\CustomFieldSetInstaller;
use Pickware\InstallationLibrary\DocumentType\DocumentTypeInstaller;
use Pickware\InstallationLibrary\SystemConfig\SystemConfigUninstaller;
use Pickware\ShippingBundle\Acl\EndOfDayReportAclPrivileges;
use Pickware\ShippingBundle\Acl\ShippingCustomerAclPrivileges;
use Pickware\ShippingBundle\Acl\ShippingOrderAclPrivileges;
use Pickware\ShippingBundle\Acl\ShippingProductAclPrivileges;
use Pickware\ShippingBundle\Acl\ShippingSettingsAclPrivileges;
use Pickware\ShippingBundle\CarrierConfiguration\LegacyCarrierConfigurationMigrator;
use Pickware\ShippingBundle\Config\CommonShippingConfig;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\Installation\Documents\AddressLabelDocumentType;
use Pickware\ShippingBundle\Installation\Documents\CommercialInvoiceDocumentType;
use Pickware\ShippingBundle\Installation\Documents\CustomsDeclarationDocumentType;
use Pickware\ShippingBundle\Installation\Documents\EndOfDayReportDocumentType;
use Pickware\ShippingBundle\Installation\Documents\OtherDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ReturnLabelQrCodeDocumentType;
use Pickware\ShippingBundle\Installation\Documents\ShippingLabelDocumentType;
use Pickware\ShippingBundle\Installation\Documents\StampDocumentType;
use Pickware\ShippingBundle\Installation\Documents\WaybillDocumentType;
use Pickware\ShippingBundle\Installation\Steps\ActivateCentralCarrierConfigurationInstallationStep;
use Pickware\ShippingBundle\Installation\Steps\InstallOrderDocumentTypesInstallationStep;
use Pickware\ShippingBundle\Installation\Steps\RestartCountrySpecificTariffNumberBackfillInstallationStep;
use Pickware\ShippingBundle\Installation\Steps\TriggerCountrySpecificTariffNumberBackfillInstallationStep;
use Pickware\ShippingBundle\Installation\Steps\TriggerOrderReturnTrackingCodeBackfillInstallationStep;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationManufacturerCustomFieldSet;
use Pickware\ShippingBundle\ParcelHydration\DangerousGoodsCustomFieldSet;
use Pickware\ShippingBundle\ParcelHydration\OrderCustomsInformationCustomFieldSet;
use Pickware\ShippingBundle\Privacy\DataTransferAgreementCustomFieldSet;
use Pickware\ShippingBundle\Shipment\ReturnTrackingCodesCustomFieldSet;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class PickwareShippingBundleInstaller
{
    private const BUNDLE_CONFIG_DOMAIN = 'PickwareShippingBundle.config';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly PickwareDocumentUninstaller $pickwareDocumentUninstaller,
        private readonly CustomFieldSetInstaller $customFieldSetInstaller,
        private readonly PickwareDocumentTypeInstaller $pickwareDocumentTypeInstaller,
        private readonly SystemConfigUninstaller $systemConfigUninstaller,
        private readonly AclRolePrivilegeEnricher $aclRolePrivilegeEnricher,
        private readonly MessageBusInterface $messageBus,
        private readonly InstallOrderDocumentTypesInstallationStep $installOrderDocumentTypesInstallationStep,
        private readonly ActivateCentralCarrierConfigurationInstallationStep $activateCentralCarrierConfigurationInstallationStep,
        private readonly Connection $connection,
    ) {}

    public static function createFromContainer(ContainerInterface $container): self
    {
        /** @var Connection $connection */
        $connection = $container->get(Connection::class);
        /** @var DefinitionInstanceRegistry $definitionRegistry */
        $definitionRegistry = $container->get(DefinitionInstanceRegistry::class);
        /** @var SystemConfigService $systemConfigService */
        $systemConfigService = $container->get(SystemConfigService::class);
        /** @var MessageBusInterface $messageBus */
        $messageBus = $container->get('messenger.default_bus');
        $defaultTranslationProvider = new DefaultTranslationProvider($container, $connection);
        $entityManager = new EntityManager(
            container: $container,
            db: $connection,
            defaultTranslationProvider: $defaultTranslationProvider,
            entityDefinitionQueryHelper: new EntityDefinitionQueryHelper(),
            definitionRegistry: $definitionRegistry,
        );

        return new self(
            $systemConfigService,
            PickwareDocumentUninstaller::createForContainer($container),
            new CustomFieldSetInstaller($entityManager),
            new PickwareDocumentTypeInstaller($connection),
            new SystemConfigUninstaller($connection),
            new AclRolePrivilegeEnricher($entityManager),
            $messageBus,
            new InstallOrderDocumentTypesInstallationStep(new DocumentTypeInstaller($entityManager)),
            new ActivateCentralCarrierConfigurationInstallationStep(new LegacyCarrierConfigurationMigrator($connection)),
            $connection,
        );
    }

    /**
     * Named after the lifecycle phase it runs in: this installer is invoked from the bundle's onAfterActivate(), i.e.
     * after Shopware rebuilt the DI container with the plugin active. That is what makes it safe to dispatch messages
     * here - during the plugin's install() the bundle's own message handlers would not exist yet.
     */
    public function onAfterActivate(InstallContext $installContext): void
    {
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new ShippingLabelDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new ReturnLabelDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new ReturnLabelQrCodeDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new AddressLabelDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new CustomsDeclarationDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new CommercialInvoiceDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new WaybillDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new StampDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new OtherDocumentType());
        $this->pickwareDocumentTypeInstaller->ensureDocumentType(new EndOfDayReportDocumentType());
        $this->installOrderDocumentTypesInstallationStep->install($installContext->getContext());
        $this->customFieldSetInstaller->installCustomFieldSet(
            new CustomsInformationCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->customFieldSetInstaller->installCustomFieldSet(
            new CustomsInformationManufacturerCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->customFieldSetInstaller->installCustomFieldSet(
            new DangerousGoodsCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->customFieldSetInstaller->installCustomFieldSet(
            new DataTransferAgreementCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->customFieldSetInstaller->installCustomFieldSet(
            new OrderCustomsInformationCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->customFieldSetInstaller->installCustomFieldSet(
            new ReturnTrackingCodesCustomFieldSet(),
            $installContext->getContext(),
        );
        $this->upsertDefaultConfiguration();
        $this->activateCentralCarrierConfigurationInstallationStep->execute();
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            ShippingOrderAclPrivileges::getMappings(),
        );
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            ShippingProductAclPrivileges::getMappings(),
        );
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            EndOfDayReportAclPrivileges::getMappings(),
        );
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            ShippingCustomerAclPrivileges::getMappings(),
        );
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            ShippingSettingsAclPrivileges::getMappings(),
        );
        (new RestartCountrySpecificTariffNumberBackfillInstallationStep(
            $this->systemConfigService,
            $this->messageBus,
        ))->execute();
        (new TriggerCountrySpecificTariffNumberBackfillInstallationStep(
            $this->systemConfigService,
            $this->messageBus,
        ))->execute();
        (new TriggerOrderReturnTrackingCodeBackfillInstallationStep(
            $this->systemConfigService,
            $this->connection,
            $this->messageBus,
        ))->execute();
    }

    public function uninstall(Context $context): void
    {
        $this->systemConfigUninstaller->uninstallConfigDomain(CommonShippingConfig::CONFIG_DOMAIN);
        $this->systemConfigUninstaller->uninstallConfigDomain(self::BUNDLE_CONFIG_DOMAIN);
        $this->pickwareDocumentUninstaller->removeDocumentType(ShippingLabelDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(ReturnLabelDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(ReturnLabelQrCodeDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(AddressLabelDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(CustomsDeclarationDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(CommercialInvoiceDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(WaybillDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(StampDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(OtherDocumentType::TECHNICAL_NAME);
        $this->pickwareDocumentUninstaller->removeDocumentType(EndOfDayReportDocumentType::TECHNICAL_NAME);
    }

    private function upsertDefaultConfiguration(): void
    {
        $shippingConfigService = new ConfigService($this->systemConfigService);
        $currentConfig = $shippingConfigService->getConfigForSalesChannel(
            CommonShippingConfig::CONFIG_DOMAIN,
            null,
        );
        $defaultConfig = CommonShippingConfig::createDefault();
        $defaultConfig->apply(new CommonShippingConfig($currentConfig));
        $shippingConfigService->saveConfigForSalesChannel($defaultConfig->getConfig(), null);
    }
}
