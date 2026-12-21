<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\User\UserEntity;

class EndOfDayReportEntity extends Entity
{
    use EntityIdTrait;

    protected string $carrierTechnicalName;
    protected ?CarrierEntity $carrier = null;
    protected DateTimeInterface $fromDate;
    protected DateTimeInterface $toDate;
    protected string $status;
    protected ?int $confirmedShipmentCount = null;

    /** @var list<string>|null */
    protected ?array $errors = null;

    protected ?EndOfDayReportDocumentCollection $documents = null;
    protected ?string $createdById = null;
    protected ?UserEntity $createdBy = null;

    public function getCarrierTechnicalName(): string
    {
        return $this->carrierTechnicalName;
    }

    public function setCarrierTechnicalName(string $carrierTechnicalName): void
    {
        $this->carrierTechnicalName = $carrierTechnicalName;
    }

    public function getCarrier(): ?CarrierEntity
    {
        if (!$this->carrier && $this->carrierTechnicalName) {
            throw new AssociationNotLoadedException('carrier', $this);
        }

        return $this->carrier;
    }

    public function setCarrier(?CarrierEntity $carrier): void
    {
        if ($carrier) {
            $this->carrierTechnicalName = $carrier->getTechnicalName();
        }
        $this->carrier = $carrier;
    }

    public function getFromDate(): DateTimeInterface
    {
        return $this->fromDate;
    }

    public function setFromDate(DateTimeInterface $fromDate): void
    {
        $this->fromDate = $fromDate;
    }

    public function getToDate(): DateTimeInterface
    {
        return $this->toDate;
    }

    public function setToDate(DateTimeInterface $toDate): void
    {
        $this->toDate = $toDate;
    }

    public function getStatus(): EndOfDayReportStatus
    {
        return EndOfDayReportStatus::from($this->status);
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getConfirmedShipmentCount(): ?int
    {
        return $this->confirmedShipmentCount;
    }

    public function setConfirmedShipmentCount(?int $confirmedShipmentCount): void
    {
        $this->confirmedShipmentCount = $confirmedShipmentCount;
    }

    /**
     * @return list<string>|null
     */
    public function getErrors(): ?array
    {
        return $this->errors;
    }

    /**
     * @param list<string>|null $errors
     */
    public function setErrors(?array $errors): void
    {
        $this->errors = $errors;
    }

    public function getDocuments(): ?EndOfDayReportDocumentCollection
    {
        return $this->documents;
    }

    public function setDocuments(?EndOfDayReportDocumentCollection $documents): void
    {
        $this->documents = $documents;
    }

    public function getCreatedById(): ?string
    {
        return $this->createdById;
    }

    public function setCreatedById(?string $createdById): void
    {
        $this->createdById = $createdById;
    }

    public function getCreatedBy(): ?UserEntity
    {
        if (!$this->createdBy && $this->createdById) {
            throw new AssociationNotLoadedException('createdBy', $this);
        }

        return $this->createdBy;
    }

    public function setCreatedBy(?UserEntity $createdBy): void
    {
        if ($createdBy) {
            $this->createdById = $createdBy->getId();
        }
        $this->createdBy = $createdBy;
    }
}
