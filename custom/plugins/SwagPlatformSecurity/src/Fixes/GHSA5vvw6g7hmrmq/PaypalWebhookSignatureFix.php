<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA5vvw6g7hmrmq;

use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Swag\Security\Components\AbstractPayPalSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Package('checkout')]
class PaypalWebhookSignatureFix extends AbstractPayPalSecurityFix
{
    private const WEBHOOK_SERVICE = 'Swag\\PayPal\\Webhook\\WebhookService';

    public static function getTicket(): string
    {
        return 'GHSA-5vvw-6g7h-mrmq';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.8.0.0';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->setDefinition(PaypalWebhookSignatureValidator::class, new Definition(PaypalWebhookSignatureValidator::class, [
            new Reference(HttpClientInterface::class),
            new Reference('cache.app'),
            new Reference(ClockInterface::class),
        ]));

        $innerServiceId = self::WEBHOOK_SERVICE . '.inner';
        $decorator = new Definition(PaypalWebhookServiceDecorator::class, [
            new Reference($innerServiceId),
            new Reference(PaypalWebhookSignatureValidator::class),
            new Reference('request_stack'),
            new Reference('system_config.repository'),
            new Reference(SystemConfigService::class),
        ]);
        $decorator->setPublic(true);
        $decorator->setDecoratedService(self::WEBHOOK_SERVICE, $innerServiceId, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE);
        $container->setDefinition(PaypalWebhookServiceDecorator::class, $decorator);
    }
}
