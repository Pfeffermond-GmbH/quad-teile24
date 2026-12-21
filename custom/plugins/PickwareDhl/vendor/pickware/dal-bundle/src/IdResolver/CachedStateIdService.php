<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\IdResolver;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Checkout\Order\Aggregate\OrderDelivery\OrderDeliveryStates;
use Shopware\Core\Checkout\Order\OrderStates;

class CachedStateIdService
{
    /**
     * Internal cache: [stateMachineTechnicalName => [stateTechnicalName => lowercase hex id]]
     *
     * @var array<string, array<string, string>>
     */
    private array $cache = [];

    /**
     * Internal cache: [stateMachineTechnicalName => [comma-joined excluded technical names => lowercase hex ids]]
     *
     * @var array<string, array<string, list<string>>>
     */
    private array $stateIdsExceptCache = [];

    public function __construct(private readonly Connection $connection) {}

    /**
     * @param string $stateMachineTechnicalName e.g. OrderStates::STATE_MACHINE
     * @param string[] $stateTechnicalNames e.g. ['cancelled', 'completed']
     *
     * @return string[] Lowercase hex ids of the matching state_machine_state rows. Note that these values are not keyed
     * by the technical names, since the id values are used for SQL fetches and the mapping is omitted.
     */
    public function getStateIds(string $stateMachineTechnicalName, array $stateTechnicalNames): array
    {
        if (!array_key_exists($stateMachineTechnicalName, $this->cache)) {
            $this->cache[$stateMachineTechnicalName] = [];
        }

        $requestedStateNames = array_values($stateTechnicalNames);
        $missingStateNames = [];
        foreach ($requestedStateNames as $name) {
            if (!array_key_exists($name, $this->cache[$stateMachineTechnicalName])) {
                $missingStateNames[] = $name;
            }
        }

        if ($missingStateNames !== []) {
            $fetchedStateMachines = $this->connection->fetchAllKeyValue(
                <<<SQL
                    SELECT
                        `state_machine_state`.`technical_name` AS `name`,
                        LOWER(HEX(`state_machine_state`.`id`)) AS `id`
                    FROM `state_machine_state`
                    INNER JOIN `state_machine`
                        ON `state_machine`.`id` = `state_machine_state`.`state_machine_id`
                        AND `state_machine`.`technical_name` = :stateMachineName
                    WHERE `state_machine_state`.`technical_name` IN (:states)
                    SQL,
                [
                    'states' => $missingStateNames,
                    'stateMachineName' => $stateMachineTechnicalName,
                ],
                [
                    'states' => ArrayParameterType::STRING,
                ],
            );

            foreach ($fetchedStateMachines as $name => $id) {
                $this->cache[$stateMachineTechnicalName][$name] = $id;
            }
        }

        $result = [];
        foreach ($requestedStateNames as $name) {
            if (isset($this->cache[$stateMachineTechnicalName][$name])) {
                $result[] = $this->cache[$stateMachineTechnicalName][$name];
            } else {
                throw StateMachineStateNotFoundException::create($stateMachineTechnicalName, $name);
            }
        }

        return $result;
    }

    /**
     * Resolves every state of the state machine except the given ones, so that a predicate can enumerate the states it
     * keeps positively (index-usable `IN`) while still covering states a merchant added to the state machine.
     *
     * @param string[] $excludedStateTechnicalNames
     *
     * @return string[] Lowercase hex ids of all other states of the state machine.
     */
    public function getStateIdsExcept(string $stateMachineTechnicalName, array $excludedStateTechnicalNames): array
    {
        // Resolving the excluded names first surfaces a misspelled one as an error instead of as a silently wider set.
        $this->getStateIds($stateMachineTechnicalName, $excludedStateTechnicalNames);

        $excludedStateNames = array_values($excludedStateTechnicalNames);
        $cacheKey = implode(',', $excludedStateNames);
        if (isset($this->stateIdsExceptCache[$stateMachineTechnicalName][$cacheKey])) {
            return $this->stateIdsExceptCache[$stateMachineTechnicalName][$cacheKey];
        }

        /** @var list<string> $stateIds */
        $stateIds = $this->connection->fetchFirstColumn(
            <<<SQL
                SELECT LOWER(HEX(`state_machine_state`.`id`))
                FROM `state_machine_state`
                INNER JOIN `state_machine`
                    ON `state_machine`.`id` = `state_machine_state`.`state_machine_id`
                    AND `state_machine`.`technical_name` = :stateMachineName
                WHERE `state_machine_state`.`technical_name` NOT IN (:excludedStates)
                SQL,
            [
                'stateMachineName' => $stateMachineTechnicalName,
                'excludedStates' => $excludedStateNames,
            ],
            ['excludedStates' => ArrayParameterType::STRING],
        );
        $this->stateIdsExceptCache[$stateMachineTechnicalName][$cacheKey] = $stateIds;

        return $stateIds;
    }

    /**
     * @param string[] $stateTechnicalNames
     *
     * @return string[]
     */
    public function getOrderStateIds(array $stateTechnicalNames): array
    {
        return $this->getStateIds(OrderStates::STATE_MACHINE, $stateTechnicalNames);
    }

    /**
     * @param string[] $excludedStateTechnicalNames
     *
     * @return string[]
     */
    public function getOrderStateIdsExcept(array $excludedStateTechnicalNames): array
    {
        return $this->getStateIdsExcept(OrderStates::STATE_MACHINE, $excludedStateTechnicalNames);
    }

    /**
     * @param string[] $stateTechnicalNames
     *
     * @return string[]
     */
    public function getOrderDeliveryStateIds(array $stateTechnicalNames): array
    {
        return $this->getStateIds(OrderDeliveryStates::STATE_MACHINE, $stateTechnicalNames);
    }
}
