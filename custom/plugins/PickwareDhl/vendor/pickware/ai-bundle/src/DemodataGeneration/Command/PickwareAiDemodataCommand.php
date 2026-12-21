<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\DemodataGeneration\Command;

use Pickware\AiBundle\Agent\AgentConfiguration;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioner;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningPreconditions;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\Context;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'pickware-ai:demodata:generate',
    description: 'Creates the demo agents of Pickware AI that do not exist yet, and leaves existing ones untouched',
)]
class PickwareAiDemodataCommand extends Command
{
    private const WEEKLY_REVENUE_REPORT_AGENT_ID = '0190a4b4c5d67e8f9a0b1c2d3e4f5a70';
    private const DAILY_STOCK_REPORT_AGENT_ID = '0190a4b4c5d67e8f9a0b1c2d3e4f5a71';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly AgentService $agentService,
        private readonly AgentRuntimeTenantProvisioner $tenantProvisioner,
        private readonly AgentRuntimeTenantProvisioningPreconditions $preconditions,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $context = Context::createDefaultContext();
        $demoAgents = [
            [
                'configuration' => new AgentConfiguration(
                    agentId: self::WEEKLY_REVENUE_REPORT_AGENT_ID,
                    label: new Translation('Wöchentlicher Umsatzbericht', 'Weekly revenue report'),
                    task: 'Fasse jeden Montag den Umsatz der Vorwoche zusammen und schicke mir den Bericht.',
                    cronExpression: '0 8 * * 1',
                    eventTypes: [],
                    emailTriggerEnabled: true,
                    timezone: 'Europe/Berlin',
                    emailAttachmentsEnabled: true,
                ),
                'active' => true,
            ],
            [
                'configuration' => new AgentConfiguration(
                    agentId: self::DAILY_STOCK_REPORT_AGENT_ID,
                    label: new Translation('Täglicher Lagerbericht', 'Daily stock report'),
                    task: 'Prüfe jeden Morgen die Lagerbestände und schicke mir die Artikel, deren Bestand unter dem Meldebestand liegt.',
                    cronExpression: '0 6 * * *',
                    eventTypes: [],
                    emailTriggerEnabled: false,
                    timezone: 'Europe/Berlin',
                    emailAttachmentsEnabled: false,
                ),
                'active' => false,
            ],
        ];
        $shopUrl = $this->preconditions->resolveOwnShopUrl();
        $hasReachableRuntime = $shopUrl !== null && $this->tenantProvisioner->hasReachableRuntime($shopUrl);

        foreach ($demoAgents as ['configuration' => $configuration, 'active' => $active]) {
            // An existing agent may have been registered since, which writing it again would leave out of step with
            // the runtime, so it is left untouched.
            if ($this->entityManager->findByPrimaryKey(AgentDefinition::class, $configuration->agentId, $context) !== null) {
                continue;
            }

            if ($hasReachableRuntime) {
                try {
                    // Saved like any agent, so it gets an integration of its own and the runtime its credentials,
                    // which Shopware keeps hashed and could not hand over later.
                    $this->agentService->setAgent($configuration, $context);
                    if (!$active) {
                        $this->agentService->setActivation($configuration->agentId, false, $context);
                    }

                    continue;
                } catch (AgentException $exception) {
                    $output->writeln(sprintf(
                        'The demo agent "%s" could not be saved with the Pickware AI runtime, so it is stored without an integration of its own: %s',
                        $configuration->agentId,
                        $exception->getMessage(),
                    ));
                }
            }

            // Without a runtime, the agent gets an integration of its own once it is first saved.
            $this->entityManager->createIfNotExists(
                AgentDefinition::class,
                [
                    [
                        'id' => $configuration->agentId,
                        'label' => $configuration->label,
                        'task' => $configuration->task,
                        'scheduleCron' => $configuration->cronExpression,
                        'timezone' => $configuration->getTimezone(),
                        'eventTypes' => null,
                        'emailTriggerEnabled' => $configuration->emailTriggerEnabled,
                        'emailAttachmentsEnabled' => $configuration->emailAttachmentsEnabled,
                        'active' => $active,
                    ],
                ],
                $context,
            );
        }

        return self::SUCCESS;
    }
}
