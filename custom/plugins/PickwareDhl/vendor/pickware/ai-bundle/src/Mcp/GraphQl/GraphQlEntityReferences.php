<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl;

use GraphQL\Type\Schema;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\GraphqlBundle\Schema\GraphQLTypeNameResolver;
use Pickware\GraphqlBundle\Schema\InvalidGlobalIdException;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\Uuid\Uuid;

class GraphQlEntityReferences
{
    public function __construct(
        private readonly EntityExposureRegistry $exposures,
        private readonly DefinitionInstanceRegistry $definitions,
        private readonly GraphQLTypeNameResolver $typeNames,
    ) {}

    /** @return array<string, string> */
    public function collect(mixed $data, Schema $schema): array
    {
        $entities = [];
        foreach ($this->exposures->exposures() as $definitionClass => $exposure) {
            $entity = $this->definitions->get($definitionClass)->getEntityName();
            $type = $this->typeNames->typeNameForEntity($entity, $exposure->typeName());
            if ($schema->hasType($type)) {
                $entities[$type] = $entity;
            }
        }
        $references = [];
        $visit = function(mixed $value) use (&$visit, &$references, $entities): void {
            if (is_array($value)) {
                foreach ($value as $child) {
                    $visit($child);
                }
            } elseif (is_string($value)) {
                try {
                    $id = GlobalId::decode($value);
                } catch (InvalidGlobalIdException) {
                    return;
                }
                if (isset($entities[$id['typeName']]) && Uuid::isValid($id['id'])) {
                    $references[$value] = 'urn:pw:' . $entities[$id['typeName']] . ':' . $id['id'];
                }
            }
        };
        $visit($data);

        return $references;
    }
}
