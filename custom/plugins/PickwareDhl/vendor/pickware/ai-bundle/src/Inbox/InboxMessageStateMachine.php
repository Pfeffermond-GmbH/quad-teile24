<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox;

use Pickware\InstallationLibrary\StateMachine\StateMachine;
use Pickware\InstallationLibrary\StateMachine\StateMachineState;

class InboxMessageStateMachine extends StateMachine
{
    public const TECHNICAL_NAME = 'pickware_ai.inbox_message';
    public const STATE_OPEN = 'open';
    public const STATE_IN_PROGRESS = 'in_progress';
    public const STATE_DONE = 'done';
    public const TRANSITION_CLAIM = 'claim';
    public const TRANSITION_RELEASE = 'release';
    public const TRANSITION_COMPLETE = 'complete';
    public const TRANSITION_RESOLVE = 'resolve';

    public function __construct()
    {
        $open = new StateMachineState(self::STATE_OPEN, [
            'de-DE' => 'Offen',
            'en-GB' => 'Open',
        ]);
        $inProgress = new StateMachineState(self::STATE_IN_PROGRESS, [
            'de-DE' => 'In Bearbeitung',
            'en-GB' => 'In progress',
        ]);
        $done = new StateMachineState(self::STATE_DONE, [
            'de-DE' => 'Erledigt',
            'en-GB' => 'Done',
        ]);

        $open->addTransitionToState($inProgress, self::TRANSITION_CLAIM);
        $open->addTransitionToState($done, self::TRANSITION_RESOLVE);
        $inProgress->addTransitionToState($open, self::TRANSITION_RELEASE);
        $inProgress->addTransitionToState($done, self::TRANSITION_COMPLETE);

        parent::__construct(
            self::TECHNICAL_NAME,
            [
                'de-DE' => 'Pickware AI Posteingang',
                'en-GB' => 'Pickware AI inbox',
            ],
            [
                $open,
                $inProgress,
                $done,
            ],
            $open,
        );
    }
}
