<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Model;

/**
 * What an agent wants from the reader of a message. It is deliberately separate from the message
 * state: a message that requires a contribution is still open once it has been read, and a result
 * report is a result even after it has been completed.
 */
enum InboxMessageType: string
{
    case ContributionRequired = 'contribution-required';
    case Deviation = 'deviation';
    case Result = 'result';
}
