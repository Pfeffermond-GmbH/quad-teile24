<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl;

use GraphQL\Language\Parser;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputObjectField;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Definition\UnionType;
use GraphQL\Type\Schema;
use GraphQL\Utils\SchemaPrinter;
use GraphQL\Validator\DocumentValidator;
use Mcp\Exception\ToolCallException;

class GraphQlSchemaDiscovery
{
    public function __construct(private readonly GraphQlToolContext $context) {}

    /** @return array<string, mixed> */
    public function search(string $terms, int $offset): array
    {
        if (trim($terms) === '') {
            throw new ToolCallException('Provide at least one non-whitespace search term.');
        }
        $schema = $this->context->schema();
        $words = preg_split('/\\s+/', mb_strtolower(trim($terms))) ?: [];
        $paths = $this->rootPaths($schema);
        $matches = [];
        foreach ($schema->getTypeMap() as $type) {
            if (!isset($paths[$type->name()]) || str_starts_with($type->name(), '__')) {
                continue;
            }
            $candidates = [
                [
                    'name' => $type->name(),
                    'searchName' => $type->name(),
                    'description' => $type->description(),
                    'signature' => $type->name(),
                ],
            ];
            foreach ($this->fields($type) as $field) {
                $candidates[] = [
                    'name' => $type->name() . '.' . $field->name,
                    'searchName' => $field->name,
                    'description' => $field->description,
                    'signature' => $this->signature($field),
                ];
            }
            foreach ($candidates as $candidate) {
                $score = 0;
                foreach ($words as $word) {
                    $score += match (true) {
                        str_contains($word, '.') && mb_strtolower($candidate['name']) === $word => 18,
                        mb_strtolower($candidate['searchName']) === $word => 12,
                        str_contains(mb_strtolower($candidate['searchName']), $word) => 6,
                        str_contains(mb_strtolower($candidate['description'] ?? ''), $word) => 1,
                        default => 0,
                    };
                }
                if ($score > 0) {
                    unset($candidate['searchName']);
                    $matches[] = [
                        ...$candidate, 'type' => $type->name(), 'rootPath' => $paths[$type->name()], 'score' => $score,
                    ];
                }
            }
        }
        usort($matches, fn(array $a, array $b): int => ($b['score'] <=> $a['score']) ?: strcasecmp($a['name'], $b['name']));
        $page = array_slice($matches, $offset, 12);
        $templates = [];
        foreach ($page as $index => &$match) {
            $path = $match['type'] === $schema->getQueryType()?->name ? $match['name'] : $match['rootPath'];
            $rootField = (preg_split('/[.(]/', $path) ?: [])[1] ?? null;
            if ($templates === [] && $rootField !== null) {
                $template = $this->connectionTemplate($schema, $rootField, $words);
                if ($template !== null) {
                    $templates[] = $template;
                }
            }
            unset($match['score']);
            if ($index >= 3 || !$match['description']) {
                unset($match['description']);
            }
        }

        return [
            'matches' => $page,
            'totalMatches' => count($matches),
            'nextOffset' => $offset + 12 < count($matches) ? $offset + 12 : null,
            'queryTemplates' => $templates,
        ];
    }

