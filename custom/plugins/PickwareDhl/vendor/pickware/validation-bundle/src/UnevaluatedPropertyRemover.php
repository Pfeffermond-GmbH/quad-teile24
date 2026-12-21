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

use LogicException;
use Opis\JsonSchema\Errors\ValidationError;
use Pickware\PhpStandardLibrary\Json\Json;
use stdClass;

class UnevaluatedPropertyRemover
{
    public const REMOVE_UNEVALUATED_PROPERTIES_KEYWORD = 'x-removeUnevaluatedProperties';
    private const DRAFT_2020_12_SCHEMA_URI = 'https://json-schema.org/draft/2020-12/schema';
    private const IN_PLACE_APPLICATOR_KEYWORDS = [
        'allOf',
        'anyOf',
        'oneOf',
        'not',
        'if',
        'then',
        'else',
        'dependentSchemas',
    ];
    private const SCHEMA_MAP_KEYWORDS = [
        'properties',
        'patternProperties',
        '$defs',
        'definitions',
    ];

    public function __construct(private readonly JsonValidator $jsonValidator) {}

    /**
     * Whether the keyword {@link self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD} occurs anywhere in the schema document.
     * The documents it references are not inspected.
     */
    public function removesUnevaluatedProperties(JsonSchema $jsonSchema): bool
    {
        return $this->containsRemovalKeyword($jsonSchema->getSchemaObject());
    }

    /**
     * @return string the given JSON itself when the schema removes no property
     */
    public function validateAndRemoveUnevaluatedProperties(string $json, JsonSchema $jsonSchema): string
    {
        $this->jsonValidator->validateJsonStringAgainstJsonSchema($json, $jsonSchema);
        $data = Json::decodeToObject($json);

        $validator = JsonSchema::createOpisValidator(
            fn(stdClass $document) => $this->withUnevaluatedPropertiesNextToRemovalKeyword($document),
        );
        $validator->setStopAtFirstError(false);
        $validator->setMaxErrors(PHP_INT_MAX);
        $schema = $this->withUnevaluatedPropertiesNextToRemovalKeyword($jsonSchema->getSchemaObject());

        $hasRemovedProperties = false;
        while (true) {
            $result = $validator->validate($data, $schema);
            if ($result->isValid()) {
                break;
            }

            $leafErrors = $this->collectLeafErrors($result->error(), []);
            $removalErrors = array_values(array_filter(
                $leafErrors,
                fn(ValidationError $error) => $this->isRemovalError($error),
            ));
            $otherErrors = array_values(array_filter(
                $leafErrors,
                fn(ValidationError $error) => !$this->isRemovalError($error),
            ));
            if (count($otherErrors) > 0) {
                throw new LogicException(sprintf(
                    'The JSON validates against its schema, but fails \'%s\' at \'%s\' once \'%s\' rejects the '
                    . 'unevaluated properties. Set it only on the schemas that describe an object as a whole.',
                    $otherErrors[0]->keyword(),
                    $this->formatDataPath($otherErrors[0]->data()->fullPath()),
                    self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                ));
            }

            $this->removeReportedProperties($data, $removalErrors);
            $hasRemovedProperties = true;
        }

        return $hasRemovedProperties ? Json::stringify($data) : $json;
    }

    private function withUnevaluatedPropertiesNextToRemovalKeyword(stdClass $document): stdClass
    {
        $preparedDocument = Json::decodeToObject(Json::stringify($document));
        $usesRemovalKeyword = $this->addUnevaluatedPropertiesNextToRemovalKeyword($preparedDocument, false, false);
        if ($usesRemovalKeyword && ($preparedDocument->{'$schema'} ?? null) !== self::DRAFT_2020_12_SCHEMA_URI) {
            throw new LogicException(sprintf(
                'The JSON schema \'%s\' sets \'%s\', which needs the draft \'%s\' as its \'$schema\'.',
                $preparedDocument->{'$id'} ?? '',
                self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                self::DRAFT_2020_12_SCHEMA_URI,
            ));
        }

        return $preparedDocument;
    }

