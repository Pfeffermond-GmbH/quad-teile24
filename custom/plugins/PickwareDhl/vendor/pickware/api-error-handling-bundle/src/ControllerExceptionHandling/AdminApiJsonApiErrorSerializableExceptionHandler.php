<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle\ControllerExceptionHandling;

use DateTimeInterface;
use Pickware\ApiErrorHandlingBundle\ExceptionClassification\JsonApiExceptionBoundaryPolicy;
use Pickware\ApiErrorHandlingBundle\ExceptionClassification\JsonApiExceptionClassifier;
use Pickware\ApiErrorHandlingBundle\ServerOverloadException\ServerOverloadException;
use Pickware\DalBundle\DirectEntityWriteRouteMatcher;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\PhpStandardLibrary\Json\Json;
use function Pickware\PhpStandardLibrary\Language\convertExceptionToArray;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Throwable;

class AdminApiJsonApiErrorSerializableExceptionHandler implements EventSubscriberInterface
{
    // Use Priority 0 because Shopware uses -1 in its  ResponseExceptionListener, and we want to run BEFORE
    // Shopware. Otherwise, Shopware would handle our error.
    public const PRIORITY = 0;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly JsonApiExceptionClassifier $jsonApiExceptionClassifier,
        private readonly DirectEntityWriteRouteMatcher $directEntityWriteRouteMatcher,
        private readonly bool $debug,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ExceptionEvent::class => [
                'onKernelException',
                self::PRIORITY,
            ],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $routeScopes = $event->getRequest()->attributes->get(PlatformRequest::ATTRIBUTE_ROUTE_SCOPE) ?? [];
        // Only the Admin API uses JSON API therefore we can only respond with JSON API error here.
        if (!in_array(ApiRouteScope::ID, $routeScopes)) {
            return;
        }

        $throwable = $event->getThrowable();
        $classification = $this->jsonApiExceptionClassifier->classify(
            $throwable,
            new JsonApiExceptionBoundaryPolicy(
                writeAuthoredByClient: $this->directEntityWriteRouteMatcher->matches($event->getRequest()),
                statusWithoutHttpStatusAttribute: Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        );
        if ($classification === null) {
            return;
        }

        // Setting a response stops propagation, so Symfony's ErrorListener never logs the exception itself.
        $classification->log(
            $this->logger,
            sprintf('Admin API exception serialized to JSON:API error response: %s', $throwable->getMessage()),
            ['exception' => $throwable],
        );

        $response = $classification->getErrors()->toJsonApiErrorResponse($classification->getStatus());
        if ($throwable instanceof ServerOverloadException && $throwable->getRetryAfter()) {
            $response->headers->set(
                'Retry-After',
                $throwable->getRetryAfter()->format(DateTimeInterface::RFC7231),
            );
        }

        if ($this->debug) {
            $json = Json::decodeToObject($response->getContent());
            $json->_exceptionDetails = $this->getExceptionDetails($throwable);
            $response->setData($json);
        }

        $event->setResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function getExceptionDetails(Throwable $exception): array
    {
        $details = convertExceptionToArray($exception);
        $previous = $exception->getPrevious();

        if ($previous) {
            $details['previous'] = self::getExceptionDetails($previous);

            if ($previous instanceof JsonApiErrorSerializable) {
                $details['previous']['jsonApiError'] = $previous->serializeToJsonApiError();
            }
            if ($previous instanceof JsonApiErrorsSerializable) {
                $details['previous']['jsonApiErrors'] = $previous->serializeToJsonApiErrors();
            }
        }

        return $details;
    }
}
