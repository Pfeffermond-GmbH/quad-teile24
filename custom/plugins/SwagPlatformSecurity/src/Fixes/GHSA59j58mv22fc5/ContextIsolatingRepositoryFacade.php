<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryFacade;
use Shopware\Core\Framework\DataAbstractionLayer\Search\AggregationResult\AggregationResultCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\IdSearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\RequestCriteriaBuilder;
use Shopware\Core\Framework\Log\Package;

/**
 * The `repository` script service with a fresh app context for every call, so a script cannot change one shared
 * context and reuse it.
 *
 * @internal
 */
#[Package('framework')]
class ContextIsolatingRepositoryFacade extends RepositoryFacade
{
    public function __construct(
        private readonly DefinitionInstanceRegistry $registry,
        private readonly RequestCriteriaBuilder $criteriaBuilder,
        private readonly AclCriteriaValidator $criteriaValidator,
        private readonly AppContextFactory $contextFactory
    ) {
        parent::__construct($registry, $criteriaBuilder, $criteriaValidator, $contextFactory->create());
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return EntitySearchResult<covariant EntityCollection<covariant Entity>>
     */
    public function search(string $entityName, array $criteria): EntitySearchResult
    {
        $context = $this->contextFactory->create();
        $criteriaObject = $this->prepareCriteria($entityName, $criteria, $context);

        return $this->registry->getRepository($entityName)->search($criteriaObject, $context);
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function ids(string $entityName, array $criteria): IdSearchResult
    {
        $context = $this->contextFactory->create();
        $criteriaObject = $this->prepareCriteria($entityName, $criteria, $context);

        return $this->registry->getRepository($entityName)->searchIds($criteriaObject, $context);
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function aggregate(string $entityName, array $criteria): AggregationResultCollection
    {
        $context = $this->contextFactory->create();
        $criteriaObject = $this->prepareCriteria($entityName, $criteria, $context);

        return $this->registry->getRepository($entityName)->aggregate($criteriaObject, $context);
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function prepareCriteria(string $entityName, array $criteria, Context $context): Criteria
    {
        $definition = $this->registry->getByEntityName($entityName);
        $criteriaObject = new Criteria();

        $this->criteriaBuilder->fromArray($criteria, $criteriaObject, $definition, $context);

        $missingPermissions = $this->criteriaValidator->validate($entityName, $criteriaObject, $context);

        if ($missingPermissions !== []) {
            throw DataAbstractionLayerException::missingPrivileges($missingPermissions);
        }

        return $criteriaObject;
    }
}
