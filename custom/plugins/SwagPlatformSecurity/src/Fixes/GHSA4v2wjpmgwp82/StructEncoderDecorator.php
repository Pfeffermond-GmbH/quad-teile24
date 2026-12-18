<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Doctrine\DBAL\Connection;
use Shopware\Core\Checkout\Cart\Error\ErrorCollection;
use Shopware\Core\Framework\Api\Context\SalesChannelApiSource;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Struct\Collection;
use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\System\SalesChannel\Api\ResponseFields;
use Shopware\Core\System\SalesChannel\Api\StructEncoder;
use Shopware\Core\System\SalesChannel\Entity\DefinitionRegistryChain;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Removes the properties that are not `ApiAware` for the Store API from the encoded data, after the includes were
 * applied. This also covers the values in `translated` and in the `foreignKeys` extension.
 */
#[Package('framework')]
class StructEncoderDecorator extends StructEncoder
{
    /**
     * Breadcrumbs carry the translated values of their category
     */
    private const TRANSLATION_ENTITIES = ['breadcrumb' => 'category'];

    /**
     * @var array<string, bool>
     */
    private array $protections = [];

    /**
     * @var array<string, list<string>>|null
     */
    private ?array $blockedCustomFields = null;

    public function __construct(
        private readonly StructEncoder $inner,
        private readonly DefinitionRegistryChain $registry,
        NormalizerInterface $serializer,
        private readonly Connection $connection
    ) {
        parent::__construct($registry, $serializer, $connection);
    }

    public function reset(): void
    {
        $this->inner->reset();
        $this->protections = [];
        $this->blockedCustomFields = null;

        // Before Shopware 6.7.14.0 the reset leaves an empty list, so the blocked custom fields are not loaded again
        \Closure::bind(static function (StructEncoder $encoder): void {
            $encoder->blockedCustomFields = null;
        }, null, StructEncoder::class)($this->inner);
    }

    /**
     * @return array<array<string, mixed>|mixed>
     */
    public function encode(Struct $struct, ResponseFields $fields): array
    {
        return $this->removeProtected($struct, $this->inner->encode($struct, $fields));
    }

    /**
     * Follows the shape the core encoder gives each struct, so only the data of real structs is checked
     *
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function removeProtected(Struct $struct, array $data): array
    {
        if ($struct instanceof AggregationResultCollection) {
            foreach ($data as $name => $value) {
                $aggregation = $struct->get((string) $name);

                if ($aggregation instanceof Struct && \is_array($value)) {
                    $data[$name] = $this->removeProtectedProperties($aggregation, $value);
                }
            }

            return $data;
        }

        if ($struct instanceof EntitySearchResult) {
            $data = $this->removeProtectedProperties($struct, $data);

            if (isset($data['elements']) && \is_array($data['elements'])) {
                $data['elements'] = $this->removeProtectedFromStructs($struct->getEntities()->getElements(), $data['elements']);
            }

            return $data;
        }

        if ($struct instanceof ErrorCollection) {
            return $data;
        }

        if ($struct instanceof Collection) {
            return $this->removeProtectedFromStructs($struct->getElements(), $data);
        }

        return $this->removeProtectedProperties($struct, $data);
    }

    /**
     * The core encoder lists only the structs of a collection
     *
     * @param array<mixed> $elements
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function removeProtectedFromStructs(array $elements, array $data): array
    {
        $structs = array_values(array_filter($elements, static fn ($element) => $element instanceof Struct));

        return $this->removeProtectedFromArray($structs, $data);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function removeProtectedProperties(Struct $struct, array $data): array
    {
        $alias = $struct->getApiAlias();
        $vars = $struct->getVars();

        foreach ($data as $property => $value) {
            if ($property === 'apiAlias') {
                continue;
            }

            if ($property === 'extensions') {
                if (\is_array($value)) {
                    $data[$property] = $this->removeProtectedFromExtensions($struct, $value);
                }

                if ($data[$property] === []) {
                    unset($data[$property]);
                }

                continue;
            }

            if ($property === 'translated') {
                if (\is_array($value)) {
                    $data[$property] = $this->removeProtectedTranslations($alias, $value);
                }

                continue;
            }

            if ($this->isProtected($alias, (string) $property)) {
                unset($data[$property]);

                continue;
            }

            if (!\is_array($value)) {
                continue;
            }

            $object = $vars[$property] ?? null;
            if ($object instanceof Struct) {
                $data[$property] = $this->removeProtected($object, $value);
            } elseif (\is_array($object)) {
                $data[$property] = $this->removeProtectedFromArray($object, $value);
            }
        }

        return $data;
    }

    /**
     * @param array<mixed> $objects
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function removeProtectedFromArray(array $objects, array $data): array
    {
        foreach ($data as $key => $value) {
            if (!\is_array($value)) {
                continue;
            }

            $object = $objects[$key] ?? null;
            if ($object instanceof Struct) {
                $data[$key] = $this->removeProtected($object, $value);
            } elseif (\is_array($object)) {
                $data[$key] = $this->removeProtectedFromArray($object, $value);
            }
        }

        return $data;
    }

    /**
     * @param array<mixed> $extensions
     *
     * @return array<mixed>
     */
    private function removeProtectedFromExtensions(Struct $struct, array $extensions): array
    {
        foreach ($extensions as $name => $value) {
            if (!\is_array($value)) {
                continue;
            }

            if ($name === 'foreignKeys') {
                $extensions = $this->removeProtectedForeignKeys($struct->getApiAlias(), $extensions);

                continue;
            }

            $extension = $struct->getExtension((string) $name);
            if ($extension instanceof Struct) {
                $extensions[$name] = $this->removeProtected($extension, $value);
            }
        }

        return $extensions;
    }

