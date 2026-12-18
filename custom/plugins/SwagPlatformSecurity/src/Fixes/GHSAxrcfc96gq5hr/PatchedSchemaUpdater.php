<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxrcfc96gq5hr;

use Doctrine\DBAL\Schema\Schema;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\CustomEntity\Schema\SchemaUpdater;

/**
 * GHSA-xrcf-c96g-q5hr: blocks SQL/DDL injection through custom entity and field names.
 *
 * Entity and field names from an app or plugin manifest end up as identifiers in the generated
 * DDL, which Doctrine emits unquoted for columns. A crafted field name therefore breaks out of
 * its column position and appends arbitrary SQL that runs during the schema sync.
 *
 * The check sits on the schema sync rather than on manifest parsing, so manifests that were
 * already persisted before this fix was installed are rejected as well.
 */
#[Package('framework')]
class PatchedSchemaUpdater extends SchemaUpdater
{
    /**
     * Restricts names to characters that cannot terminate an SQL identifier, so a name can never
     * break out of its position in the generated statement.
     */
    private const NAME_PATTERN = '/^[a-zA-Z0-9_$\x7f-\xff]+$/';

    /**
     * @param list<array{name: string, fields: string}> $customEntities
     */
    public function applyCustomEntities(Schema $schema, array $customEntities): void
    {
        foreach ($customEntities as $customEntity) {
            $this->validateNames($customEntity);
        }

        parent::applyCustomEntities($schema, $customEntities);
    }

    /**
     * @param array{name: string, fields: string} $customEntity
     */
    private function validateNames(array $customEntity): void
    {
        $entityName = (string) ($customEntity['name'] ?? '');

        if (!\preg_match(self::NAME_PATTERN, $entityName)) {
            throw new \RuntimeException(
                \sprintf('Custom entity name "%s" may only contain letters, digits, underscores and dollar signs', $entityName)
            );
        }

        $fields = \json_decode($customEntity['fields'], true, 512, \JSON_THROW_ON_ERROR);

        if (!\is_array($fields)) {
            return;
        }

        foreach ($fields as $field) {
            $fieldName = \is_array($field) ? (string) ($field['name'] ?? '') : '';

            if (!\preg_match(self::NAME_PATTERN, $fieldName)) {
                throw new \RuntimeException(
                    \sprintf('Field name "%s" of custom entity "%s" may only contain letters, digits, underscores and dollar signs', $fieldName, $entityName)
                );
            }
        }
    }
}
