<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use BackedEnum;
use LogicException;
use Pickware\DalBundle\Field\NonUuidFkField;
use Pickware\DalBundle\Field\PhpEnumField;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Schema\GraphQLTypeNameResolver;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\PhpStandardLibrary\Collection\Map;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BlobField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CustomFields;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Runtime;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FloatField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\PasswordField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\PriceField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;
use Shopware\Core\System\Currency\CurrencyDefinition;

/**
 * Compiles individual scalar DAL fields into {@see FieldBlueprint}s and
 * applies per-field deprecation reasons from
 * {@see EntityExposure::deprecatedFields()}.
 *
 * Owns the field-classification rules so {@see SchemaBlueprintCompiler}
 * can stay focused on orchestration.
 */
final class ScalarFieldCompiler
{
    public function __construct(
        private readonly GraphQLTypeNameResolver $typeNameResolver,
    ) {}

    /**
     * @param EntityDefinition<Entity> $definition
     * @param Map<class-string<EntityDefinition<Entity>>, string> $typeNamesByDefinition
     */
    public function compile(
        Field $field,
        EntityDefinition $definition,
        bool $nonFilterable,
        Map $typeNamesByDefinition,
    ): ?FieldBlueprint {
        if ($this->isAlwaysHidden($field)) {
            return null;
        }

        $isTranslated = false;
        $sourceProperty = $field->getPropertyName();

        if ($field instanceof TranslatedField) {
            $underlying = $this->resolveTranslatedField($field, $definition);
            if ($underlying === null) {
                return null;
            }
            $field = $underlying;
            $isTranslated = true;
        }

        $kind = $this->scalarKindFor($field);
        if ($kind === null) {
            return null;
        }

        // Mirrors the DalFieldMapper nullability policy: required fields stay non-null unless they are translated
        // (which always nulls out for the active language fallback).
        $nonNull = !$isTranslated && $field->is(Required::class);

        // JSON columns (and the price maps stored in them) are always
        // non-filterable. Translated fields cannot drive a stable WHERE in
        // DAL, so they are excluded too. Everything else honours the
        // exposure's deny list.
        $filterable = $kind !== ScalarKind::Json
            && $kind !== ScalarKind::PriceCollection
            && !$isTranslated
            && !$nonFilterable;

        $enumClass = null;
        if ($field instanceof PhpEnumField) {
            $enumClass = $field->getEnumName();
            if (!is_subclass_of($enumClass, BackedEnum::class)) {
                throw new LogicException(sprintf(
                    'PhpEnumField "%s" on "%s" references "%s", which is not a BackedEnum. '
                    . 'GraphQL exposure requires backed enums (string- or int-backed).',
                    $sourceProperty,
                    $definition->getEntityName(),
                    $enumClass,
                ));
            }
        }

        // Tag foreign-key fields with the GraphQL type name of their
        // referenced entity (when that entity is exposed). The runtime
        // uses this to encode the raw UUID as an opaque Relay
        // {@see \Pickware\GraphqlBundle\Schema\GlobalId} on read and to
        // require a matching global ID on filter input.
        $fkTargetTypeName = null;
        if ($field instanceof FkField && !$field instanceof NonUuidFkField) {
            /** @var class-string<EntityDefinition<Entity>> $referenceDefinitionClass */
            $referenceDefinitionClass = get_class($field->getReferenceDefinition());
            $fkTargetTypeName = $typeNamesByDefinition->get($referenceDefinitionClass);
        }
        // A price map references its currency from inside the JSON payload, but the runtime hands that id out the same way.
        if ($field instanceof PriceField) {
            $fkTargetTypeName = $typeNamesByDefinition->get(CurrencyDefinition::class);
        }

        $dalFilterPropertyName = null;
        if ($field instanceof NonUuidFkField) {
            $dalFilterPropertyName = $this->resolveNonUuidFkFilterPath($field, $definition);
            $filterable = $filterable && $dalFilterPropertyName !== null;
        }

        return new FieldBlueprint(
            graphqlName: $this->typeNameResolver->fieldName($sourceProperty),
            dalPropertyName: $sourceProperty,
            kind: $kind,
            nonNull: $nonNull || $field instanceof IdField,
            filterable: $filterable,
            enumClass: $enumClass,
            fkTargetTypeName: $fkTargetTypeName,
            dalFilterPropertyName: $dalFilterPropertyName,
        );
    }

