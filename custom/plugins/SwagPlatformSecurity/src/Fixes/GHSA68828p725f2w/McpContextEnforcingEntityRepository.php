<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA68828p725f2w;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\IdSearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Write\CloneBehavior;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Mcp\Context\McpContextProvider;

/**
 * Wraps the DAL repository injected into core MCP resource classes so their queries use the
 * authenticated context from {@see McpContextProvider} instead of `Context::createDefaultContext()`.
 *
 * Wrapping the repository rather than subclassing each resource keeps the patch compatible across
 * Shopware 6.7.11–6.7.16 (`__invoke(): array`) and 6.7.17.0 (`__invoke(?RequestContext): ReadResourceResult`)
 * while preserving each resource's `#[McpResource]` attributes.
 *
 * @internal
 *
 * @template TEntityCollection of EntityCollection
 *
 * @extends EntityRepository<TEntityCollection>
 */
// @phpstan-ignore class.extendsFinalByPhpDoc (Core MCP resources typehint the concrete @final EntityRepository class.)
#[Package('framework')]
final class McpContextEnforcingEntityRepository extends EntityRepository
{
    /**
     * @param EntityRepository<TEntityCollection> $inner
     */
    public function __construct(
        private readonly EntityRepository $inner,
        private readonly McpContextProvider $contextProvider,
    ) {
    }

    public function getDefinition(): EntityDefinition
    {
        return $this->inner->getDefinition();
    }

    /**
     * @return EntitySearchResult<TEntityCollection>
     */
    public function search(Criteria $criteria, Context $context): EntitySearchResult
    {
        return $this->inner->search($criteria, $this->contextProvider->getContext());
    }

    public function aggregate(Criteria $criteria, Context $context): AggregationResultCollection
    {
        return $this->inner->aggregate($criteria, $this->contextProvider->getContext());
    }

    /**
     * @template IDStructure of string|array<string, string> = string
     *
     * @param Criteria<IDStructure> $criteria
     *
     * @return IdSearchResult<IDStructure>
     */
    public function searchIds(Criteria $criteria, Context $context): IdSearchResult
    {
        return $this->inner->searchIds($criteria, $this->contextProvider->getContext());
    }

    /**
     * @param array<array<string, mixed>> $data
     */
    public function update(array $data, Context $context): EntityWrittenContainerEvent
    {
        return $this->inner->update($data, $this->contextProvider->getContext());
    }

    /**
     * @param array<array<string, mixed>> $data
     */
    public function upsert(array $data, Context $context): EntityWrittenContainerEvent
    {
        return $this->inner->upsert($data, $this->contextProvider->getContext());
    }

    /**
     * @param array<array<string, mixed>> $data
     */
    public function create(array $data, Context $context): EntityWrittenContainerEvent
    {
        return $this->inner->create($data, $this->contextProvider->getContext());
    }

    /**
     * @param array<array<string, mixed>> $ids
     */
    public function delete(array $ids, Context $context): EntityWrittenContainerEvent
    {
        return $this->inner->delete($ids, $this->contextProvider->getContext());
    }

    public function createVersion(string $id, Context $context, ?string $name = null, ?string $versionId = null): string
    {
        return $this->inner->createVersion($id, $this->contextProvider->getContext(), $name, $versionId);
    }

    public function merge(string $versionId, Context $context): void
    {
        $this->inner->merge($versionId, $this->contextProvider->getContext());
    }

    public function clone(string $id, Context $context, ?string $newId = null, ?CloneBehavior $behavior = null): EntityWrittenContainerEvent
    {
        return $this->inner->clone($id, $this->contextProvider->getContext(), $newId, $behavior);
    }
}
