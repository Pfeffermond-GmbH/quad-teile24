<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ValidationBundle;

use JsonException;
use Pickware\PhpStandardLibrary\Json\Json;
use stdClass;

class JsonValidator
{
    /**
     * @deprecated Will be removed in 4.0.0. Use {@link self::validateJsonStringAgainstJsonSchema()} instead.
     */
    public function validateJsonAgainstSchema(string $json, string $jsonSchemaFilePath): void
    {
        $this->validateJsonStringAgainstJsonSchema($json, JsonSchema::createFromFile($jsonSchemaFilePath));
    }

    public function validateJsonStringAgainstJsonSchema(string $json, JsonSchema $jsonSchema): void
    {
        try {
            $object = Json::decodeToObject($json);
        } catch (JsonException $exception) {
            throw JsonValidatorException::invalidJson($exception);
        }

        $validator = JsonSchema::createOpisValidator(fn(stdClass $document) => $document);
        // Stop validation after the first error to avoid unnecessary processing. We only need to
        // know that the validation failed, not collect all possible errors.
        $validator->setMaxErrors(1);
        $result = $validator->validate(
            $object,
            $jsonSchema->getSchemaObject(),
        );

        if ($result->hasError()) {
            // In opis/json-schema v2, $result->error() returns a single root ValidationError that wraps the actual
            // errors as sub-errors (e.g. a "properties" root containing "oneOf", "type", etc.). In v1,
            // $result->getErrors() returned these errors as a flat list. To preserve the same error granularity for
            // consumers of this library, we unwrap the root error's sub-errors.
            $error = $result->error();
            $subErrors = $error->subErrors();
            if (count($subErrors) === 0) {
                $subErrors = [$error];
            }

            throw new JsonDoesNotValidateAgainstSchemaException(
                $subErrors,
                Json::decodeToArray($json),
            );
        }
    }
}
