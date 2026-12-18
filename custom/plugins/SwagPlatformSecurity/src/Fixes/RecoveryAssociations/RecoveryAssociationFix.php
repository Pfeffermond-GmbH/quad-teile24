<?php declare(strict_types=1);

namespace Swag\Security\Fixes\RecoveryAssociations;

use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\User\UserDefinition;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
#[Package('framework')]
class RecoveryAssociationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'HARDENING-RECOVERY-ASSOCIATIONS';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        foreach ([
            UserDefinition::class => 'recoveryUser',
            CustomerDefinition::class => 'recoveryCustomer',
        ] as $definitionClass => $association) {
            // The sales-channel registry uses separate definitions cloned before service decoration.
            foreach ([$definitionClass, 'sales_channel_definition.' . $definitionClass] as $serviceId) {
                $id = self::class . '.' . $serviceId;

                $container->register($id, $definitionClass)
                    ->setPublic(true)
                    ->setDecoratedService($serviceId)
                    ->setFactory([self::class, 'removeIncomingAssociation'])
                    ->setArguments([new Reference($id . '.inner'), $association]);
            }
        }
    }

    public static function removeIncomingAssociation(EntityDefinition $definition, string $association): EntityDefinition
    {
        // Return the original instance to preserve other definition patches and extensions.
        $definition->getFields()->remove($association);

        return $definition;
    }
}
