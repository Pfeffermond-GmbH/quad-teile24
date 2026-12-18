<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr432q883wgvf;

use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('checkout')]
class PatchedCustomerDefinition extends CustomerDefinition
{
    protected function defineFields(): FieldCollection
    {
        $fields = parent::defineFields();

        foreach ($fields as $field) {
            if ($field->getPropertyName() !== 'hash') {
                continue;
            }

            $field->removeFlag(ApiAware::class);

            break;
        }

        return $fields;
    }
}
