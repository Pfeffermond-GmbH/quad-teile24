<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Inbox\InboxMessageActionHandlerRegistry;
use Pickware\AiBundle\Inbox\InboxService;
use Pickware\AiBundle\Inbox\Model\InboxMessageContextElementEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageStepEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageType;
use Pickware\AiBundle\Mcp\McpAgentInfo;
use Pickware\AiBundle\Mcp\McpAgentResolver;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\PhpStandardLibrary\Collection\Set;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\JsonDoesNotValidateAgainstSchemaException;
use Pickware\ValidationBundle\JsonValidator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Throwable;

/**
 * @phpstan-import-type InboxMessageCreationPayload from InboxService
 * @phpstan-import-type InboxMessageStepPayload from InboxMessageStepEntity
 * @phpstan-import-type InboxMessageContextElementPayload from InboxMessageContextElementEntity
 */
#[McpTool(
    name: 'send_inbox_message',
    title: 'Send a message to the inbox',
    description: 'Posts a message from the calling agent into the Pickware AI inbox so a shop operator can review it. The message consists of a type, a subject, an optional summary and a Markdown body. Optionally attach the checkable work steps the message rests on, context elements that reference related records (e.g. an order or product), and follow-up actions the operator can trigger. Human-readable texts (subject, summary and labels) must be provided in both German (de) and English (en). The message is created in state "open" and attributed to the calling agent automatically. Activate the "inbox-messages" guidance before composing a message: it explains how the inbox shows each field, which fields take Markdown and record URNs, what each type means, and which texts need German and English.',
    annotations: new ToolAnnotations(
        title: 'Send a message to the inbox',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: false,
        openWorldHint: false,
    ),
)]
#[RequiresPickwareAiAgent]
// The inbox this writes into is itself behind the agents flag, so without it the tool would create
// messages for a UI the operator cannot open.
#[McpToolFeatureFlags(allOf: [AgentsProductionFeatureFlag::NAME])]
class SendInboxMessageTool implements AclPrivilegeRequiringMcpTool
{
    private const TRANSLATION_SCHEMA = [
        'type' => 'object',
        'required' => [
            'de',
            'en',
        ],
        'additionalProperties' => false,
        'properties' => [
            'de' => [
                'type' => 'string',
                'minLength' => 1,
                'description' => 'German text.',
            ],
            'en' => [
                'type' => 'string',
                'minLength' => 1,
                'description' => 'English text.',
            ],
        ],
    ];
    private const TYPE_SCHEMA = [
        'type' => 'string',
        'enum' => [
            InboxMessageType::ContributionRequired->value,
            InboxMessageType::Deviation->value,
            InboxMessageType::Result->value,
        ],
        'description' => 'What the message wants from its reader: "contribution-required" when the operator has to decide, answer or act, "deviation" when a run hit something the operator should know about, "result" when a finished run reached a relevant outcome.',
    ];

    // Deliberately without a "type": an empty JSON object decodes to an empty PHP array, which the
    // schema validator would then reject as type "array", making payload-less children uncallable.
    private const PAYLOAD_SCHEMA = ['additionalProperties' => true];

    public function __construct(
        private readonly InboxService $inboxService,
        private readonly McpAgentResolver $agentResolver,
        private readonly ShopwareContextResolver $contextResolver,
        private readonly EntityManager $entityManager,
        private readonly InboxMessageActionHandlerRegistry $actionHandlerRegistry,
        private readonly JsonValidator $jsonValidator,
    ) {}

