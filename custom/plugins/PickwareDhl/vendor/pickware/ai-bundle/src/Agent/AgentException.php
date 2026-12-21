<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Exception;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileChangeType;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecision;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeUnavailableException;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AgentException extends Exception implements JsonApiErrorsSerializable
{
    private const ERROR_CODE_NAMESPACE = 'PICKWARE_AI__AGENT__';
    public const AGENT_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'AGENT_NOT_FOUND';
    public const AGENT_IS_SWITCHED_OFF = self::ERROR_CODE_NAMESPACE . 'AGENT_IS_SWITCHED_OFF';
    public const RUN_NOT_STARTED = self::ERROR_CODE_NAMESPACE . 'RUN_NOT_STARTED';
    public const RUNS_NOT_READ = self::ERROR_CODE_NAMESPACE . 'RUNS_NOT_READ';
    public const RUN_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'RUN_NOT_FOUND';
    public const AGENT_NOT_REGISTERED = self::ERROR_CODE_NAMESPACE . 'AGENT_NOT_REGISTERED';
    public const AGENTS_FEATURE_NOT_ACTIVE = self::ERROR_CODE_NAMESPACE . 'AGENTS_FEATURE_NOT_ACTIVE';
    public const INCOMPLETE_SCHEDULE = self::ERROR_CODE_NAMESPACE . 'INCOMPLETE_SCHEDULE';
    public const INVALID_TIMEZONE = self::ERROR_CODE_NAMESPACE . 'INVALID_TIMEZONE';
    public const UNKNOWN_SHOP_EVENT = self::ERROR_CODE_NAMESPACE . 'UNKNOWN_SHOP_EVENT';
    public const RUNTIME_NOT_READY = self::ERROR_CODE_NAMESPACE . 'RUNTIME_NOT_READY';
    public const RUNTIME_SETUP_FAILED = self::ERROR_CODE_NAMESPACE . 'RUNTIME_SETUP_FAILED';
    public const RUNTIME_UNAVAILABLE = self::ERROR_CODE_NAMESPACE . 'RUNTIME_UNAVAILABLE';

    public function __construct(
        private readonly JsonApiErrors $jsonApiErrors,
        private readonly int $httpStatusCode,
        ?Throwable $previous = null,
    ) {
        parent::__construct($jsonApiErrors->getThrowableMessage(), 0, $previous);
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    /**
     * The status the boundary answers with, decided by whoever raises the error rather than by the controller.
     */
    public function getHttpStatusCode(): int
    {
        return $this->httpStatusCode;
    }

    public static function agentNotFound(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::AGENT_NOT_FOUND,
                    'title' => [
                        'en' => 'Agent not found',
                        'de' => 'Agent nicht gefunden',
                    ],
                    'detail' => [
                        'en' => sprintf('There is no agent with ID "%s" in this shop. Create it first.', $agentId),
                        'de' => sprintf('Es gibt in diesem Shop keinen Agenten mit der ID "%s". Erstelle ihn zuerst.', $agentId),
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function agentIsSwitchedOff(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::AGENT_IS_SWITCHED_OFF,
                    'title' => [
                        'en' => 'Agent is switched off',
                        'de' => 'Agent ist ausgeschaltet',
                    ],
                    'detail' => [
                        'en' => 'The agent is switched off and cannot be run. Switch it on first.',
                        'de' => 'Der Agent ist ausgeschaltet und kann nicht ausgeführt werden. Schalte ihn zuerst ein.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function emailTriggerIsOff(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Email trigger is off',
                        'de' => 'E-Mail-Auslöser ist aus',
                    ],
                    'detail' => [
                        'en' => 'The agent cannot be started by email, so it has no email address to replace. Let the agent be started by email first.',
                        'de' => 'Der Agent kann nicht per E-Mail gestartet werden und hat daher keine E-Mail-Adresse, die sich ersetzen ließe. Lass den Agenten zuerst per E-Mail starten.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function emailTriggerIsNotAvailable(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Email trigger is not available',
                        'de' => 'E-Mail-Auslöser ist nicht verfügbar',
                    ],
                    'detail' => [
                        'en' => 'Agents cannot be started by email in this shop, so the email address of the agent cannot be replaced.',
                        'de' => 'Agenten können in diesem Shop nicht per E-Mail gestartet werden, daher lässt sich die E-Mail-Adresse des Agenten nicht ersetzen.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_CONFLICT,
        );
    }

    /**
     * The runtime may have replaced the address before the answer got lost, so the merchant is not told that the
     * previous address still works.
     */
    public static function emailAddressNotReplaced(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Email address may not have been replaced',
                        'de' => 'E-Mail-Adresse wurde möglicherweise nicht ersetzt',
                    ],
                    'detail' => [
                        'en' => 'This shop got no answer from the Pickware AI runtime, so it is unknown whether the email address of the agent was replaced. Check the address shown for the agent before you pass it on or try again: trying again replaces an address that may already be the new one.',
                        'de' => 'Dieser Shop hat keine Antwort von der Pickware AI Runtime erhalten, daher ist unklar, ob die E-Mail-Adresse des Agenten ersetzt wurde. Prüfe die beim Agenten angezeigte Adresse, bevor Du sie weitergibst oder es erneut versuchst: Ein neuer Versuch ersetzt eine Adresse, die bereits die neue sein kann.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function emailAddressReplacementRejected(string $agentId, AgentRuntimeUnavailableException $rejection): self
    {
        $reportedReason = $rejection->getReportedReason();

        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Email address was not replaced',
                        'de' => 'E-Mail-Adresse wurde nicht ersetzt',
                    ],
                    'detail' => [
                        'en' => 'The email address of the agent was not replaced, because the Pickware AI runtime refused it'
                            . ($reportedReason === null ? '.' : sprintf(': %s', $reportedReason)),
                        'de' => 'Die E-Mail-Adresse des Agenten wurde nicht ersetzt, weil die Pickware AI Runtime das abgelehnt hat'
                            . ($reportedReason === null ? '.' : sprintf(': %s', $reportedReason)),
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $rejection->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_BAD_GATEWAY,
            $rejection,
        );
    }

    public static function runNotStarted(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUN_NOT_STARTED,
                    'title' => [
                        'en' => 'Agent was not started',
                        'de' => 'Agent wurde nicht gestartet',
                    ],
                    'detail' => [
                        'en' => 'The run of the agent was not started, because this shop cannot reach the Pickware AI runtime. Please try again in a moment.',
                        'de' => 'Die Ausführung des Agenten wurde nicht gestartet, weil dieser Shop die Pickware AI Runtime nicht erreichen kann. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function runsNotRead(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNS_NOT_READ,
                    'title' => [
                        'en' => 'Run history was not read',
                        'de' => 'Historie wurde nicht geladen',
                    ],
                    'detail' => [
                        'en' => 'The runs of the agent were not read, because this shop cannot reach the Pickware AI runtime. Please try again in a moment.',
                        'de' => 'Die Läufe des Agenten wurden nicht geladen, weil dieser Shop die Pickware AI Runtime nicht erreichen kann. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function statusNotRead(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNS_NOT_READ,
                    'title' => [
                        'en' => 'Agent state was not read',
                        'de' => 'Agentenzustand wurde nicht geladen',
                    ],
                    'detail' => [
                        'en' => 'The current state of the agent was not read, because this shop cannot reach the Pickware AI runtime. Please try again in a moment.',
                        'de' => 'Der aktuelle Zustand des Agenten wurde nicht geladen, weil dieser Shop die Pickware AI Runtime nicht erreichen kann. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function runNotRead(string $agentId, string $runId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNS_NOT_READ,
                    'title' => [
                        'en' => 'Run was not read',
                        'de' => 'Lauf wurde nicht geladen',
                    ],
                    'detail' => [
                        'en' => sprintf(
                            'The run "%s" was not read, because this shop cannot reach the Pickware AI runtime. Please try again in a moment.',
                            $runId,
                        ),
                        'de' => sprintf(
                            'Der Lauf "%s" wurde nicht geladen, weil dieser Shop die Pickware AI Runtime nicht erreichen kann. Bitte versuche es in einem Moment erneut.',
                            $runId,
                        ),
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'runId' => $runId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    /**
     * Runs are kept for a limited time, so a run the runtime no longer holds is gone rather than
     * broken.
     */
    public static function runNotFound(string $agentId, string $runId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUN_NOT_FOUND,
                    'title' => [
                        'en' => 'Run not found',
                        'de' => 'Lauf nicht gefunden',
                    ],
                    'detail' => [
                        'en' => sprintf(
                            'There is no run "%s" of this agent any more. Runs are kept for a limited time.',
                            $runId,
                        ),
                        'de' => sprintf(
                            'Es gibt keinen Lauf "%s" dieses Agenten mehr. Läufe werden nur eine begrenzte Zeit aufbewahrt.',
                            $runId,
                        ),
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'runId' => $runId,
                    ],
                ]),
            ]),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function agentNotRegistered(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::AGENT_NOT_REGISTERED,
                    'title' => [
                        'en' => 'Agent was not saved',
                        'de' => 'Agent wurde nicht gespeichert',
                    ],
                    'detail' => [
                        'en' => 'The agent was not saved, because it could not be registered in the Pickware AI runtime. Please try again in a moment.',
                        'de' => 'Der Agent wurde nicht gespeichert, weil er nicht in der Pickware AI Runtime registriert werden konnte. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function agentNotDeleted(string $agentId, Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Agent was not deleted',
                        'de' => 'Agent wurde nicht gelöscht',
                    ],
                    'detail' => [
                        'en' => 'The agent was not deleted, because it could not be deleted in the Pickware AI runtime. Please try again in a moment.',
                        'de' => 'Der Agent wurde nicht gelöscht, weil er nicht in der Pickware AI Runtime gelöscht werden konnte. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function agentDeletionRejected(string $agentId, AgentRuntimeUnavailableException $rejection): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Agent was not deleted',
                        'de' => 'Agent wurde nicht gelöscht',
                    ],
                    'detail' => [
                        'en' => 'The agent was not deleted, because the Pickware AI runtime refused it.',
                        'de' => 'Der Agent wurde nicht gelöscht, weil die Pickware AI Runtime das Löschen abgelehnt hat.',
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $rejection->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_BAD_GATEWAY,
            $rejection,
        );
    }

    /**
     * The runtime answered and refused the registration, so trying again unchanged cannot help.
     */
    public static function agentRegistrationRejected(string $agentId, AgentRuntimeUnavailableException $rejection): self
    {
        $reportedReason = $rejection->getReportedReason();
        if ($reportedReason === null) {
            $englishDetail = 'The agent was not saved, because the Pickware AI runtime refused it.';
            $germanDetail = 'Der Agent wurde nicht gespeichert, weil die Pickware AI Runtime ihn abgelehnt hat.';
        } else {
            $englishDetail = sprintf('The agent was not saved, because the Pickware AI runtime refused it: %s', $reportedReason);
            $germanDetail = sprintf('Der Agent wurde nicht gespeichert, weil die Pickware AI Runtime ihn abgelehnt hat: %s', $reportedReason);
        }

        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::AGENT_NOT_REGISTERED,
                    'title' => [
                        'en' => 'Agent was not saved',
                        'de' => 'Agent wurde nicht gespeichert',
                    ],
                    'detail' => [
                        'en' => $englishDetail,
                        'de' => $germanDetail,
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'reason' => $rejection->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_BAD_GATEWAY,
            $rejection,
        );
    }

    public static function runtimeIsStillBeingSetUp(Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNTIME_NOT_READY,
                    'title' => [
                        'en' => 'Pickware AI runtime is still being set up',
                        'de' => 'Pickware AI Runtime wird noch eingerichtet',
                    ],
                    'detail' => [
                        'en' => 'The request was not carried out, because the Pickware AI runtime of this shop is still being set up. Try again in a moment.',
                        'de' => 'Die Anfrage wurde nicht ausgeführt, weil die Pickware AI Runtime dieses Shops noch eingerichtet wird. Versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function runtimeSetupFailed(Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNTIME_SETUP_FAILED,
                    'title' => [
                        'en' => 'Setting up the Pickware AI runtime failed',
                        'de' => 'Einrichten der Pickware AI Runtime fehlgeschlagen',
                    ],
                    'detail' => [
                        'en' => 'The request was not carried out, because setting up the Pickware AI runtime of this shop failed.',
                        'de' => 'Die Anfrage wurde nicht ausgeführt, weil das Einrichten der Pickware AI Runtime dieses Shops fehlgeschlagen ist.',
                    ],
                    'meta' => [
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function runtimeIsUnavailable(Throwable $previous): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::RUNTIME_UNAVAILABLE,
                    'title' => [
                        'en' => 'Pickware AI runtime unavailable',
                        'de' => 'Pickware AI Runtime nicht verfügbar',
                    ],
                    'detail' => [
                        'en' => 'The Pickware AI runtime did not complete the request. Please try again in a moment.',
                        'de' => 'Die Pickware AI Runtime hat die Anfrage nicht abgeschlossen. Bitte versuche es in einem Moment erneut.',
                    ],
                    'meta' => [
                        'reason' => $previous->getMessage(),
                    ],
                ]),
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
            $previous,
        );
    }

    public static function agentsFeatureIsNotActive(): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::AGENTS_FEATURE_NOT_ACTIVE,
                    'title' => [
                        'en' => 'Custom agents feature is not active',
                        'de' => 'Funktion für eigene Agenten ist nicht aktiv',
                    ],
                    'detail' => [
                        'en' => 'The custom agents feature is not active in this shop.',
                        'de' => 'Die Funktion für eigene Agenten ist in diesem Shop nicht aktiv.',
                    ],
                ]),
            ]),
            Response::HTTP_CONFLICT,
        );
    }

    public static function scheduleNeedsCronExpression(): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::INCOMPLETE_SCHEDULE,
                    'title' => [
                        'en' => 'Agent schedule is incomplete',
                        'de' => 'Zeitplan des Agenten ist unvollständig',
                    ],
                    'detail' => [
                        'en' => 'An agent schedule needs a five-field UNIX cron expression in "cron", e.g. "0 7 * * 5".',
                        'de' => 'Ein Zeitplan für einen Agenten braucht in "cron" einen UNIX-Cron-Ausdruck mit fünf Feldern, z. B. "0 7 * * 5".',
                    ],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    public static function invalidTimezone(): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::INVALID_TIMEZONE,
                    'title' => [
                        'en' => 'Agent timezone is invalid',
                        'de' => 'Zeitzone des Agenten ist ungültig',
                    ],
                    'detail' => [
                        'en' => 'An agent needs an IANA timezone name, e.g. "Europe/Berlin". Without one, a new agent takes the timezone of the user who creates it.',
                        'de' => 'Ein Agent braucht einen IANA-Zeitzonennamen, z. B. "Europe/Berlin". Ohne Angabe übernimmt ein neuer Agent die Zeitzone des Benutzers, der ihn anlegt.',
                    ],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    /**
     * @param list<string> $subscribableEventTypes
     */
    public static function unknownShopEvent(string $eventType, array $subscribableEventTypes): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'code' => self::UNKNOWN_SHOP_EVENT,
                    'title' => [
                        'en' => 'Unknown shop event',
                        'de' => 'Unbekanntes Shop-Ereignis',
                    ],
                    'detail' => [
                        'en' => sprintf(
                            'There is no shop event "%s" an agent can be run on. Use one of: %s.',
                            $eventType,
                            implode(', ', $subscribableEventTypes),
                        ),
                        'de' => sprintf(
                            'Es gibt kein Shop-Ereignis "%s", auf das ein Agent reagieren kann. Verwende eines von: %s.',
                            $eventType,
                            implode(', ', $subscribableEventTypes),
                        ),
                    ],
                    'meta' => ['eventType' => $eventType],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    public static function agentOperatingProfileDecisionNeedsUser(): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'No user',
                        'de' => 'Kein Benutzer',
                    ],
                    'detail' => [
                        'en' => 'Only a user can decide on a change to an agent\'s working method, but this request was not made by one.',
                        'de' => 'Über eine Änderung der Arbeitsweise eines Agenten kann nur ein Benutzer entscheiden, aber diese Anfrage stammt von keinem Benutzer.',
                    ],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    public static function agentOperatingProfileDecisionDoesNotFitChange(
        AgentOperatingProfileChangeType $changeType,
        AgentOperatingProfileDecision $decision,
    ): self {
        $allowedDecisions = implode(
            ', ',
            array_map(
                fn(AgentOperatingProfileDecision $allowedDecision) => sprintf('\'%s\'', $allowedDecision->value),
                $changeType->getAllowedDecisions(),
            ),
        );

        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Decision does not fit the change',
                        'de' => 'Entscheidung passt nicht zur Änderung',
                    ],
                    'detail' => [
                        'en' => sprintf(
                            'A change of the type \'%s\' cannot be decided with \'%s\'. Decide it with one of: %s.',
                            $changeType->value,
                            $decision->value,
                            $allowedDecisions,
                        ),
                        'de' => sprintf(
                            'Eine Änderung vom Typ \'%s\' kann nicht mit \'%s\' entschieden werden. Entscheide sie mit einer dieser Möglichkeiten: %s.',
                            $changeType->value,
                            $decision->value,
                            $allowedDecisions,
                        ),
                    ],
                    'meta' => [
                        'changeType' => $changeType->value,
                        'decision' => $decision->value,
                    ],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    public static function agentOperatingProfileDecisionOnPickwareAgent(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Pickware agent has no working method',
                        'de' => 'Pickware-Agent hat keine Arbeitsweise',
                    ],
                    'detail' => [
                        'en' => 'The Pickware agent is run by Pickware itself and has no working method that could be changed in this shop.',
                        'de' => 'Der Pickware-Agent wird von Pickware selbst betrieben und hat keine Arbeitsweise, die in diesem Shop geändert werden könnte.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }

    public static function agentOperatingProfileChangeNotFound(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Change not found',
                        'de' => 'Änderung nicht gefunden',
                    ],
                    'detail' => [
                        'en' => 'There is no such change to the working method of this agent.',
                        'de' => 'Es gibt keine solche Änderung an der Arbeitsweise dieses Agenten.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function taskTemplateIsFixed(
        string $agentId,
        ?string $storedTaskTemplateId,
        string $requestedTaskTemplateId,
    ): self {
        if ($storedTaskTemplateId === null) {
            $englishOrigin = 'without a task template';
            $germanOrigin = 'ohne Aufgabenvorlage';
        } else {
            $englishOrigin = sprintf('from the task template \'%s\'', $storedTaskTemplateId);
            $germanOrigin = sprintf('aus der Aufgabenvorlage \'%s\'', $storedTaskTemplateId);
        }

        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Task template cannot be changed',
                        'de' => 'Aufgabenvorlage kann nicht geändert werden',
                    ],
                    'detail' => [
                        'en' => sprintf(
                            'An agent\'s task template is fixed when the agent is created. This agent was created %s, so it cannot be switched to \'%s\'. Create a new agent from that template instead.',
                            $englishOrigin,
                            $requestedTaskTemplateId,
                        ),
                        'de' => sprintf(
                            'Die Aufgabenvorlage eines Agenten wird bei seiner Erstellung festgelegt. Dieser Agent wurde %s erstellt und kann deshalb nicht auf \'%s\' umgestellt werden. Erstelle stattdessen einen neuen Agenten aus dieser Vorlage.',
                            $germanOrigin,
                            $requestedTaskTemplateId,
                        ),
                    ],
                    'meta' => [
                        'agentId' => $agentId,
                        'storedTaskTemplateId' => $storedTaskTemplateId,
                        'requestedTaskTemplateId' => $requestedTaskTemplateId,
                    ],
                ]),
            ]),
            Response::HTTP_BAD_REQUEST,
        );
    }
}
