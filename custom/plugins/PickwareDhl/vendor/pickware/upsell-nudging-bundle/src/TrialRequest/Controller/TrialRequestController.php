<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UpsellNudgingBundle\TrialRequest\Controller;

use Pickware\UpsellNudgingBundle\NudgedFeatureName;
use Pickware\UpsellNudgingBundle\TrialRequest\TrialRequestException;
use Pickware\UpsellNudgingBundle\TrialRequest\TrialRequestNotAuthorizedException;
use Pickware\UpsellNudgingBundle\TrialRequest\TrialRequestSource;
use Pickware\UpsellNudgingBundle\TrialRequest\TrialRequestSubmissionService;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Regex;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class TrialRequestController
{
    public function __construct(
        private readonly TrialRequestSubmissionService $trialRequestSubmissionService,
    ) {}

    #[Route(
        path: '/api/_action/upsell-nudging/request-trial',
        methods: ['POST'],
    )]
    public function requestTrial(
        #[JsonParameter(validations: [new Regex(NudgedFeatureName::PATTERN)])] string $featureName,
        #[JsonParameter] TrialRequestSource $source,
        Context $context,
    ): Response {
        try {
            $this->trialRequestSubmissionService->submit($featureName, $source, $context);
        } catch (TrialRequestNotAuthorizedException $exception) {
            return $exception->serializeToJsonApiError()->toJsonApiErrorResponse(Response::HTTP_FORBIDDEN);
        } catch (TrialRequestException $exception) {
            return $exception->serializeToJsonApiError()->toJsonApiErrorResponse(Response::HTTP_PRECONDITION_FAILED);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/upsell-nudging/trial-request-availability',
        methods: ['GET'],
    )]
    public function getTrialRequestAvailability(): Response
    {
        $trialRequestStatus = $this->trialRequestSubmissionService->getTrialRequestStatus();

        return new JsonResponse([
            'isTrialRequestAvailable' => $trialRequestStatus->isTrialRequestAvailable(),
            'hasEndedHigherPlanTrial' => $trialRequestStatus->hasEndedHigherPlanTrial(),
            'pendingRequestFeatureNames' => $trialRequestStatus->getPendingRequestFeatureNames(),
        ]);
    }
}
