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

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class EndOfDayReportDocumentEntity extends Entity
{
    use EntityIdTrait;

    protected string $endOfDayReportId;
    protected ?EndOfDayReportEntity $endOfDayReport = null;
    protected string $fileName;
    protected int $position;
    protected string $pdfDocumentId;
    protected ?DocumentEntity $pdfDocument = null;

    public function getEndOfDayReportId(): string
    {
        return $this->endOfDayReportId;
    }

    public function setEndOfDayReportId(string $endOfDayReportId): void
    {
        $this->endOfDayReportId = $endOfDayReportId;
    }

    public function getEndOfDayReport(): ?EndOfDayReportEntity
    {
        if (!$this->endOfDayReport && $this->endOfDayReportId) {
            throw new AssociationNotLoadedException('endOfDayReport', $this);
        }

        return $this->endOfDayReport;
    }

    public function setEndOfDayReport(?EndOfDayReportEntity $endOfDayReport): void
    {
        if ($endOfDayReport) {
            $this->endOfDayReportId = $endOfDayReport->getId();
        }
        $this->endOfDayReport = $endOfDayReport;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function setFileName(string $fileName): void
    {
        $this->fileName = $fileName;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getPdfDocumentId(): string
    {
        return $this->pdfDocumentId;
    }

    public function setPdfDocumentId(string $pdfDocumentId): void
    {
        $this->pdfDocumentId = $pdfDocumentId;
    }

    public function getPdfDocument(): ?DocumentEntity
    {
        if (!$this->pdfDocument && $this->pdfDocumentId) {
            throw new AssociationNotLoadedException('pdfDocument', $this);
        }

        return $this->pdfDocument;
    }

    public function setPdfDocument(?DocumentEntity $pdfDocument): void
    {
        if ($pdfDocument) {
            $this->pdfDocumentId = $pdfDocument->getId();
        }
        $this->pdfDocument = $pdfDocument;
    }
}
