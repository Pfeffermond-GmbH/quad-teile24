<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle;

use LogicException;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Throwable;

/**
 * Compares two feature flag sets (e.g. a previous and a freshly refreshed license lease) and notifies the registered
 * FeatureFlagChangeHandlers about each feature flag whose state changed. Handlers declare the feature flag they react
 * to via #[HandlesFeatureFlagChange], so this notifier dispatches each change only to the handlers that care about it.
 * Handlers run only once the feature flags are final, so a change notified while they are computed (e.g. by a license
 * lease refresh within PickwareFeatureFlagsFilterEvent) is handled with the final feature flag states.
 */
class FeatureFlagChangeNotifier
{
    /** @var array<string, list<FeatureFlagChangeHandler>>|null */
    private ?array $handlersByFeatureFlagName = null;

    /**
     * @param iterable<FeatureFlagChangeHandler> $handlers
     */
    public function __construct(
        #[TaggedIterator('pickware_feature_flag.feature_flag_change_handler')]
        private readonly iterable $handlers,
        private readonly FeatureFlagService $featureFlagService,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param array<string, bool>|null $previousFeatureFlags The previously known feature flag states, or null if no
     *     previous set was observed (e.g. the very first license lease after connecting). A feature flag missing from
     *     a non-null set counts as inactive.
     * @param array<string, bool> $newFeatureFlags
     */
    public function notifyChanges(?array $previousFeatureFlags, array $newFeatureFlags): void
    {
        $handlersByFeatureFlagName = $this->getHandlersByFeatureFlagName();

        $allFeatureFlagNames = array_unique([
            ...array_keys($previousFeatureFlags ?? []),
            ...array_keys($newFeatureFlags),
        ]);
        foreach ($allFeatureFlagNames as $featureFlagName) {
            $newState = $newFeatureFlags[$featureFlagName] ?? false;
            $previousState = null;
            if ($previousFeatureFlags !== null) {
                $previousState = $previousFeatureFlags[$featureFlagName] ?? false;
            }

            // Whether a (previous -> new) transition notifies handlers. A previous state of null means no previous
            // feature flag set was observed (e.g. the very first license lease after connecting); a feature flag that
            // is now inactive then counts as unchanged, so handlers are not notified on every first lease for no reason.
            //
            // previous | new   | result
            // ---------+-------+----------
            // null     | false | continue
            // null     | true  | notify
            // true     | false | notify
            // true     | true  | continue
            // false    | false | continue
            // false    | true  | notify
            if ($previousState === $newState || ($previousState === null && $newState === false)) {
                continue;
            }

            $handlers = $handlersByFeatureFlagName[$featureFlagName] ?? [];
            if (count($handlers) === 0) {
                continue;
            }

            $featureFlagChange = new FeatureFlagChange($featureFlagName, $previousState, $newState);
            $this->featureFlagService->runOnceFeatureFlagsAreComputed(function() use ($handlers, $featureFlagChange): void {
                foreach ($handlers as $handler) {
                    // A misbehaving handler must not prevent the remaining handlers from being notified, nor break the
                    // surrounding process (e.g. a license lease refresh) that triggered the notification.
                    try {
                        $handler->handleFeatureFlagChange($featureFlagChange);
                    } catch (Throwable $error) {
                        $this->logger->error(
                            'A feature flag change handler failed to handle a feature flag change.',
                            [
                                'exception' => $error,
                                'handler' => $handler::class,
                                'featureFlagName' => $featureFlagChange->getName(),
                            ],
                        );
                    }
                }
            });
        }
    }

    /**
     * @return array<string, list<FeatureFlagChangeHandler>>
     */
    private function getHandlersByFeatureFlagName(): array
    {
        if ($this->handlersByFeatureFlagName !== null) {
            return $this->handlersByFeatureFlagName;
        }

        $handlersByFeatureFlagName = [];
        foreach ($this->handlers as $handler) {
            $attributes = (new ReflectionClass($handler))->getAttributes(HandlesFeatureFlagChange::class);
            if (count($attributes) === 0) {
                throw new LogicException(sprintf(
                    'The feature flag change handler "%s" must declare the feature flag it reacts to via at least one '
                    . '#[HandlesFeatureFlagChange] attribute.',
                    $handler::class,
                ));
            }
            $seenFeatureFlagNames = [];
            foreach ($attributes as $attribute) {
                $featureFlagName = $attribute->newInstance()->featureFlagName;
                if (isset($seenFeatureFlagNames[$featureFlagName])) {
                    throw new LogicException(sprintf(
                        'The feature flag change handler "%s" declares the feature flag "%s" more than once.',
                        $handler::class,
                        $featureFlagName,
                    ));
                }

                $seenFeatureFlagNames[$featureFlagName] = true;
                $handlersByFeatureFlagName[$featureFlagName][] = $handler;
            }
        }

        $this->handlersByFeatureFlagName = $handlersByFeatureFlagName;

        return $this->handlersByFeatureFlagName;
    }
}
