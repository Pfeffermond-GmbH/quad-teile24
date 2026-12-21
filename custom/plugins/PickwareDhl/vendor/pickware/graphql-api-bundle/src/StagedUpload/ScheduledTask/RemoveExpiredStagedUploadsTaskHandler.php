<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\ScheduledTask;

use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: RemoveExpiredStagedUploadsTask::class)]
final class RemoveExpiredStagedUploadsTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly StagedUploadService $stagedUploadService,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $this->stagedUploadService->deleteExpiredStagedUploads(Context::createDefaultContext());
    }
}
