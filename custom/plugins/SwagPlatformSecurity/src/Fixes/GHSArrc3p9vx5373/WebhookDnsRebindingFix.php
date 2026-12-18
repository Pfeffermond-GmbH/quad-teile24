<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSArrc3p9vx5373;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

#[Package('framework')]
class WebhookDnsRebindingFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-rrc3-p9vx-5373';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        if (!$container->hasParameter('shopware.app_system.allowed_private_ip_addresses')) {
            $container->setParameter('shopware.app_system.allowed_private_ip_addresses', []);
        }

        foreach ([
            'webhook' => ['shopware.webhook.guzzle', PinningWebhookHttpClient::WEBHOOK_MODE],
            'app_system' => ['shopware.app_system.guzzle', PinningWebhookHttpClient::APP_SYSTEM_MODE],
        ] as $name => [$service, $mode]) {
            if (!$container->has($service)) {
                continue;
            }

            $id = PinningWebhookHttpClient::class . '.' . $name;
            $decorator = new Definition(PinningWebhookHttpClient::class, [
                new Reference($id . '.inner'),
                new Reference(WebhookTargetValidator::class),
                $mode,
            ]);
            $decorator->setDecoratedService($service);
            $container->setDefinition($id, $decorator);
        }
    }
}
