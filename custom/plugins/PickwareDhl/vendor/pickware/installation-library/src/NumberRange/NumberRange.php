<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\NumberRange;

class NumberRange
{
    private string $technicalName;
    private string $pattern;
    private int $start;

    /**
     * @var array<string, string>
     */
    private array $translations;

    private bool $global;

    /**
     * @param string $technicalName Matches number_range_type.technical_name. Use the name of the entity if this number
     * range belongs to an entity
     * @param string $pattern Matches number_range.pattern (e.g. '{n}')
     * @param int $start Matches number_range.start (e.g. 1000)
     * @param array<string, string> $translations Number range and number range type name for the locale codes de-DE and en-GB. E.g. [
     *   'de-DE' => 'Lieferanten',
     *   'en-GB' => 'Suppliers',
     * ]
     * @param bool $global Matches number_range_type.global. Only a non-global type can have number ranges per sales
     * channel. The number range created by the installer is the global fallback either way.
     */
    public function __construct(
        string $technicalName,
        string $pattern,
        int $start,
        array $translations,
        bool $global = true,
    ) {
        $this->technicalName = $technicalName;
        $this->pattern = $pattern;
        $this->start = $start;
        $this->translations = $translations;
        $this->global = $global;
    }

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function getPattern(): string
    {
        return $this->pattern;
    }

    public function getStart(): int
    {
        return $this->start;
    }

    /**
     * @return array<string, string>
     */
    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function isGlobal(): bool
    {
        return $this->global;
    }

    /**
     * @return array<string, string>
     */
    public function getTypeNameTranslations(): array
    {
        $translations = [];
        foreach ($this->translations as $localeCode => $translation) {
            $translations[$localeCode] = $translation;
        }

        return $translations;
    }
}
