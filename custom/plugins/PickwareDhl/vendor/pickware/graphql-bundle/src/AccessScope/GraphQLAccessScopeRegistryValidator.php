<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

/**
 * Integrity checks for the {@see GraphQLAccessScope} registry, applied at
 * container compile time and again at registry build time so a hot-reloaded
 * service container produces the same diagnostic surface as a cold boot.
 *
 * Validation is deliberately limited to internal consistency:
 *  - non-empty technical names,
 *  - unique technical names and unique scope classes,
 *  - non-empty read / write ACL lists with no internal duplicates,
 *  - a deprecated replacement points to an existing non-deprecated scope.
 *
 * Technical-name format and ACL privilege existence in Shopware are NOT
 * validated. Access scopes may carry any Shopware privilege string,
 * including custom or non-DAL privileges.
 */
final class GraphQLAccessScopeRegistryValidator
{
    /**
     * @param iterable<GraphQLAccessScope> $scopes
     */
    public function validate(iterable $scopes): void
    {
        /** @var list<GraphQLAccessScope> $materialised */
        $materialised = [];
        /** @var array<string, list<class-string<GraphQLAccessScope>>> $classesByTechnicalName */
        $classesByTechnicalName = [];
        /** @var array<class-string<GraphQLAccessScope>, true> $seenClasses */
        $seenClasses = [];

        foreach ($scopes as $scope) {
            $class = $scope::class;
            if (isset($seenClasses[$class])) {
                throw GraphQLAccessScopeRegistryException::duplicateScopeClass($class);
            }
            $seenClasses[$class] = true;

            $technicalName = $scope->technicalName();
            if ($technicalName === '') {
                throw GraphQLAccessScopeRegistryException::emptyTechnicalName($class);
            }

            $readAcl = $scope->readAclPrivileges();
            if ($readAcl === []) {
                throw GraphQLAccessScopeRegistryException::emptyReadAclList($class);
            }
            $seenRead = [];
            foreach ($readAcl as $privilege) {
                if (isset($seenRead[$privilege])) {
                    throw GraphQLAccessScopeRegistryException::duplicateReadAcl($class, $privilege);
                }
                $seenRead[$privilege] = true;
            }

            $writeAcl = $scope->writeAclPrivileges();
            if ($writeAcl === []) {
                throw GraphQLAccessScopeRegistryException::emptyWriteAclList($class);
            }
            $seenWrite = [];
            foreach ($writeAcl as $privilege) {
                if (isset($seenWrite[$privilege])) {
                    throw GraphQLAccessScopeRegistryException::duplicateWriteAcl($class, $privilege);
                }
                $seenWrite[$privilege] = true;
            }

            $classesByTechnicalName[$technicalName][] = $class;
            $materialised[] = $scope;
        }

        foreach ($classesByTechnicalName as $technicalName => $classes) {
            if (count($classes) > 1) {
                throw GraphQLAccessScopeRegistryException::duplicateTechnicalName($technicalName, $classes);
            }
        }

        $this->validateReplacements($materialised);
    }

    /**
     * @param list<GraphQLAccessScope> $scopes
     */
    private function validateReplacements(array $scopes): void
    {
        $byTechnicalName = [];
        foreach ($scopes as $scope) {
            $byTechnicalName[$scope->technicalName()] = $scope;
        }

        foreach ($scopes as $scope) {
            $replacement = $scope->replacementTechnicalName();
            if ($replacement === null) {
                continue;
            }

            $target = $byTechnicalName[$replacement] ?? null;
            if ($target === null) {
                throw GraphQLAccessScopeRegistryException::unknownReplacement($scope::class, $replacement);
            }

            if ($target->deprecated()) {
                throw GraphQLAccessScopeRegistryException::deprecatedReplacement($scope::class, $replacement);
            }
        }
    }
}