    /**
     * Applies the explicit `deprecatedFields()` entries to the scalar fields the DAL walk already produced. The
     * `@deprecated` directive is the only field-evolution tool exposed to authors; field renames are not supported.
     *
     * @param list<FieldBlueprint> $fields
     * @param array<string, string> $deprecations
     *
     * @return list<FieldBlueprint>
     */
    public function applyDeprecations(array $fields, array $deprecations): array
    {
        if ($deprecations === []) {
            return $fields;
        }

        $result = [];
        foreach ($fields as $field) {
            $deprecationReason = $deprecations[$field->graphqlName] ?? null;
            $result[] = $deprecationReason === null ? $field : new FieldBlueprint(
                graphqlName: $field->graphqlName,
                dalPropertyName: $field->dalPropertyName,
                kind: $field->kind,
                nonNull: $field->nonNull,
                filterable: $field->filterable,
                deprecationReason: $deprecationReason,
                enumClass: $field->enumClass,
                fkTargetTypeName: $field->fkTargetTypeName,
                sinceVersion: $field->sinceVersion,
                removedInVersion: $field->removedInVersion,
                dalFilterPropertyName: $field->dalFilterPropertyName,
            );
        }

        return $result;
    }

    /**
     * Applies public GraphQL field renames keyed by DAL property name while
     * preserving the field's DAL binding and every other compiled property.
     *
     * @param list<FieldBlueprint> $fields
     * @param array<string, string> $renames
     *
     * @return list<FieldBlueprint>
     */
    public function applyRenames(array $fields, array $renames): array
    {
        if ($renames === []) {
            return $fields;
        }

        $result = [];
        foreach ($fields as $field) {
            $graphqlName = $renames[$field->dalPropertyName] ?? null;
            $result[] = $graphqlName === null ? $field : new FieldBlueprint(
                graphqlName: $graphqlName,
                dalPropertyName: $field->dalPropertyName,
                kind: $field->kind,
                nonNull: $field->nonNull,
                filterable: $field->filterable,
                deprecationReason: $field->deprecationReason,
                enumClass: $field->enumClass,
                fkTargetTypeName: $field->fkTargetTypeName,
                sinceVersion: $field->sinceVersion,
                removedInVersion: $field->removedInVersion,
                dalFilterPropertyName: $field->dalFilterPropertyName,
            );
        }

        return $result;
    }

    /**
     * Applies the per-field appearance and removal version maps from
     * {@see EntityScalarSurface::fieldSinceVersions()} and {@see EntityScalarSurface::fieldRemovedInVersions()}.
     * Both maps are keyed by GraphQL field name and carry {@see GraphQlApiVersion} enum cases,
     * so the type system guarantees every entry is a known version.
     *
     * @param list<FieldBlueprint> $fields
     * @param array<string, GraphQlApiVersion> $sinceVersions
     * @param array<string, GraphQlApiVersion> $removedInVersions
     *
     * @return list<FieldBlueprint>
     */
    public function applyFieldVersions(array $fields, array $sinceVersions, array $removedInVersions): array
    {
        if ($sinceVersions === [] && $removedInVersions === []) {
            return $fields;
        }

        $result = [];
        foreach ($fields as $field) {
            $since = $sinceVersions[$field->graphqlName] ?? null;
            $removed = $removedInVersions[$field->graphqlName] ?? null;
            if ($since === null && $removed === null) {
                $result[] = $field;

                continue;
            }
            $result[] = new FieldBlueprint(
                graphqlName: $field->graphqlName,
                dalPropertyName: $field->dalPropertyName,
                kind: $field->kind,
                nonNull: $field->nonNull,
                filterable: $field->filterable,
                deprecationReason: $field->deprecationReason,
                enumClass: $field->enumClass,
                fkTargetTypeName: $field->fkTargetTypeName,
                sinceVersion: $since,
                removedInVersion: $removed,
                dalFilterPropertyName: $field->dalFilterPropertyName,
            );
        }

        return $result;
    }

