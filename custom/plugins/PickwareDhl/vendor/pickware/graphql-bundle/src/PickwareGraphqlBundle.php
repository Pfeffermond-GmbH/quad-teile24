<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle;

use Pickware\AclBundle\PickwareAclBundle;
use Pickware\ApiErrorHandlingBundle\PickwareApiErrorHandlingBundle;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Pickware\GraphqlBundle\DependencyInjection\EntityExposureCompilerPass;
use Pickware\GraphqlBundle\DependencyInjection\GraphQLAccessScopeCompilerPass;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Pickware\GraphqlBundle\Mutation\MutationController;
use Pickware\GraphqlBundle\Query\QueryController;
use Pickware\GraphqlBundle\Schema\Documentation\EnumDescriptionProvider;
use Pickware\OAuthBundle\PickwareOAuthBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class PickwareGraphqlBundle extends Bundle
{
    public const ENTITY_EXPOSURE_TAG = 'pickware.graphql.entity_exposure';
    public const ENTITY_EXPOSURE_EXTENSION_TAG = 'pickware.graphql.entity_exposure_extension';
    public const INLINED_ASSOCIATION_EXTENSION_TAG = 'pickware.graphql.inlined_association_extension';
    public const MUTATION_CONTROLLER_TAG = 'pickware.graphql.mutation_controller';
    public const QUERY_CONTROLLER_TAG = 'pickware.graphql.query_controller';
    public const ACCESS_SCOPE_TAG = 'pickware.graphql.access_scope';
    public const ENUM_DESCRIPTION_PROVIDER_TAG = 'pickware.graphql.enum_description_provider';

    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareAclBundle::class,
        PickwareApiErrorHandlingBundle::class,
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
        PickwareFeatureFlagBundle::class,
        PickwareOAuthBundle::class,
    ];

    private static ?PickwareGraphqlBundle $instance = null;
    private static bool $registered = false;

    /**
     * @param Collection<Bundle> $bundleCollection
     */
    public static function register(Collection $bundleCollection): void
    {
        if (self::$registered && BundleRegistration::shouldSkipRepeatedRegistration(self::getInstance(), $bundleCollection)) {
            return;
        }

        $bundleCollection->add(self::getInstance());

        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::register($bundleCollection);
        }

        self::$registered = true;
    }

    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * The bundle itself ships no Doctrine migrations, but it has to forward
     * the call to its `ADDITIONAL_BUNDLES` so they can register theirs when
     * this bundle is included by a host plugin.
     */
    public static function registerMigrations(MigrationSource $migrationSource): void
    {
        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::registerMigrations($migrationSource);
        }
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/Resources/config'));

        $container->registerForAutoconfiguration(EntityExposure::class)
            ->addTag(self::ENTITY_EXPOSURE_TAG);
        $container->registerForAutoconfiguration(EntityExposureExtension::class)
            ->addTag(self::ENTITY_EXPOSURE_EXTENSION_TAG);
        $container->registerForAutoconfiguration(InlinedAssociationExposureExtension::class)
            ->addTag(self::INLINED_ASSOCIATION_EXTENSION_TAG);
        $container->registerForAutoconfiguration(MutationController::class)
            ->addTag(self::MUTATION_CONTROLLER_TAG);
        $container->registerForAutoconfiguration(QueryController::class)
            ->addTag(self::QUERY_CONTROLLER_TAG);
        $container->registerForAutoconfiguration(GraphQLAccessScope::class)
            ->addTag(self::ACCESS_SCOPE_TAG);
        $container->registerForAutoconfiguration(EnumDescriptionProvider::class)
            ->addTag(self::ENUM_DESCRIPTION_PROVIDER_TAG);

        $loader->load('services.yaml');

        $container->addCompilerPass(new EntityExposureCompilerPass());
        $container->addCompilerPass(new GraphQLAccessScopeCompilerPass());
    }

    public function shutdown(): void
    {
        parent::shutdown();

        self::$registered = false;
    }
}
