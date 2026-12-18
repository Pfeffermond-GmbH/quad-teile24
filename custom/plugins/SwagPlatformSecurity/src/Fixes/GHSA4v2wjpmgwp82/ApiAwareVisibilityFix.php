<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\DataAbstractionLayer\DefinitionValidator;
use Shopware\Core\Framework\DataAbstractionLayer\Search\RequestCriteriaBuilder;
use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[Package('framework')]
class ApiAwareVisibilityFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-4v2w-jpmg-wp82';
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
        $container->getDefinition(DefinitionValidator::class)->setClass(PatchedDefinitionValidator::class);
        $container->getDefinition(RequestCriteriaBuilder::class)->setClass(PatchedRequestCriteriaBuilder::class);
        $container->getDefinition('api.request_criteria_builder')->setClass(PatchedRequestCriteriaBuilder::class);

        $container->addCompilerPass(new AttributeEntityDefinitionCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 0);
    }
}
