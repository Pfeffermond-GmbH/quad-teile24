<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ValidationBundle\Subscriber;

use LogicException;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Pickware\ValidationBundle\JsonSchema;
use Pickware\ValidationBundle\JsonValidator;
use Pickware\ValidationBundle\JsonValidatorException;
use Pickware\ValidationBundle\UnevaluatedPropertyRemover;
use ReflectionAttribute;
use ReflectionClass;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * A subscriber that checks whether the executed controller method is annotated with @JsonValidation and executes
 * a JSON validation for the request body if so.
 */
class JsonValidationAnnotationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly JsonValidator $jsonValidator,
        private readonly UnevaluatedPropertyRemover $unevaluatedPropertyRemover,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => [
                'onKernelController',
                // Use a low priority to ensure all other subscribers like authorization and context resolving did already run.
                -1000000,
            ],
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        if (!is_array($event->getController())) {
            return;
        }

        [$controllerObject, $method] = $event->getController();

        $reflectionClass = new ReflectionClass($controllerObject);
        $method = $reflectionClass->getMethod($method);
        $jsonValidationAttributes = $method->getAttributes(JsonValidation::class);

        if (empty($jsonValidationAttributes)) {
            return;
        }

        $controllerFileName = $reflectionClass->getFileName();
        if ($controllerFileName === false) {
            throw new LogicException(sprintf(
                'Controller \'%s\' has no file to resolve its JSON validation schema path against.',
                $reflectionClass->getName(),
            ));
        }

        $jsonSchemas = array_map(
            fn(ReflectionAttribute $attribute) => JsonSchema::createFromFile(
                dirname($controllerFileName) . '/' . $attribute->newInstance()->schemaFilePath,
            ),
            $jsonValidationAttributes,
        );

        if (count($jsonSchemas) > 1) {
            foreach ($jsonSchemas as $jsonSchema) {
                if ($this->unevaluatedPropertyRemover->removesUnevaluatedProperties($jsonSchema)) {
                    throw new LogicException(sprintf(
                        'The action \'%s\' validates its request body against several JSON schemas, so a schema '
                        . 'cannot tell which properties the others evaluate and must not set \'%s\'. Compose the '
                        . 'schemas into one with \'$ref\' instead.',
                        $reflectionClass->getName() . '::' . $method->getName(),
                        UnevaluatedPropertyRemover::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                    ));
                }
            }
        }

        $request = $event->getRequest();
        $content = $request->getContent();
        try {
            if (count($jsonSchemas) === 1) {
                $validatedContent = $this->unevaluatedPropertyRemover->validateAndRemoveUnevaluatedProperties(
                    $content,
                    $jsonSchemas[0],
                );
            } else {
                foreach ($jsonSchemas as $jsonSchema) {
                    $this->jsonValidator->validateJsonStringAgainstJsonSchema($content, $jsonSchema);
                }
                $validatedContent = $content;
            }
        } catch (JsonValidatorException $exception) {
            $response = $exception->serializeToJsonApiError()->setStatus(Response::HTTP_BAD_REQUEST)->toJsonApiErrorResponse();
            $event->setController(fn() => $response);

            return;
        }

        // Shopware fills the request bag from the body only for a JSON content type, so for any other content type it
        // would hold something else than the validated JSON.
        if ($validatedContent === $content && str_starts_with($request->headers->get('Content-Type', ''), 'application/json')) {
            return;
        }
        $validatedPayload = Json::decodeToArray($validatedContent);
        if (is_array($validatedPayload)) {
            $request->request->replace($validatedPayload);
        }
    }
}
