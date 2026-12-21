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

use Closure;
use InvalidArgumentException;
use JsonException;
use Opis\JsonSchema\Uri;
use Opis\JsonSchema\Validator;
use Pickware\PhpStandardLibrary\Json\Json;
use RuntimeException;
use stdClass;

/**
 * @phpstan-type ResolvedSchema object{properties?: array<string, mixed>, required?: string[], additionalProperties?: bool}
 */
class JsonSchema
{
    public function __construct(private readonly stdClass $schema) {}

    /**
     * @param array<string, mixed> $schemaArray
     */
    public static function createFromSchemaArray(array $schemaArray): self
    {
        $jsonSchema = Json::stringify($schemaArray);
        $schema = Json::decodeToObject($jsonSchema);

        return new self($schema);
    }

    public static function createFromJsonString(string $jsonString): self
    {
        $schema = Json::decodeToObject($jsonString);
        if (!($schema instanceof stdClass)) {
            throw new InvalidArgumentException('JSON schema does not contain a valid JSON object.');
        }

        return new self($schema);
    }

    public static function createFromFile(string $jsonSchemaFilePath): self
    {
        if (!file_exists($jsonSchemaFilePath)) {
            throw new RuntimeException(sprintf('Could not find the requested JSON schema in \'%s\'', $jsonSchemaFilePath));
        }
        $fileContents = file_get_contents($jsonSchemaFilePath);
        if ($fileContents === false) {
            throw new RuntimeException(sprintf('Could not read the JSON schema file at \'%s\'', $jsonSchemaFilePath));
        }

        try {
            $schema = Json::decodeToObject($fileContents);
            if (!($schema instanceof stdClass)) {
                throw new InvalidArgumentException(
                    sprintf('JSON schema does not contain a valid JSON object. File path: %s', $jsonSchemaFilePath),
                );
            }
        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('JSON schema does not contain valid json. File path: %s', $jsonSchemaFilePath),
                0,
                $exception,
            );
        }
        $schema->{'$id'} ??= self::createFileUri($jsonSchemaFilePath);

        return new self($schema);
    }

    /**
     * Creates an opis validator that loads the schema files that a schema references through its `file://` id.
     *
     * @param Closure(stdClass): stdClass $prepareDocument applied to every schema file the validator loads
     */
    public static function createOpisValidator(Closure $prepareDocument): Validator
    {
        $validator = new Validator();
        $validator->resolver()->registerProtocol(
            'file',
            fn(Uri $uri) => $prepareDocument(self::createFromFile(rawurldecode($uri->path()))->getSchemaObject()),
        );

        return $validator;
    }

    /**
     * @return string[]
     */
    public function getRequiredProperties(): array
    {
        return $this->schema->required ?? [];
    }

    /**
     * @return array<string>
     */
    public function getProperties(): array
    {
        return array_keys((array) ($this->schema->properties ?? []));
    }

    public function allowsAdditionalProperties(): bool
    {
        return $this->schema->additionalProperties ?? true;
    }

    public function getSchemaObject(): stdClass
    {
        return $this->schema;
    }

    private static function createFileUri(string $filePath): string
    {
        $absoluteFilePath = realpath($filePath);
        if ($absoluteFilePath === false) {
            throw new RuntimeException(sprintf('Could not resolve the path of the JSON schema file \'%s\'', $filePath));
        }

        return 'file://' . implode('/', array_map(rawurlencode(...), explode('/', $absoluteFilePath)));
    }
}
