<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UpsellNudgingBundle\TrialRequest;

use DateTimeImmutable;
use Pickware\UpsellNudgingBundle\PickwareAccountInformation\PickwareAccountInformationRegistry;
use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\User\UserCollection;
use Shopware\Core\System\User\UserEntity;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class TrialRequestSubmissionService
{
    /**
     * @param EntityRepository<UserCollection> $userRepository
     */
    public function __construct(
        #[Autowire(service: 'user.repository')]
        private readonly EntityRepository $userRepository,
        private readonly PickwareAccountInformationRegistry $pickwareAccountInformationRegistry,
        private readonly TrialRequestSubmitterRegistry $trialRequestSubmitterRegistry,
        private readonly SubmittedTrialRequests $submittedTrialRequests,
        private readonly ClockInterface $clock,
    ) {}

    /**
     * Submits a free-trial request for the given feature to the Business Platform.
     *
     * The Business Platform derives the tenant, plan, and deployment type from the shop's Pickware Account
     * connection and notifies the support team.
     *
     * @throws TrialRequestException
     */
    public function submit(string $featureName, TrialRequestSource $source, Context $context): void
    {
        $requestSource = $context->getSource();
        if (!$requestSource instanceof AdminApiSource || !$requestSource->isAdmin()) {
            throw TrialRequestNotAuthorizedException::onlyAdminsMayRequestTrial();
        }

        $trialRequestSubmitter = $this->getConnectedTrialRequestSubmitter();
        if ($trialRequestSubmitter === null) {
            throw TrialRequestException::pickwareAccountNotConnected();
        }

        // An admin whose page loaded before another admin's request would otherwise reach support a second time.
        if (in_array($featureName, $this->getTrialRequestStatus()->getPendingRequestFeatureNames(), true)) {
            return;
        }

        $payload = [
            'featureName' => $featureName,
            'source' => $source->value,
        ];
        $requestingUser = $this->getRequestingUser($context);
        if ($requestingUser !== []) {
            $payload['requestingUser'] = $requestingUser;
        }

        $trialRequestSubmitter->submitTrialRequest($payload);
        $this->submittedTrialRequests->record($featureName, $this->clock->now());
    }

    public function getTrialRequestStatus(): TrialRequestStatus
    {
        $trialRequestAvailability = $this->getTrialRequestAvailability();
        $higherPlanTrialEndsAt = $trialRequestAvailability->higherPlanTrialEndsAt;
        $hasEndedHigherPlanTrial = $higherPlanTrialEndsAt !== null && $higherPlanTrialEndsAt <= $this->clock->now();

        // A request keeps blocking until the higher-plan trial it was made under has ended: only then has the
        // Business Platform's answer played out.
        $pendingRequests = array_filter(
            $this->submittedTrialRequests->getSubmittedAtByFeatureName(),
            static fn(DateTimeImmutable $submittedAt) => !$hasEndedHigherPlanTrial
                || $submittedAt >= $higherPlanTrialEndsAt,
        );

        return new TrialRequestStatus(
            isTrialRequestAvailable: $trialRequestAvailability->isTrialRequestAvailable,
            hasEndedHigherPlanTrial: $hasEndedHigherPlanTrial,
            pendingRequestFeatureNames: array_map(strval(...), array_keys($pendingRequests)),
        );
    }

    private function getTrialRequestAvailability(): TrialRequestAvailability
    {
        $trialRequestSubmitter = $this->getConnectedTrialRequestSubmitter();
        if ($trialRequestSubmitter instanceof TrialRequestAvailabilityProvider) {
            return $trialRequestSubmitter->getTrialRequestAvailability();
        }

        return new TrialRequestAvailability(
            isTrialRequestAvailable: false,
            higherPlanTrialEndsAt: null,
        );
    }

    private function getConnectedTrialRequestSubmitter(): ?TrialRequestSubmitter
    {
        if ($this->pickwareAccountInformationRegistry->getPickwareAccountInformation() === null) {
            return null;
        }

        return $this->trialRequestSubmitterRegistry->getTrialRequestSubmitter();
    }

    /**
     * @return array{firstName?: string, lastName?: string, email?: string, username?: string, aclRoles?: string[]}
     */
    private function getRequestingUser(Context $context): array
    {
        $source = $context->getSource();
        if (!$source instanceof AdminApiSource || $source->getUserId() === null) {
            return [];
        }

        $criteria = new Criteria([$source->getUserId()]);
        $criteria->addAssociation('aclRoles');
        $user = $this->userRepository->search($criteria, $context)->first();
        if (!$user instanceof UserEntity) {
            return [];
        }

        $aclRoleNames = array_values($user->getAclRoles()?->map(
            static fn($aclRole) => $aclRole->getName(),
        ) ?? []);

        return array_filter([
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'email' => $user->getEmail(),
            'username' => $user->getUsername(),
            'aclRoles' => $aclRoleNames,
        ]);
    }
}