    private function isAlwaysHidden(Field $field): bool
    {
        if ($field instanceof VersionField || $field instanceof ReferenceVersionField) {
            return true;
        }
        // FkField is NOT auto-hidden: exposures opt their FKs in via
        // `allowListFields()` exactly like any other scalar. This includes
        // {@see \Shopware\Core\Framework\DataAbstractionLayer\Field\ParentFkField}
        // (e.g. `parentId` on Product/Category) and
        // {@see \Shopware\Core\Framework\DataAbstractionLayer\Field\StateMachineStateField}
        // (e.g. `stateId` on Order), both of which extend FkField. Both surface as
        // GraphQL `ID` scalars at runtime via the FkField → ScalarKind::Id mapping below.
        if ($field instanceof CustomFields) {
            return true;
        }
        if ($field instanceof BlobField || $field instanceof PasswordField) {
            return true;
        }
        if ($field->is(Runtime::class)) {
            return true;
        }

        // Note: `Computed` + `WriteProtected` fields (Shopware's idiom for
        // derived, indexer-maintained values like `Product.availableStock`
        // or `SupplierOrderLineItem.quantity`) are intentionally NOT
        // hidden. The flags express "not user-writable", not
        // "not user-readable", and these fields are the most useful
        // derived numbers a client can query. Bundles that want a
        // specific derived field off their public surface can declare it
        // in `EntityExposure::hiddenFields()` or omit it from
        // `EntityExposure::allowListFields()`.

        return false;
    }

    /**
     * @param EntityDefinition<Entity> $parentDefinition
     */
    private function resolveTranslatedField(TranslatedField $field, EntityDefinition $parentDefinition): ?Field
    {
        $translationDefinition = $parentDefinition->getTranslationDefinition();
        if ($translationDefinition === null) {
            return null;
        }

        $underlying = $translationDefinition->getField($field->getPropertyName());
        if ($underlying === null || $underlying instanceof TranslatedField) {
            return null;
        }

        return $underlying;
    }

    /**
     * Shopware's `SqlQueryParser` hex-decodes the value of every `FkField` filter into UUID bytes, which throws an
     * `InvalidUuidException` for the string keys a {@see NonUuidFkField} stores. Such fields can therefore only be
     * filtered through their to-one association, whose referenced column is an ordinary string field. Returns null
     * when the definition declares no matching association, in which case the field is not filterable at all.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function resolveNonUuidFkFilterPath(NonUuidFkField $field, EntityDefinition $definition): ?string
    {
        foreach ($definition->getFields() as $candidate) {
            if ($candidate instanceof ManyToOneAssociationField && $candidate->getStorageName() === $field->getStorageName()) {
                return $candidate->getPropertyName() . '.' . $field->getReferenceField();
            }
        }

        return null;
    }

    private function scalarKindFor(Field $field): ?ScalarKind
    {
        return match (true) {
            $field instanceof IdField => ScalarKind::Id,
            $field instanceof BoolField => ScalarKind::Boolean,
            $field instanceof IntField => ScalarKind::Int,
            $field instanceof FloatField => ScalarKind::Float,
            $field instanceof DateTimeField, $field instanceof DateField => ScalarKind::DateTime,
            // Must precede JsonField, which PriceField extends, or the typed shape collapses into the opaque JSON scalar.
            $field instanceof PriceField => ScalarKind::PriceCollection,
            $field instanceof JsonField => ScalarKind::Json,
            $field instanceof LongTextField, $field instanceof StringField => ScalarKind::String,
            // PhpEnumField is checked before FkField because the two
            // hierarchies are disjoint today but the ordering documents
            // intent: backed-enum fields produce a typed GraphQL EnumType,
            // not an `ID` scalar.
            $field instanceof PhpEnumField => ScalarKind::Enum,
            // A NonUuidFkField stores a plain string key (a technical name), so it must not surface as an `ID`
            // scalar: neither the Relay global-ID encoding nor the DAL's UUID handling apply to its values.
            $field instanceof NonUuidFkField => ScalarKind::String,
            // Any FkField (including ParentFkField and StateMachineStateField)
            // is exposed as an `ID` scalar — the same shape Shopware uses for
            // foreign keys throughout the DAL.
            $field instanceof FkField => ScalarKind::Id,
            default => null,
        };
    }
}