    /**
     * @param array{de: string, en: string} $subject
     * @param array{de: string, en: string}|null $summary
     * @param list<array{label: array{de: string, en: string}, description?: string|null, confidenceScore?: int|null}>|null $steps
     * @param list<array{type: string, label?: array{de: string, en: string}|null, payload?: array<string, mixed>|null}>|null $contextElements
     * @param array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId?: string|null, payload?: array<string, mixed>|null}>}|null $actions
     * @return array{id: string}
     */
    #[Schema(properties: [
        'type' => self::TYPE_SCHEMA,
        'subject' => self::TRANSLATION_SCHEMA,
        'summary' => self::TRANSLATION_SCHEMA,
        'steps' => [
            'type' => 'array',
            'description' => 'The ordered work steps this message rests on, rendered as the agent\'s activity. The checkable basis of the statement, not an inner monologue: no tool logs, retry chronicles or model activity.',
            'items' => [
                'type' => 'object',
                'required' => ['label'],
                'additionalProperties' => false,
                'properties' => [
                    'label' => self::TRANSLATION_SCHEMA,
                    'description' => [
                        'type' => 'string',
                        'description' => 'Optional longer explanation of the step.',
                    ],
                    'confidenceScore' => [
                        'type' => 'integer',
                        'minimum' => 0,
                        'maximum' => 100,
                        'description' => 'Optional confidence in this step, from 0 (none) to 100 (certain).',
                    ],
                ],
            ],
        ],
        'contextElements' => [
            'type' => 'array',
            'description' => 'Records that provide context for the message, e.g. a referenced order or product.',
            'items' => [
                'type' => 'object',
                'required' => ['type'],
                'additionalProperties' => false,
                'properties' => [
                    'type' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'How the context element is rendered. Only "entity-reference" (payload {"entityName": ..., "entityId": ..., "labelSnapshot": ...}), "markdown" (payload {"text": ...}) and "key-value" (payload {"entries": [{"label": ..., "value": ...}]}) are rendered; any other type shows the operator a placeholder instead.',
                    ],
                    'label' => self::TRANSLATION_SCHEMA,
                    'payload' => [
                        ...self::PAYLOAD_SCHEMA,
                        'description' => 'Optional arbitrary structured data describing the context element, e.g. {"orderId": "..."}.',
                    ],
                ],
            ],
        ],
        'actions' => [
            'type' => 'object',
            'description' => 'The alternative answers the operator can give on this message, together with the text that introduces them. Exactly one can be chosen. Every action names who carries it out in `targetAgentId`: an agent, which gets the answer and carries it out in a run of its own, or the shop, which carries it out right away. An answer that cannot be carried out, or that the agent does not take, is not recorded and leaves the message open.',
            'required' => ['actions'],
            'additionalProperties' => false,
            'properties' => [
                'description' => [
                    ...self::TRANSLATION_SCHEMA,
                    'description' => 'Optional very brief text introducing the actions, rendered above their buttons: which one you recommend and why, or how their outcomes differ. Two sentences at most.',
                ],
                'actions' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'items' => [
                        'type' => 'object',
                        'required' => [
                            'technicalName',
                            'label',
                            'targetAgentId',
                        ],
                        'additionalProperties' => false,
                        'properties' => [
                            'technicalName' => [
                                'type' => 'string',
                                'minLength' => 1,
                                // Bounded by what the agent runtime accepts as an event identifier: a longer one
                                // would cost the operator's answer its delivery when the action is performed.
                                'maxLength' => 200,
                                'description' => 'Machine-readable identifier of the action.',
                            ],
                            'label' => self::TRANSLATION_SCHEMA,
                            'targetAgentId' => [
                                'type' => [
                                    'string',
                                    'null',
                                ],
                                'pattern' => Uuid::VALID_PATTERN,
                                'description' => 'Who carries out the action when the operator chooses it: your own ID when you carry it out yourself, the ID of another existing agent that is switched on, or null when the shop carries it out itself. Always given; an action without it is refused. The shop carries out only the actions it has a handler for, and refuses null for any other. It has none for the actions of the agents a merchant sets up, so unless your instructions name an action the shop carries out, always name an agent.',
                            ],
                            'payload' => [
                                ...self::PAYLOAD_SCHEMA,
                                'description' => 'Optional arbitrary structured data handed to the action when triggered.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ])]
    public function __invoke(
        #[Schema(description: 'Subject line of the message, in German and English.')]
        array $subject,
        #[Schema(description: 'Body of the message as Markdown.', minLength: 1)]
        string $body,
        #[Schema(description: 'What the message wants from its reader. See the tool input schema for the allowed values.')]
        string $type,
        #[Schema(description: 'Optional summary shown in the inbox list, in German and English.')]
        ?array $summary = null,
        #[Schema(description: 'Optional ordered reasoning steps. See the tool input schema for the item shape.')]
        ?array $steps = null,
        #[Schema(description: 'Optional context elements referencing related records. See the tool input schema for the item shape.')]
        ?array $contextElements = null,
        #[Schema(description: 'Optional follow-up actions and the text introducing them. See the tool input schema for the shape.')]
        ?array $actions = null,
        #[Schema(
            description: 'Optional ID of the agent run sending the message, so the run can be read back to trace how the message came about.',
            minLength: 1,
            maxLength: 255,
        )]
        ?string $runId = null,
    ): array {
        try {
            $agent = $this->agentResolver->getAgent();
            if ($agent === null) {
                throw new ToolCallException(sprintf(
                    'Unable to determine the sending agent. The MCP client must send a valid "%s" header.',
                    McpAgentResolver::AGENT_ID_HEADER,
                ));
            }

            $context = $this->contextResolver->getContext();
            $this->assertEveryActionNamesItsTarget($actions);
            $this->assertNoActionTargetsThePickwareAgent($actions);
            $this->assertAgentsExistAndTargetsAreSwitchedOn($agent, $actions, $context);
            $payload = $this->buildPayload($agent, $subject, $body, $type, $summary, $steps, $contextElements, $actions, $runId);

            $messageId = $this->entityManager->runInTransactionWithRetry(
                fn(): string => $this->inboxService->addMessage($payload, $context),
            );

            return ['id' => $messageId];
        } catch (ToolCallException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolCallException('Unable to send the inbox message.', 0, $e);
        }
    }

    /**
     * @param array{de: string, en: string} $subject
     * @param array{de: string, en: string}|null $summary
     * @param list<array{label: array{de: string, en: string}, description?: string|null, confidenceScore?: int|null}>|null $steps
     * @param list<array{type: string, label?: array{de: string, en: string}|null, payload?: array<string, mixed>|null}>|null $contextElements
     * @param array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null}>}|null $actions
     *
     * @return InboxMessageCreationPayload
     */
    private function buildPayload(
        McpAgentInfo $agent,
        array $subject,
        string $body,
        string $type,
        ?array $summary,
        ?array $steps,
        ?array $contextElements,
        ?array $actions,
        ?string $runId,
    ): array {
        $payload = [
            'agentId' => $agent->id,
            'type' => $this->toType($type),
            'subject' => $this->toTranslation($subject),
            'body' => $body,
        ];
        if ($runId !== null) {
            $payload['runId'] = $runId;
        }
        if ($summary !== null) {
            $payload['summary'] = $this->toTranslation($summary);
        }
        if ($steps !== null && $steps !== []) {
            $payload['steps'] = $this->mapSteps($steps);
        }
        if ($contextElements !== null && $contextElements !== []) {
            $payload['contextElements'] = $this->mapContextElements($contextElements);
        }
        $actionsDescription = $actions['description'] ?? null;
        if ($actionsDescription !== null) {
            $payload['actionsDescription'] = $this->toTranslation($actionsDescription);
        }
        if (($actions['actions'] ?? []) !== []) {
            $payload['actions'] = $this->mapActions($agent, $actions['actions']);
        }

        return $payload;
    }

    /**
     * @param list<array{label: array{de: string, en: string}, description?: string|null, confidenceScore?: int|null}> $steps
     *
     * @return list<InboxMessageStepPayload>
     */
    private function mapSteps(array $steps): array
    {
        $mapped = [];
        foreach ($steps as $position => $step) {
            $entry = [
                'position' => $position,
                'label' => $this->toTranslation($step['label']),
            ];
            if (($step['description'] ?? null) !== null) {
                $entry['description'] = $step['description'];
            }
            if (($step['confidenceScore'] ?? null) !== null) {
                $entry['confidenceScore'] = $step['confidenceScore'];
            }
            $mapped[] = $entry;
        }

        return $mapped;
    }

    /**
     * @param list<array{type: string, label?: array{de: string, en: string}|null, payload?: array<string, mixed>|null}> $contextElements
     *
     * @return list<InboxMessageContextElementPayload>
     */
    private function mapContextElements(array $contextElements): array
    {
        $mapped = [];
        foreach ($contextElements as $position => $contextElement) {
            $entry = [
                'position' => $position,
                'type' => $contextElement['type'],
                'payload' => $this->toPayload($contextElement['payload'] ?? null),
            ];
            if (($contextElement['label'] ?? null) !== null) {
                $entry['label'] = $this->toTranslation($contextElement['label']);
            }
            $mapped[] = $entry;
        }

        return $mapped;
    }

    /**
     * @param list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null}> $actions
     *
     * @return list<array{position: int, technicalName: string, label: Translation, payload: array<string, mixed>, targetAgentId: string|null}>
     *
     * @throws ToolCallException
     */
    private function mapActions(McpAgentInfo $agent, array $actions): array
    {
        return array_map(
            fn(int $position, array $action): array => [
                'position' => $position,
                'technicalName' => $action['technicalName'],
                'label' => $this->toTranslation($action['label']),
                'payload' => $this->toPayload($action['payload'] ?? null),
                'targetAgentId' => $this->findTargetAgentId($agent, $action),
            ],
            array_keys($actions),
            $actions,
        );
    }

    /**
     * An action names an agent to hand its answer to, or none, and then the shop carries it out with the handler that
     * owns it for the sending agent.
     *
     * @param array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null} $action
     *
     * @throws ToolCallException
     */
    private function findTargetAgentId(McpAgentInfo $agent, array $action): ?string
    {
        $targetAgentId = $action['targetAgentId'];
        if ($targetAgentId !== null && $targetAgentId !== '') {
            return $targetAgentId;
        }

        $actionHandler = $this->actionHandlerRegistry->findOwningHandler($agent->id, $action['technicalName']);
        if ($actionHandler === null) {
            throw new ToolCallException(sprintf(
                'The action "%s" names no agent in targetAgentId, so the shop would carry it out, but the shop carries out no such action for you. Name the agent that carries it out: your own ID or that of another existing agent.',
                $action['technicalName'],
            ));
        }

        try {
            // Encoded as an object, so an empty payload is checked as the empty object it stands for.
            $this->jsonValidator->validateJsonStringAgainstJsonSchema(
                Json::stringify((object) $this->toPayload($action['payload'] ?? null)),
                $actionHandler->getPayloadJsonSchema(),
            );
        } catch (JsonDoesNotValidateAgainstSchemaException $e) {
            throw new ToolCallException(sprintf(
                'The payload of the action "%s" does not fit what the action needs: %s',
                $action['technicalName'],
                $e->getMessage(),
            ));
        }

        return null;
    }

    /**
     * @param array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId?: string|null, payload?: array<string, mixed>|null}>}|null $actions
     *
     * @phpstan-assert array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null}>}|null $actions
     *
     * @throws ToolCallException
     */
    private function assertEveryActionNamesItsTarget(?array $actions): void
    {
        foreach ($actions['actions'] ?? [] as $action) {
            if (!array_key_exists('targetAgentId', $action)) {
                throw new ToolCallException(sprintf(
                    'The action "%s" has no targetAgentId. Every action needs targetAgentId: your own ID when you carry the answer out yourself, the ID of another existing agent that is switched on, or null when the shop carries it out.',
                    $action['technicalName'],
                ));
            }
        }
    }

    /**
     * The ids come from the tool arguments and the unauthenticated agent header, so they are checked
     * against the shop's configured agents here, at the tool boundary: the inbox service expects
     * payload conformant with the data model.
     *
     * @param array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null}>}|null $actions
     *
     * @throws ToolCallException
     */
    private function assertAgentsExistAndTargetsAreSwitchedOn(McpAgentInfo $agent, ?array $actions, Context $context): void
    {
        $agentIds = new Set([$agent->id]);
        foreach ($actions['actions'] ?? [] as $action) {
            $targetAgentId = $action['targetAgentId'];
            if ($targetAgentId !== null && $targetAgentId !== '') {
                $agentIds->add($targetAgentId);
            }
        }

        $knownAgents = $this->entityManager->findBy(
            AgentDefinition::class,
            ['id' => $agentIds->toArray()],
            $context,
        );

        if ($knownAgents->get($agent->id) === null) {
            throw new ToolCallException(sprintf(
                'Unknown agent: "%s". An inbox message can only be sent by an agent this shop has configured.',
                $agent->id,
            ));
        }
        foreach ($actions['actions'] ?? [] as $action) {
            $targetAgentId = $action['targetAgentId'];
            if ($targetAgentId === null || $targetAgentId === '') {
                continue;
            }

            $targetAgent = $knownAgents->get($targetAgentId);
            if ($targetAgent === null) {
                throw new ToolCallException(sprintf(
                    'Unknown targetAgentId: "%s". An action can only target an agent that already exists.',
                    $targetAgentId,
                ));
            }
            if (!$targetAgent->isActive()) {
                throw new ToolCallException(sprintf(
                    'The targetAgentId "%s" of the action "%s" names an agent that is switched off, which would refuse the operator\'s answer. Name an agent that is switched on (its "active" is true) or your own ID.',
                    $targetAgentId,
                    $action['technicalName'],
                ));
            }
        }
    }

    /**
     * The Pickware agent takes only the answers to its own messages, so an answer handed to it would reach nobody.
     *
     * @param array{description?: array{de: string, en: string}|null, actions: list<array{technicalName: string, label: array{de: string, en: string}, targetAgentId: string|null, payload?: array<string, mixed>|null}>}|null $actions
     *
     * @throws ToolCallException
     */
    private function assertNoActionTargetsThePickwareAgent(?array $actions): void
    {
        $pickwareAgentId = Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN);
        foreach ($actions['actions'] ?? [] as $action) {
            if ($action['targetAgentId'] === $pickwareAgentId) {
                throw new ToolCallException(sprintf(
                    'An action cannot target the Pickware agent ("%s"): it only receives the answers to its own messages. Name the agent that carries it out as targetAgentId: your own ID or that of another existing agent.',
                    $pickwareAgentId,
                ));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toPayload(mixed $payload): array
    {
        return is_array($payload) ? $payload : [];
    }

    /**
     * @param array{de: string, en: string} $translated
     */
    private function toTranslation(array $translated): Translation
    {
        return new Translation($translated['de'], $translated['en']);
    }

    private function toType(string $type): InboxMessageType
    {
        return InboxMessageType::tryFrom($type) ?? throw new ToolCallException(sprintf(
            'Unknown message type "%s". Allowed types are: "%s".',
            $type,
            implode('", "', array_column(InboxMessageType::cases(), 'value')),
        ));
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'pickware_ai_agent:read',
            'state_machine_state:read',
            'pickware_ai_inbox_message:create',
            'pickware_ai_inbox_message_step:create',
            'pickware_ai_inbox_message_context_element:create',
            'pickware_ai_inbox_message_action:create',
        ];
    }
}
