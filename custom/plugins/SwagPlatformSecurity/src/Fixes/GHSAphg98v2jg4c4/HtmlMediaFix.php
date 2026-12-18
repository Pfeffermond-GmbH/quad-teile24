<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAphg98v2jg4c4;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
#[Package('discovery')]
class HtmlMediaFix extends AbstractSecurityFix implements CompilerPassInterface
{
    public static function getTicket(): string
    {
        return 'GHSA-phg9-8v2j-g4c4';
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
        // Configuration parameters and optional services exist only after extensions have loaded.
        $container->addCompilerPass(new self(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);
    }

    public function process(ContainerBuilder $container): void
    {
        $extensions = $container->getParameter('shopware.filesystem.allowed_extensions');
        \assert(\is_array($extensions));
        $container->setParameter('shopware.filesystem.allowed_extensions', array_values(array_filter($extensions, static fn (string $extension): bool => strtolower($extension) !== 'html')));

        if (!$container->hasParameter('shopware.security.private_media_csp')) {
            $container->setParameter('shopware.security.private_media_csp', 'script-src \'none\'; object-src \'none\'; frame-src \'none\'; base-uri \'none\'; form-action \'none\'');
        }

        $presignedService = 'Shopware\Core\Content\Media\Upload\PresignedMediaUploadService';
        if (class_exists($presignedService)) {
            $container->setDefinition(PresignedUploadDecorator::class, (new Definition(PresignedUploadDecorator::class))
                ->setDecoratedService($presignedService)
                ->setArguments([new Reference(PresignedUploadDecorator::class . '.inner'), new Reference(ActiveContentTypeValidator::class)])
                ->addTag('swag.security.fix', ['ticket' => self::class]));
        }
    }
}