    private function containsRemovalKeyword(mixed $node): bool
    {
        if ($node instanceof stdClass && ($node->{self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD} ?? null) === true) {
            return true;
        }
        if (!($node instanceof stdClass) && !is_array($node)) {
            return false;
        }
        foreach ((array) $node as $child) {
            if ($this->containsRemovalKeyword($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param stdClass|array<mixed> $node
     * @param bool $isSchemaMap whether the node maps property names or definition names to schemas
     */
    private function addUnevaluatedPropertiesNextToRemovalKeyword(
        stdClass|array $node,
        bool $isInPlaceApplicatorMember,
        bool $isSchemaMap,
    ): bool {
        $usesRemovalKeyword = false;
        $children = $node instanceof stdClass ? get_object_vars($node) : $node;
        foreach ($children as $key => $child) {
            if (!($child instanceof stdClass) && !is_array($child)) {
                continue;
            }
            $isChildInPlaceApplicatorMember = $isInPlaceApplicatorMember;
            $isChildSchemaMap = false;
            if ($node instanceof stdClass && $isSchemaMap) {
                $isChildInPlaceApplicatorMember = false;
            } elseif ($node instanceof stdClass) {
                $isChildInPlaceApplicatorMember = in_array($key, self::IN_PLACE_APPLICATOR_KEYWORDS, true);
                $isChildSchemaMap = in_array($key, self::SCHEMA_MAP_KEYWORDS, true);
            }
            if ($node instanceof stdClass && $key === 'dependentSchemas' && $child instanceof stdClass) {
                // Its members are the values of a map, not of a list.
                $child = get_object_vars($child);
            }
            $usesRemovalKeyword = $this->addUnevaluatedPropertiesNextToRemovalKeyword(
                $child,
                $isChildInPlaceApplicatorMember,
                $isChildSchemaMap,
            ) || $usesRemovalKeyword;
        }

        if (
            !($node instanceof stdClass)
            || $isSchemaMap
            || ($node->{self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD} ?? null) !== true
        ) {
            return $usesRemovalKeyword;
        }
        if ($isInPlaceApplicatorMember) {
            throw new LogicException(sprintf(
                'The JSON schema sets \'%s\' in a member of \'%s\'. Set it only on the schema that describes the object '
                . 'as a whole, because a member does not see the properties the other members evaluate.',
                self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                implode('\', \'', self::IN_PLACE_APPLICATOR_KEYWORDS),
            ));
        }
        if (isset($node->{'$ref'})) {
            throw new LogicException(sprintf(
                'The JSON schema sets \'%s\' next to \'$ref\'. Compose the referenced schema with \'allOf\' instead, '
                . 'because a referenced schema that sets it too does not see the properties declared next to \'$ref\'.',
                self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
            ));
        }
        if (isset($node->unevaluatedProperties)) {
            throw new LogicException(sprintf(
                'The JSON schema sets both \'%s\' and \'unevaluatedProperties\' in one schema.',
                self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
            ));
        }
        $node->unevaluatedProperties = false;

        return true;
    }

    /**
     * @param list<array<int|string>> $inPlaceApplicatorDataPaths
     * @return list<ValidationError>
     */
    private function collectLeafErrors(ValidationError $error, array $inPlaceApplicatorDataPaths): array
    {
        if (in_array($error->keyword(), self::IN_PLACE_APPLICATOR_KEYWORDS, true)) {
            $inPlaceApplicatorDataPaths[] = $error->data()->fullPath();
        }

        $subErrors = $error->subErrors();
        if (count($subErrors) > 0) {
            return array_merge(...array_map(
                fn(ValidationError $subError) => $this->collectLeafErrors($subError, $inPlaceApplicatorDataPaths),
                $subErrors,
            ));
        }

        if ($this->isRemovalError($error) && in_array($error->data()->fullPath(), $inPlaceApplicatorDataPaths, true)) {
            throw new LogicException(sprintf(
                'The JSON schema sets \'%s\' in a schema that a member of \'%s\' references for the object at \'%s\'. '
                . 'Set it only on the schema that describes the object as a whole, because a member does not see the '
                . 'properties the other members evaluate.',
                self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                implode('\', \'', self::IN_PLACE_APPLICATOR_KEYWORDS),
                $this->formatDataPath($error->data()->fullPath()),
            ));
        }

        return [$error];
    }

    private function isRemovalError(ValidationError $error): bool
    {
        $schema = $error->schema()->info()->data();

        return $error->keyword() === 'unevaluatedProperties'
            && $schema instanceof stdClass
            && ($schema->{self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD} ?? null) === true;
    }

    /**
     * @param list<ValidationError> $removalErrors
     */
    private function removeReportedProperties(mixed $data, array $removalErrors): void
    {
        $schemaIdsByDataPathKey = [];
        $ancestorDataPathKeys = [];
        foreach ($removalErrors as $removalError) {
            $dataPath = $removalError->data()->fullPath();
            $dataPathKey = Json::stringify($dataPath);
            $schemaId = spl_object_id($removalError->schema()->info()->data());
            if (($schemaIdsByDataPathKey[$dataPathKey] ?? $schemaId) !== $schemaId) {
                throw new LogicException(sprintf(
                    'Several schemas that set \'%s\' apply to the object at \'%s\'. Set it only on the schema that '
                    . 'describes the object as a whole.',
                    self::REMOVE_UNEVALUATED_PROPERTIES_KEYWORD,
                    $this->formatDataPath($dataPath),
                ));
            }
            $schemaIdsByDataPathKey[$dataPathKey] = $schemaId;
            for ($length = 0; $length < count($dataPath); $length++) {
                $ancestorDataPathKeys[Json::stringify(array_slice($dataPath, 0, $length))] = true;
            }
        }

        // A failing descendant hides the properties its schema evaluates from the schemas of its ancestors, so only
        // the innermost objects of this validation report exactly their unevaluated properties.
        foreach ($removalErrors as $removalError) {
            $dataPath = $removalError->data()->fullPath();
            if (isset($ancestorDataPathKeys[Json::stringify($dataPath)])) {
                continue;
            }
            $object = $data;
            foreach ($dataPath as $segment) {
                $object = is_array($object) ? $object[$segment] : $object->{$segment};
            }
            foreach ($removalError->args()['properties'] as $property) {
                unset($object->{$property});
            }
        }
    }

    /**
     * @param array<int|string> $dataPath
     */
    private function formatDataPath(array $dataPath): string
    {
        return '/' . implode('/', $dataPath);
    }
}