    /**
     * @param list<string> $names
     * @return array<string, mixed>
     */
    public function inspect(array $names, string $filter, int $offset): array
    {
        $schema = $this->context->schema();
        // Limited to the types search finds, so that the mutation types stay as unavailable as the mutations are.
        $reachableTypes = $this->rootPaths($schema);
        $terms = preg_split('/[\\s,|]+/', mb_strtolower($filter), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $types = [];
        foreach ($names as $name) {
            $type = isset($reachableTypes[$name]) && !str_starts_with($name, '__') ? $schema->getType($name) : null;
            if ($type === null) {
                $types[] = [
                    'name' => $name,
                    'error' => 'Unknown type. Use search_graphql_schema to find its exact name.',
                ];

                continue;
            }
            $fields = array_filter($this->fields($type), function($field) use ($terms): bool {
                foreach ($terms as $term) {
                    if (str_contains(mb_strtolower($field->name), $term)) {
                        return true;
                    }
                }

                return $terms === [];
            });
            if ($fields !== [] && $offset >= count($fields)) {
                $types[] = [
                    'name' => $name,
                    'error' => 'Offset is beyond the matching fields. Restart at offset 0 when changing fieldFilter or type names.',
                    'matchingFieldCount' => count($fields),
                    'nextOffset' => 0,
                ];

                continue;
            }
            $page = array_slice($fields, $offset, 20, true);
            $selectedType = $type;
            if ($type instanceof ObjectType) {
                $selectedType = new ObjectType([...$type->config, 'fields' => $page]);
            } elseif ($type instanceof InterfaceType) {
                $selectedType = new InterfaceType([...$type->config, 'fields' => $page]);
            } elseif ($type instanceof InputObjectType) {
                $selectedType = new InputObjectType([...$type->config, 'fields' => array_intersect_key($type->getFields(), $page)]);
            }
            $references = [];
            foreach ($page as $field) {
                $references[] = Type::getNamedType($field->getType())->name();
                foreach ($field instanceof FieldDefinition ? $field->args : [] as $argument) {
                    $references[] = Type::getNamedType($argument->getType())->name();
                }
            }
            $types[] = [
                'name' => $name,
                'sdl' => SchemaPrinter::printType($selectedType),
                'matchingFieldCount' => count($fields),
                'nextOffset' => $offset + count($page) < count($fields) ? $offset + count($page) : null,
                'referencedTypes' => array_values(array_unique($references)),
            ];
        }

        return ['types' => $types];
    }

    /** @return array<string, FieldDefinition|InputObjectField> */
    private function fields(Type $type): array
    {
        return $type instanceof ObjectType || $type instanceof InterfaceType || $type instanceof InputObjectType ? $type->getFields() : [];
    }

    private function signature(FieldDefinition|InputObjectField $field): string
    {
        $args = [];
        foreach ($field instanceof FieldDefinition ? $field->args : [] as $arg) {
            $args[] = $arg->name . ': ' . $arg->getType();
        }

        return $field->name . ($args === [] ? '' : '(' . implode(', ', $args) . ')') . ': ' . $field->getType();
    }

    /** @return array<string, string> */
    private function rootPaths(Schema $schema): array
    {
        $query = $schema->getQueryType();
        if ($query === null) {
            return [];
        }
        $paths = [$query->name => $query->name];
        $queue = [$query];
        for ($i = 0; $i < count($queue); $i++) {
            $type = $queue[$i];
            foreach ($this->fields($type) as $field) {
                $references = [
                    [
                        Type::getNamedType($field->getType()),
                        $paths[$type->name()] . '.' . $field->name,
                    ],
                ];
                foreach ($field instanceof FieldDefinition ? $field->args : [] as $arg) {
                    $references[] = [
                        Type::getNamedType($arg->getType()),
                        $paths[$type->name()] . '.' . $field->name . '(' . $arg->name . ')',
                    ];
                }
                foreach ($references as [$reference, $path]) {
                    if (!isset($paths[$reference->name()])) {
                        $paths[$reference->name()] = $path;
                        $queue[] = $reference;
                    }
                }
            }
            // A query reaches an interface's implementations and a union's members through the same path.
            $possibleTypes = $type instanceof InterfaceType || $type instanceof UnionType ? $schema->getPossibleTypes($type) : [];
            foreach ($possibleTypes as $possibleType) {
                if (!isset($paths[$possibleType->name()])) {
                    $paths[$possibleType->name()] = $paths[$type->name()];
                    $queue[] = $possibleType;
                }
            }
        }

        return $paths;
    }

    /**
     * @param list<string> $words
     * @return array<string, mixed>|null
     */
    private function connectionTemplate(Schema $schema, string $name, array $words): ?array
    {
        $roots = $schema->getQueryType()?->getFields() ?? [];
        $root = $roots[$name] ?? null;
        if ($root === null) {
            return null;
        }
        if ($root->getArg('first') === null) {
            foreach ($roots as $candidate) {
                $edges = $this->fields(Type::getNamedType($candidate->getType()))['edges'] ?? null;
                $node = $edges === null ? null : ($this->fields(Type::getNamedType($edges->getType()))['node'] ?? null);
                if ($node !== null && Type::getNamedType($node->getType()) === Type::getNamedType($root->getType())) {
                    $root = $candidate;
                    break;
                }
            }
        }
        if ($root->getArg('first') === null) {
            return null;
        }
        $connectionFields = $this->fields(Type::getNamedType($root->getType()));
        $edges = $connectionFields['edges'] ?? null;
        $node = $edges === null ? null : ($this->fields(Type::getNamedType($edges->getType()))['node'] ?? null);
        if ($node === null) {
            return null;
        }
        $nodeType = Type::getNamedType($node->getType());
        $fields = $this->fields($nodeType);
        $selected = [];
        foreach ($fields as $field) {
            if (!Type::isLeafType(Type::getNamedType($field->getType())) || ($field instanceof FieldDefinition && $field->args !== [])) {
                continue;
            }
            $wanted = in_array($field->name, ['id', 'name', 'code', 'number'], true) || mb_strtolower($field->name) === mb_strtolower($nodeType->name()) . 'number';
            foreach ($words as $word) {
                $wanted = $wanted || str_contains(mb_strtolower($field->name), $word);
            }
            if ($wanted && count($selected) < 4) {
                $selected[] = $field->name;
            }
        }
        if ($selected === []) {
            return null;
        }
        $query = '{ ' . $root->name . '(first: 1) { edges { node { ' . implode(' ', $selected) . ' } } pageInfo { hasNextPage endCursor } } }';
        if (DocumentValidator::validate($schema, Parser::parse($query)) !== []) {
            return null;
        }

        return [
            'query' => $query,
            'rootField' => $this->signature($root),
            'nodeType' => $nodeType->name(),
            'nodeFields' => array_values(array_map($this->signature(...), array_slice($fields, 0, 12))),
            'nextFieldsOffset' => count($fields) > 12 ? 12 : null,
        ];
    }
}
