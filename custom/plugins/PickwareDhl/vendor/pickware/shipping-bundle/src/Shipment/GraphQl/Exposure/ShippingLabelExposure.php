<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\GraphQl\Exposure;

use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Exposure\AbstractEntityExposure;
use Pickware\GraphqlBundle\Exposure\AddedScalarField;
use Pickware\GraphqlBundle\Exposure\KeysetColumn;
use Pickware\GraphqlBundle\Exposure\KeysetDirection;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Pickware\ShippingBundle\Shipment\GraphQl\AccessScope\ShippingLabelsAccessScope;
use Pickware\ShippingBundle\Shipment\GraphQl\Mutation\ShippingLabelMutationController;
use Pickware\ShippingBundle\Shipment\GraphQl\Resolver\ShippingLabelDocumentsResolver;
use Pickware\ShippingBundle\Shipment\GraphQl\Resolver\ShippingLabelTrackingCodesResolver;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;

final class ShippingLabelExposure extends AbstractEntityExposure
{
    // Nullable so the EntityExposureCompilerPass can instantiate the exposure with `new`; DI provides it at runtime.
    public function __construct(
        private readonly ?ShippingLabelDocumentsResolver $labelDocumentsResolver = null,
    ) {}

    public function definition(): string
    {
        return ShipmentDefinition::class;
    }

    public function typeName(): string
    {
        return 'ShippingLabel';
    }

    public function description(): string
    {
        return 'A shipping label created with a carrier, together with the tracking codes the carrier assigned to its parcels.';
    }

    public function fieldDescriptions(): array
    {
        return [
            'id' => 'ID of the shipping label.',
            'carrier' => 'Technical name of the carrier the shipping label was created with, e.g. `dhl` or `gls`.',
            'cancelled' => 'True when the shipping label was cancelled with the carrier. Cancelled shipping labels stay listed.',
            'isReturnShipment' => 'True for a return label, i.e. a label for a parcel sent back to the merchant.',
            'trackingCodes' => 'Tracking codes of the shipping label\'s parcels: a list of objects with the keys `trackingCode`, `trackingUrl` (null when the carrier offers no tracking page) and `direction` (`outgoing` for a parcel to the customer, `incoming` for a parcel back to the merchant).',
            'labelDocuments' => 'Documents the carrier issued for the shipping label, e.g. the label itself and customs documents: a list of objects with the keys `documentType`, `fileName` (may be null) and `downloadUrl`. The download URL is a path on the shop\'s API that serves the PDF without authentication, so it can be handed on, e.g. to the customer for a return label.',
            'createdAt' => 'Timestamp the shipping label was created.',
            'updatedAt' => 'Timestamp the shipping label was last changed, e.g. when it was cancelled.',
        ];
    }

    public function readAccessScopes(): array
    {
        return [ShippingLabelsAccessScope::class];
    }

    /**
     * @return list<string>
     */
    public function hiddenFields(): array
    {
        return [
            'shipmentBlueprint',
            'metaInformation',
            'cashOnDeliveryEnabled',
            'carrier',
            'trackingCodes',
            'documents',
            'salesChannelId',
            'salesChannel',
        ];
    }

    public function renamedFields(): array
    {
        return ['carrierTechnicalName' => 'carrier'];
    }

    /**
     * @return array<string, AddedScalarField>
     */
    public function addedScalarFields(): array
    {
        return [
            'trackingCodes' => new AddedScalarField(
                graphqlName: 'trackingCodes',
                kind: ScalarKind::Json,
                nonNull: true,
                resolver: new ShippingLabelTrackingCodesResolver(),
                eagerLoad: ShippingLabelTrackingCodesResolver::EAGER_LOAD,
            ),
            'labelDocuments' => new AddedScalarField(
                graphqlName: 'labelDocuments',
                kind: ScalarKind::Json,
                nonNull: true,
                resolver: $this->labelDocumentsResolver ?? new ShippingLabelDocumentsResolver(),
                eagerLoad: ShippingLabelDocumentsResolver::EAGER_LOAD,
            ),
        ];
    }

    /**
     * @return list<array{field: string, direction: 'ASC'|'DESC'}>
     */
    public function defaultSort(): array
    {
        return [
            [
                'field' => 'createdAt',
                'direction' => 'DESC',
            ],
            [
                'field' => 'id',
                'direction' => 'ASC',
            ],
        ];
    }

    public function keysetSort(): KeysetSpec
    {
        return new KeysetSpec([
            new KeysetColumn(field: 'createdAt', direction: KeysetDirection::Desc),
            new KeysetColumn(field: 'id', direction: KeysetDirection::Asc),
        ]);
    }

    /**
     * @return list<string>
     */
    public function customMutations(): array
    {
        return [ShippingLabelMutationController::class];
    }
}
