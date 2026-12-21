<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Resolver;

use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\GraphqlBundle\Schema\PriceObjectType;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\Field\PriceField;
use Shopware\Core\Framework\DataAbstractionLayer\Pricing\Price;
use Shopware\Core\Framework\DataAbstractionLayer\Pricing\PriceCollection;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for a DAL {@see PriceField}, flattening the
 * hydrated {@see PriceCollection} into the rows {@see PriceObjectType}
 * is served from. Wired in by {@see EntityTypeBuilder} for every
 * {@see FieldBlueprint} of kind {@see ScalarKind::PriceCollection}.
 *
 * `$currencyTypeName` is null only when the schema exposes no currencies
 * at all, and the raw DAL id is then handed out in place of a
 * {@see GlobalId}.
 */
#[Exclude]
final readonly class PriceCollectionFieldResolver
{
    public function __construct(
        private string $propertyName,
        private ?string $currencyTypeName,
    ) {}

    /**
     * @return list<array{currencyId: string, net: float, gross: float, linked: bool}>|null
     */
    public function __invoke(Entity $entity): ?array
    {
        $prices = $entity->get($this->propertyName);
        if (!$prices instanceof PriceCollection) {
            return null;
        }

        $rows = [];
        /** @var Price $price */
        foreach ($prices as $price) {
            $currencyId = $price->getCurrencyId();
            $rows[] = [
                'currencyId' => $this->currencyTypeName === null ? $currencyId : GlobalId::encode($this->currencyTypeName, $currencyId),
                'net' => $price->getNet(),
                'gross' => $price->getGross(),
                'linked' => $price->getLinked(),
            ];
        }

        return $rows;
    }
}
