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

use BackedEnum;
use InvalidArgumentException;
use LogicException;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\JsonRequestParameterException;
use ReflectionEnum;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use ValueError;

/**
 * A subscriber and resolver, that maps marked controller parameters to their specified values from incoming JSON requests
 * and validates them with the given type.
 */
class JsonRequestValueResolver implements ValueResolverInterface, EventSubscriberInterface
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {}

    /**
     * @return iterable<JsonParameter>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        /** @var JsonParameter $attribute */
        $attribute = $argument->getAttributesOfType(
            JsonParameter::class,
            flags: ArgumentMetadata::IS_INSTANCEOF, // Also allow child-classes like MapUuidRequestParameter
        )[0] ?? null;

        if (!$attribute) {
            return [];
        }

        if ($argument->isVariadic()) {
            throw new LogicException(sprintf('Mapping variadic argument "$%s" is not supported.', $argument->getName()));
        }

        $attribute->setArgumentMetadata($argument);

        return [$attribute];
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER_ARGUMENTS => 'onKernelControllerArguments',
        ];
    }

    public function onKernelControllerArguments(ControllerArgumentsEvent $event): void
    {
        $mapRequestParameter = function(mixed $controllerArgument) use ($event) {
            if (!$controllerArgument instanceof JsonParameter) {
                return $controllerArgument;
            }

            $argumentMetadata = $controllerArgument->getArgumentMetadata();
            $type = $argumentMetadata->getType();

            if (!$type) {
                throw JsonRequestParameterException::create(
                    sprintf(
                        'Could not format the "$%s" controller argument: argument should be typed.',
                        $argumentMetadata->getName(),
                    ),
                );
            }

            $request = $event->getRequest();
            $requestParameters = $request->request->all();
            $argumentValue = $requestParameters[$argumentMetadata->getName()] ?? null;

            if ($argumentValue === null) {
                $argumentValue = match (true) {
                    $argumentMetadata->hasDefaultValue() => $argumentMetadata->getDefaultValue(),
                    $argumentMetadata->isNullable() => null,
                    default => throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: argument should not be null.',
                            $argumentMetadata->getName(),
                        ),
                    ),
                };
            }

            if ($argumentValue === null && $argumentMetadata->isNullable()) {
                $payload = null;
            } elseif (is_subclass_of($type, BackedEnum::class)) {
                $enumType = (new ReflectionEnum($type))->getBackingType()?->getName();
                if ($enumType === 'string' && !is_string($argumentValue)) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: argument should be of type string.',
                            $argumentMetadata->getName(),
                        ),
                    );
                }
                if ($enumType === 'int' && !is_int($argumentValue)) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: argument should be of type int.',
                            $argumentMetadata->getName(),
                        ),
                    );
                }

                try {
                    $payload = $type::from($argumentValue);
                } catch (ValueError $e) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: invalid value for enum %s.',
                            $argumentMetadata->getName(),
                            $type,
                        ),
                        $e,
                    );
                }
            } elseif (!is_array($argumentValue) || in_array($type, ['string', 'int', 'float', 'bool'], true)) {
                $typeValidationFunction = 'is_' . $type;

                // JSON numbers without a fractional part are decoded as int. Normalize int values for float-typed
                // arguments before running strict type validation.
                if ($type === 'float' && is_int($argumentValue)) {
                    $argumentValue = (float) $argumentValue;
                }

                if (!$typeValidationFunction($argumentValue)) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: argument should be of type %s.',
                            $argumentMetadata->getName(),
                            $type,
                        ),
                    );
                }
                $payload = $argumentValue;
            } elseif ($type === 'array') {
                $payload = $argumentValue;
            } elseif (method_exists($type, 'fromArray') && is_callable([$type, 'fromArray'])) {
                try {
                    $payload = call_user_func(sprintf('%s::fromArray', $type), $argumentValue);
                } catch (InvalidArgumentException $e) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: %s',
                            $argumentMetadata->getName(),
                            $e->getMessage(),
                        ),
                        $e,
                    );
                }
            } else {
                try {
                    $payload = $this->serializer->deserialize(
                        Json::stringify($argumentValue),
                        $type,
                        'json',
                        [DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true],
                    );
                } catch (PartialDenormalizationException $e) {
                    throw JsonRequestParameterException::create(
                        sprintf(
                            'Could not format the "$%s" controller argument: %s',
                            $argumentMetadata->getName(),
                            implode(
                                ' ',
                                array_map(
                                    fn(NotNormalizableValueException $error) => sprintf(
                                        $error->getExpectedTypes() ? '"%s" should be of type %s.' : '"%s" has an unexpected type.',
                                        $error->getPath() ?? $argumentMetadata->getName(),
                                        implode('|', $error->getExpectedTypes() ?? []),
                                    ),
                                    $e->getErrors(),
                                ),
                            ),
                        ),
                        $e,
                    );
                }
            }

            // Only without explicit constraints does the validator check the constraints an object's class declares;
            // any other value needs a constraint list, even an empty one.
            $hasNoValidations = count($controllerArgument->validations) === 0;
            $violations = $this->validator->validate(
                $payload,
                is_object($payload) && $hasNoValidations ? null : $controllerArgument->validations,
            );

            if (count($violations)) {
                throw JsonRequestParameterException::create(
                    implode(
                        "\n",
                        array_map(
                            function(ConstraintViolationInterface $violation) {
                                if ($violation->getPropertyPath() === '') {
                                    return $violation->getMessage();
                                }

                                return sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
                            },
                            iterator_to_array($violations),
                        ),
                    ),
                    new ValidationFailedException($payload, $violations),
                );
            }

            return $payload;
        };

        $controllerArguments = $event->getArguments();
        $newArguments = array_map($mapRequestParameter, $controllerArguments);

        $event->setArguments($newArguments);
    }
}
