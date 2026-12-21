<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AclBundle\Acl;

use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\AclBundle\FeaturePermission\FeaturePermissionsService;
use Pickware\DalBundle\Translation;

class AdminAclConfigurationFactory
{
    public function __construct(
        private readonly FeaturePermissionsService $featurePermissionsService,
        private readonly AclRoleFactory $aclRoleFactory,
    ) {}

    /**
     * @return array{translations: array<string, array<string, mixed>>, permissions: list<array<string, mixed>>}
     */
    public function createConfiguration(): array
    {
        $translations = [];
        $permissions = [];
        foreach ($this->featurePermissionsService->getFeatureCategories() as $category) {
            // Prefix the category name with 'pickware_acl_' to allow identifying the category in the admin
            $parentName = 'pickware_acl_' . $category->getTechnicalName();
            foreach (Translation::REQUIRED_LOCALES as $locale) {
                $translations[$locale] ??= [
                    'parents' => [],
                ];
                $translations[$locale]['parents'][$parentName] = $category
                    ->getTranslatedName()
                    ->getTranslation($locale);
            }

            foreach ($category->getFeaturePermissions() as $featurePermission) {
                $this->addFeaturePermission(
                    $featurePermission,
                    $parentName,
                    0,
                    $translations,
                    $permissions,
                );
            }
        }

        return [
            'translations' => $translations,
            'permissions' => $permissions,
        ];
    }

    /**
     * Emits the permission and, indented below it, its child permissions. A child is a row of its own, so it carries
     * its own privileges and its own checkbox; only the depth is presentational.
     *
     * @param array<string, mixed> $translations
     * @param list<array<string, mixed>> $permissions
     */
    private function addFeaturePermission(
        FeaturePermission $featurePermission,
        string $parentName,
        int $depth,
        array &$translations,
        array &$permissions,
        ?FeaturePermission $parentFeaturePermission = null,
    ): void {
        foreach (Translation::REQUIRED_LOCALES as $locale) {
            $translations[$locale][$featurePermission->getTechnicalName()] = [
                'label' => $featurePermission->getTranslatedName()->getTranslation($locale),
            ];
        }

        $permission = [
            'key' => $featurePermission->getTechnicalName(),
            'parent' => $parentName,
            'roles' => $this->createFeatureRoles($featurePermission, $parentFeaturePermission),
            'category' => 'permissions',
            'pickwareAclIsFeaturePermission' => true,
        ];
        if ($depth > 0) {
            $permission['pickwareAclFeaturePermissionDepth'] = $depth;
        }
        $childFeaturePermissions = $featurePermission->getChildFeaturePermissions();
        if (!empty($childFeaturePermissions)) {
            $permission['pickwareAclChildFeaturePermissions'] = array_map(
                fn(FeaturePermission $childFeaturePermission) => $childFeaturePermission->getTechnicalName(),
                $childFeaturePermissions,
            );
        }
        $permissions[] = $permission;

        foreach ($childFeaturePermissions as $childFeaturePermission) {
            $this->addFeaturePermission(
                $childFeaturePermission,
                $parentName,
                $depth + 1,
                $translations,
                $permissions,
                $featurePermission,
            );
        }
    }

    /**
     * A nested feature permission depends on the one it is nested in, so a role that holds a child always holds its
     * parent: the parent privilege is what a migration adding a new child anchors on.
     *
     * @return array<string, array{privileges: array<int, string>, dependencies: array<int, string>}>
     */
    private function createFeatureRoles(
        FeaturePermission $featurePermission,
        ?FeaturePermission $parentFeaturePermission = null,
    ): array {
        $dependencyFeaturePermissions = $featurePermission->getDependencies();
        if ($parentFeaturePermission !== null) {
            $dependencyFeaturePermissions[] = $parentFeaturePermission;
        }

        $dependencies = [
            ...$this->aclRoleFactory->createShopwarePermissionRolePrivileges($featurePermission),
            ...array_merge(
                [],
                ...array_map(
                    fn(FeaturePermission $dependency) => $this->aclRoleFactory->createShopwarePermissionRolePrivileges($dependency),
                    $dependencyFeaturePermissions,
                ),
            ),
        ];

        return array_combine(
            AclRoleFactory::SHOPWARE_PERMISSION_ROLES,
            array_map(
                fn(string $role) => [
                    'privileges' => $this->aclRoleFactory->createFeaturePermissionPrivileges($featurePermission),
                    'dependencies' => $dependencies,
                ],
                AclRoleFactory::SHOPWARE_PERMISSION_ROLES,
            ),
        );
    }
}
