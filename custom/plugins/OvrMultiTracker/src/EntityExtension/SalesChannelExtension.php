<?php

namespace OvrMultiTracker\EntityExtension;

use OvrMultiTracker\Entity\SalesChannelExtendedAnalytics\SalesChannelExtendedAnalyticsDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

class SalesChannelExtension extends EntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            (new OneToOneAssociationField('salesChannelExtendedAnalytics', 'id', 'sales_channel_id', SalesChannelExtendedAnalyticsDefinition::class, false))
        );
    }


    public function getEntityName(): string
    {
        return SalesChannelDefinition::ENTITY_NAME;
    }
}