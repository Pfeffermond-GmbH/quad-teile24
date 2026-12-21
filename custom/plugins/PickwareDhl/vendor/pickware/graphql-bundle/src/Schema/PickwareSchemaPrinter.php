<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Utils\SchemaPrinter;
use Pickware\GraphqlBundle\AccessScope\RequiresScopesDirective;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\PhpStandardLibrary\Json\Json;

/**
 * Subclass of webonyx's {@see SchemaPrinter} that emits the
 * {@see RequiresScopesDirective} on every field whose runtime config
 * carries the `requiresScopes` side-channel key, and the
 * {@see FeatureFlagDirective} on every type and field whose config
 * carries the gating development feature flag.
 *
 * webonyx's stock printer only knows how to emit `@deprecated`. We piggy
 * back on the `FieldDefinition::$config` array (which the framework keeps
 * intact through to print time) so the SDL output stays in lockstep with
 * the runtime access-scope gate without having to teach the printer about
 * every Pickware concept.
 */
final class PickwareSchemaPrinter extends SchemaPrinter
{
    /**
     * @param array<string, bool> $options
     *
     * @phpstan-param array<string, bool> $options
     */
    protected static function printObject(ObjectType $type, array $options): string
    {
        return static::printDescription($options, $type)
            . "type {$type->name}"
            . static::printImplementedInterfaces($type)
            . self::renderFeatureFlagDirective($type->config)
            . static::printFields($options, $type);
    }

    /**
     * @param array<string, bool> $options
     *
     * @phpstan-param array<string, bool> $options
     */
    protected static function printInputObject(InputObjectType $type, array $options): string
    {
        $fields = [];
        $firstInBlock = true;
        $fieldDefinitions = $type->getFields();
        if (isset($options['sortInputFields']) && $options['sortInputFields']) {
            ksort($fieldDefinitions);
        }
        foreach ($fieldDefinitions as $field) {
            $fields[] = static::printDescription($options, $field, '  ', $firstInBlock)
                . '  '
                . static::printInputValue($field, $options);
            $firstInBlock = false;
        }

        return static::printDescription($options, $type)
            . "input {$type->name}"
            . ($type->isOneOf() ? ' @oneOf' : '')
            . self::renderFeatureFlagDirective($type->config)
            . static::printBlock($fields);
    }

    /**
     * @param ObjectType|InterfaceType $type
     * @param array<string, bool> $options
     *
     * @phpstan-param array<string, bool> $options
     */
    protected static function printFields(array $options, $type): string
    {
        $rendered = parent::printFields($options, $type);

        $directivesByFieldName = [];
        foreach ($type->getFields() as $field) {
            $directives = self::renderRequiresScopesDirective($field->config['requiresScopes'] ?? null)
                . self::renderFeatureFlagDirective($field->config);
            if ($directives !== '') {
                $directivesByFieldName[$field->name] = $directives;
            }
        }

        if ($directivesByFieldName !== []) {
            $rendered = self::injectFieldDirectives($rendered, $directivesByFieldName);
        }

        return $rendered;
    }

    /**
     * Renders ` @requiresScopes(anyOf: [...], allOf: [...])`. Empty `anyOf` / `allOf` arrays are omitted so the SDL
     * stays tight (only one of the two arguments is typically used).
     */
    private static function renderRequiresScopesDirective(mixed $scope): string
    {
        if (!is_array($scope) || (($scope['anyOf'] ?? []) === [] && ($scope['allOf'] ?? []) === [])) {
            return '';
        }
        $args = [];
        if (($scope['anyOf'] ?? []) !== []) {
            $args[] = sprintf('%s: %s', RequiresScopesDirective::ARG_ANY_OF, self::renderStringList(array_values($scope['anyOf'])));
        }
        if (($scope['allOf'] ?? []) !== []) {
            $args[] = sprintf('%s: %s', RequiresScopesDirective::ARG_ALL_OF, self::renderStringList(array_values($scope['allOf'])));
        }

        return sprintf(' @%s(%s)', RequiresScopesDirective::NAME, implode(', ', $args));
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function renderFeatureFlagDirective(array $config): string
    {
        $featureFlag = FeatureFlagDirective::findFeatureFlagInTypeConfig($config);
        if ($featureFlag === null) {
            return '';
        }

        return sprintf(' @%s(%s: %s)', FeatureFlagDirective::NAME, FeatureFlagDirective::ARG_NAME, Json::stringify($featureFlag->name));
    }

    /**
     * Walks the rendered field block line by line and appends the rendered
     * directives after the existing field signature for every field whose
     * name is present in `$directivesByFieldName`.
     *
     * @param array<string, string> $directivesByFieldName
     */
    private static function injectFieldDirectives(string $renderedBlock, array $directivesByFieldName): string
    {
        $lines = explode("\n", $renderedBlock);
        $insideBlockString = false;
        foreach ($lines as $index => $line) {
            // Toggle block-string state when we hit a `"""` fence.
            // Webonyx emits descriptions either as `"single-line"` (one
            // line) or as fenced block strings of the form:
            //
            //     """
            //     multi
            //     line
            //     """
            //     fieldName: Type
            //
            // We must NOT match field signatures inside either form, or
            // a description whose body happens to start with `  word`
            // would have a directive appended to it.
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '"""')) {
                $insideBlockString = !$insideBlockString;

                continue;
            }
            if ($insideBlockString) {
                continue;
            }
            // Single-line description: `  "..."` on its own line. Skip;
            // it's not a field signature.
            if (preg_match('/^\\s*"/', $line)) {
                continue;
            }
            if (!preg_match('/^  (\\w+)/', $line, $match)) {
                continue;
            }
            $fieldName = $match[1];
            if (!isset($directivesByFieldName[$fieldName])) {
                continue;
            }
            // A field whose arguments carry descriptions is rendered by
            // webonyx across multiple lines: the field name sits on an opening
            // line that ends in `(`, and the return type follows on a later
            // `): Type` line. A directive is only valid after the return type,
            // so in that case walk forward to the closing line instead of
            // appending to the field-name line (which would emit the invalid
            // `fieldName( @requiresScopes(...)`).
            $targetIndex = $index;
            if (str_ends_with(rtrim($line), '(')) {
                for ($cursor = $index + 1; $cursor < count($lines); ++$cursor) {
                    if (preg_match('/^  \\)/', $lines[$cursor])) {
                        $targetIndex = $cursor;

                        break;
                    }
                }
            }
            $lines[$targetIndex] .= $directivesByFieldName[$fieldName];
        }

        return implode("\n", $lines);
    }

    /**
     * @param list<string> $values
     */
    private static function renderStringList(array $values): string
    {
        $encoded = array_map(static fn(string $value): string => Json::stringify($value), $values);

        return '[' . implode(', ', $encoded) . ']';
    }
}
