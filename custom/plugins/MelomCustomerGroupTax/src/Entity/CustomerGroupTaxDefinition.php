<?php

declare(strict_types=1);

namespace Melomate\CustomerGroupTax\Entity;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Tax\TaxDefinition;

class CustomerGroupTaxDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'melom_customer_group_tax';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('customer_group_id', 'customerGroupId'))->addFlags(new PrimaryKey(), new Required()),
            new FkField('tax_id', 'taxId', TaxDefinition::class),
            (new BoolField('force_tax', 'forceTax'))->addFlags(new ApiAware()),
            new OneToOneAssociationField(
                'tax',
                'tax_id',
                'id',
                TaxDefinition::class,
                false
            )
        ]);
    }
}
