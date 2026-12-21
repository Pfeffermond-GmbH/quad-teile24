<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\Installation;

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\DefaultTranslationProvider;
use Pickware\DalBundle\EntityManager;
use Pickware\InstallationLibrary\AclRole\AclRolePrivilegeEnricher;
use Pickware\ShopwareMailBundle\Acl\PickwareShopwareMailBundleAclPrivileges;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Symfony\Component\DependencyInjection\ContainerInterface;

class PickwareShopwareMailBundleInstaller
{
    private AclRolePrivilegeEnricher $aclRolePrivilegeEnricher;

    private function __construct() {}

    public static function initFromContainer(ContainerInterface $container): self
    {
        $self = new self();

        $connection = $container->get(Connection::class);
        $defaultTranslationProvider = new DefaultTranslationProvider($container, $connection);
        $entityManager = new EntityManager(
            container: $container,
            db: $connection,
            defaultTranslationProvider: $defaultTranslationProvider,
            entityDefinitionQueryHelper: new EntityDefinitionQueryHelper(),
            definitionRegistry: $container->get(DefinitionInstanceRegistry::class),
        );
        $self->aclRolePrivilegeEnricher = new AclRolePrivilegeEnricher($entityManager);

        return $self;
    }

    public function install(InstallContext $installContext): void
    {
        $this->aclRolePrivilegeEnricher->ensureAdditionalPrivileges(
            $installContext->getContext(),
            PickwareShopwareMailBundleAclPrivileges::getMappings(),
        );
    }
}
