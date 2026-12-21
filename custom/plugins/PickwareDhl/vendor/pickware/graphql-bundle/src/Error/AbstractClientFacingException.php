<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Throwable;

/**
 * Convenience base class implementing every aspect of
 * {@see ClientFacingException} so concrete exception types only have to
 * supply their stable {@see CODE} constant and constructor signature.
 */
#[Exclude]
abstract class AbstractClientFacingException extends RuntimeException implements ClientFacingException
{
    /**
     * Concrete subclasses MUST override this with their stable error
     * code. Keeping it as a constant lets the formatter classify
     * exceptions without instantiating them and keeps the wire contract
     * grep-able.
     */
    public const CODE = 'INTERNAL';

    /**
     * @param array<string, scalar|array<array-key, scalar>|null> $extensions
     */
    public function __construct(
        string $message,
        private readonly array $extensions = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function isClientSafe(): bool
    {
        return true;
    }

    public function code(): string
    {
        return static::CODE;
    }

    /**
     * @return array<string, scalar|array<array-key, scalar>|null>
     */
    public function extensions(): array
    {
        return $this->extensions;
    }
}
