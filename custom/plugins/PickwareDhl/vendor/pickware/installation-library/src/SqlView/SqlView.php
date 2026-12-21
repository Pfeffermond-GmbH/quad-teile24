<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\SqlView;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Type;

class SqlView
{
    private string $name;
    private string $selectStatement;

    /**
     * @var list<mixed>|array<string, mixed>
     */
    private array $selectStatementParameters;

    /**
     * @var array<int<0, max>, string|Type|ParameterType|ArrayParameterType>|array<string, string|Type|ParameterType|ArrayParameterType>
     */
    private array $selectStatementParameterTypes;

    /**
     * @param list<mixed>|array<string, mixed> $parameters
     * @param array<int<0, max>, string|Type|ParameterType|ArrayParameterType>|array<string, string|Type|ParameterType|ArrayParameterType> $parameterTypes
     */
    public function __construct(
        string $name,
        string $selectStatement,
        array $parameters = [],
        array $parameterTypes = [],
    ) {
        $this->name = $name;
        $this->selectStatement = $selectStatement;
        $this->selectStatementParameters = $parameters;
        $this->selectStatementParameterTypes = $parameterTypes;
    }

    public function getMySQLInstallQuery(): string
    {
        return sprintf('CREATE OR REPLACE VIEW `%s` AS %s', $this->name, $this->selectStatement);
    }

    /**
     * @return list<mixed>|array<string, mixed>
     */
    public function getSelectStatementParameters(): array
    {
        return $this->selectStatementParameters;
    }

    /**
     * @return array<int<0, max>, string|Type|ParameterType|ArrayParameterType>|array<string, string|Type|ParameterType|ArrayParameterType>
     */
    public function getSelectStatementParameterTypes(): array
    {
        return $this->selectStatementParameterTypes;
    }
}
