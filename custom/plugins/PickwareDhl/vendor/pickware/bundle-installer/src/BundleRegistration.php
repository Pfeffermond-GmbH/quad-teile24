<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BundleInstaller;

use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Bundles register only once per kernel via a static flag, so a bundle shared by several plugins is added once. The
 * flag also keeps Plugin::getAdditionalBundles() empty for the code that calls it while the kernel runs (e.g. the
 * asset and theme handling of plugin lifecycle events), which would otherwise act on bundles other plugins still use.
 * The console commands below build a second container while the console kernel keeps running, so that container
 * ended up without our bundles (#3910, #17598). While one of them runs, bundles may therefore register again.
 */
class BundleRegistration implements EventSubscriberInterface
{
    private const COMMANDS_BUILDING_A_SECOND_CONTAINER = [
        'config:dump-reference',
        'debug:autowiring',
        'debug:config',
        'debug:container',
        'debug:router',
        'lint:container',
    ];

    private static bool $repeatedRegistrationAllowed = false;

    public static function getSubscribedEvents(): array
    {
        return [
            ConsoleEvents::COMMAND => 'onConsoleCommand',
            ConsoleEvents::TERMINATE => 'onConsoleTerminate',
        ];
    }

    /**
     * @param Collection<Bundle> $bundleCollection
     */
    public static function shouldSkipRepeatedRegistration(Bundle $bundle, Collection $bundleCollection): bool
    {
        return !self::$repeatedRegistrationAllowed || in_array($bundle, $bundleCollection->getElements(), true);
    }

    public function onConsoleCommand(ConsoleCommandEvent $event): void
    {
        self::$repeatedRegistrationAllowed = in_array(
            $event->getCommand()?->getName(),
            self::COMMANDS_BUILDING_A_SECOND_CONTAINER,
            true,
        );
    }

    public function onConsoleTerminate(): void
    {
        self::$repeatedRegistrationAllowed = false;
    }
}
