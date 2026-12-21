<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Adapter;

use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Pickware\DocumentBundle\Document\PageFormat;
use Pickware\PickwareDhl\Api\DhlPrintFormat;
use Pickware\UnitsOfMeasurement\Dimensions\RectangleDimensions;
use Pickware\UnitsOfMeasurement\PhysicalQuantity\Length;

enum DhlLabelSize
{
    case A5;
    case A4SelfprintReturn;
    case A4;
    case Thermal103x199;
    case Thermal103x150;

    // The page format decides which printer prints the label, so it must follow the format selected in Pickware and
    // never the format of the DHL business customer portal, which can change without Pickware noticing.
    public static function fromPrintFormat(?DhlPrintFormat $printFormat): self
    {
        return match ($printFormat) {
            null,
            DhlPrintFormat::LaserA5Sheet105x208,
            DhlPrintFormat::LaserA5Sheet105x148 => self::A5,
            DhlPrintFormat::A4 => self::A4,
            DhlPrintFormat::Thermal103x199 => self::Thermal103x199,
            DhlPrintFormat::Thermal103x150 => self::Thermal103x150,
        };
    }

    public function getPageFormat(): PageFormat
    {
        return match ($this) {
            self::A5 => new PageFormat(
                'DHL Label A5',
                PageFormat::createDinPageFormat('A5')->getSize(),
                'dhl_a5',
            ),
            self::A4SelfprintReturn => new PageFormat(
                'DHL A4 Selfprint Returnlabel',
                PageFormat::createDinPageFormat('A4')->getSize(),
                'dhl_a4_selfprint_return',
            ),
            // DHL prints the A4 label in landscape orientation.
            self::A4 => self::createPageFormat('DHL Label A4', 297, 210, 'dhl_a4'),
            self::Thermal103x199 => self::createPageFormat('DHL Label 103 x 199 mm', 103, 199, 'dhl_thermal_103x199'),
            self::Thermal103x150 => self::createPageFormat('DHL Label 103 x 150 mm', 103, 150, 'dhl_thermal_103x150'),
        };
    }

    public function getOrientation(): string
    {
        return $this === self::A4 ? DocumentEntity::ORIENTATION_LANDSCAPE : DocumentEntity::ORIENTATION_PORTRAIT;
    }

    private static function createPageFormat(string $name, int $widthInMm, int $heightInMm, string $id): PageFormat
    {
        return new PageFormat(
            $name,
            new RectangleDimensions(new Length($widthInMm, 'mm'), new Length($heightInMm, 'mm')),
            $id,
        );
    }

    /**
     * @return list<PageFormat>
     */
    public static function getSupportedPageFormats(): array
    {
        $pageFormats = [];

        foreach (self::cases() as $case) {
            $pageFormats[] = $case->getPageFormat();
        }

        return $pageFormats;
    }
}
