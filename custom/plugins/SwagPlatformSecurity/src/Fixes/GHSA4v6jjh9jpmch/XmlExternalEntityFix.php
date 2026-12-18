<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v6jjh9jpmch;

use Shopware\Core\Framework\App\Manifest\ManifestFactory;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Symfony's XmlUtils parses with validateOnParse, so libxml fetches an external DTD or entity
 * before Symfony rejects the document type. The extension upload is the way in: core reads XML files
 * of the uploaded archive before and after extracting it, so ExtensionUploadDoctypeListener refuses an
 * archive with a document type in any XML file before the upload starts.
 * The manifest factory refuses a manifest with a document type as well, because some services, like the
 * app secret rotation, read the manifest of an app installed before the fix again on request.
 */
#[Package('framework')]
class XmlExternalEntityFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-4v6j-jh9j-pmch';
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
        if (!$container->hasDefinition(ManifestFactory::class)) {
            return;
        }

        $definition = $container->getDefinition(ManifestFactory::class);

        if (\in_array($definition->getClass(), [null, ManifestFactory::class], true)) {
            $definition->setClass(GuardedManifestFactory::class);
            $definition->addMethodCall('setDoctypeGuard', [new Reference(XmlDoctypeGuard::class)]);
        }
    }
}
