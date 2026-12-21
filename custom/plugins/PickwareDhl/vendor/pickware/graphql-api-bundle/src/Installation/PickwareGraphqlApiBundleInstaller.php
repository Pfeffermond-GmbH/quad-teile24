<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Installation;

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\DefaultTranslationProvider;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlApiBundle\Acl\GraphqlApiIntegrationAclPrivileges;
use Pickware\GraphqlApiBundle\ApiToken\ApiTokenUsage;
use Pickware\GraphqlApiBundle\PickwareGraphqlCloudTransportProdFeatureFlag;
use Pickware\InstallationLibrary\AclRole\AclRolePrivilegeEnricher;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ContainerInterface;

class PickwareGraphqlApiBundleInstaller
{
    private AclRolePrivilegeEnricher $aclRolePrivilegeEnricher;
    private NotifyAboutServedApiVersionChangeInstallationStep $notifyAboutServedApiVersionChangeInstallationStep;

    private function __construct()
    {
        // Create an instance with ::initFromContainer()
    }

    public static function initFromContainer(ContainerInterface $container): self
    {
        $self = new self();

        $connection = $container->get(Connection::class);
        $entityManager = new EntityManager(
            container: $container,
            db: $connection,
            defaultTranslationProvider: new DefaultTranslationProvider($container, $connection),
            entityDefinitionQueryHelper: new EntityDefinitionQueryHelper(),
            definitionRegistry: $container->get(DefinitionInstanceRegistry::class),
        );
        $self->aclRolePrivilegeEnricher = new AclRolePrivilegeEnricher($entityManager);
        $self->notifyAboutServedApiVersionChangeInstallationStep = new NotifyAboutServedApiVersionChangeInstallationStep(
            $container->get(SystemConfigService::class),
            new FeatureFlagService(
                [new PickwareGraphqlCloudTransportProdFeatureFlag()],
                $container->get('event_dispatcher'),
            ),
            new ApiTokenUsage($connection),
            new ServedApiVersionChangeNotifier(
                $container->get('notification.repository'),
                $container->get('translator'),
                $connection,
            ),
        );

        return $self;
    }

    public function install(InstallContext $installContext): void
    {
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            GraphqlApiIntegrationAclPrivileges::getMappings(),
        );
    }

    public function onAfterActivate(InstallContext $installContext): void
    {
        $this->notifyAboutServedApiVersionChangeInstallationStep->execute($installContext->getContext());
    }
}