    /**
     * @param array<mixed> $translated
     *
     * @return array<mixed>
     */
    private function removeProtectedTranslations(string $alias, array $translated): array
    {
        $entity = self::TRANSLATION_ENTITIES[$alias] ?? $alias;

        if (!$this->registry->has($entity)) {
            return $translated;
        }

        foreach (array_keys($translated) as $property) {
            if ($this->isProtected($entity, (string) $property)) {
                unset($translated[$property]);
            }
        }

        if ($entity !== $alias && isset($translated['customFields']) && \is_array($translated['customFields'])) {
            $blocked = array_flip($this->getBlockedCustomFields($entity));

            $translated['customFields'] = array_diff_key($translated['customFields'], $blocked);
        }

        return $translated;
    }

    /**
     * The `foreignKeys` extension holds field values of the entity itself, but carries its own api alias
     *
     * @param array<mixed> $extensions
     *
     * @return array<mixed>
     */
    private function removeProtectedForeignKeys(string $alias, array $extensions): array
    {
        $foreignKeys = $extensions['foreignKeys'];

        foreach (array_keys($foreignKeys) as $property) {
            if ($property !== 'apiAlias' && $this->isProtected($alias, (string) $property)) {
                unset($foreignKeys[$property]);
            }
        }

        // only the api alias left
        if (\count($foreignKeys) <= 1) {
            unset($extensions['foreignKeys']);

            return $extensions;
        }

        $extensions['foreignKeys'] = $foreignKeys;

        return $extensions;
    }

    private function isProtected(string $type, string $property): bool
    {
        $key = $type . '.' . $property;
        if (isset($this->protections[$key])) {
            return $this->protections[$key];
        }

        if (!$this->registry->has($type)) {
            return $this->protections[$key] = false;
        }

        $field = $this->registry->getByEntityName($type)->getField($property);

        return $this->protections[$key] = !$this->isStoreApiAware($field);
    }

    private function isStoreApiAware(?Field $field): bool
    {
        $flag = $field?->getFlag(ApiAware::class);

        return $flag !== null && $flag->isSourceAllowed(SalesChannelApiSource::class);
    }

    /**
     * @return list<string>
     */
    private function getBlockedCustomFields(string $entity): array
    {
        if ($this->blockedCustomFields === null) {
            /** @var list<array{entity_name: string, name: string}> $rows */
            $rows = $this->connection->fetchAllAssociative(
                'SELECT cfsr.entity_name, cf.name
                FROM custom_field cf
                INNER JOIN custom_field_set_relation cfsr ON cfsr.set_id = cf.set_id
                WHERE cf.store_api_aware = 0'
            );

            $this->blockedCustomFields = [];
            foreach ($rows as $row) {
                $this->blockedCustomFields[$row['entity_name']][] = $row['name'];
            }
        }

        return $this->blockedCustomFields[$entity] ?? [];
    }
}
