<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr73gj67fwc4x;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\EntityProtectionCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\ReadProtection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\WriteProtection;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\User\Aggregate\UserRecovery\UserRecoveryDefinition;

/**
 * @internal
 */
#[Package('framework')]
class UserRecoveryExtension extends EntityExtension
{
    public function getEntityName(): string
    {
        return UserRecoveryDefinition::ENTITY_NAME;
    }

    public function extendProtections(EntityProtectionCollection $protections): void
    {
        // The generic CRUD API and the sync API write and read in Context::CRUD_API_SCOPE, so leaving that
        // scope out locks the recovery records down for every Admin API caller, administrators included.
        // Context::SYSTEM_SCOPE covers the anonymous recovery routes and Context::USER_SCOPE keeps
        // UserRecoveryService usable for an authenticated caller, which is why both stay allowed.
        $protections->add(new ReadProtection(Context::SYSTEM_SCOPE, Context::USER_SCOPE));
        $protections->add(new WriteProtection(Context::SYSTEM_SCOPE, Context::USER_SCOPE));
    }
}
