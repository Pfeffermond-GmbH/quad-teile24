<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Aggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\BucketAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Metric\EntityAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;

/**
 * An entity aggregation loads the entities of its definition, so their read privilege is required as well
 */
#[Package('framework')]
class AclCriteriaValidatorDecorator extends AclCriteriaValidator
{
    public function __construct(
        private readonly AclCriteriaValidator $inner,
        DefinitionInstanceRegistry $registry
    ) {
        parent::__construct($registry);
    }

    /**
     * @return array<string>
     */
    public function validate(string $entity, Criteria $criteria, Context $context): array
    {
        $missing = array_merge(
            $this->inner->validate($entity, $criteria, $context),
            $this->validateEntityAggregations($criteria, $context)
        );

        return array_values(array_unique(array_filter($missing)));
    }

    /**
     * The inner validator checks the associations itself, so their criteria are walked here as well
     *
     * @return list<string>
     */
    private function validateEntityAggregations(Criteria $criteria, Context $context): array
    {
        $missing = [];

        foreach ($criteria->getAggregations() as $aggregation) {
            $missing = array_merge($missing, $this->validateAggregation($aggregation, $context));
        }

        foreach ($criteria->getAssociations() as $association) {
            $missing = array_merge($missing, $this->validateEntityAggregations($association, $context));
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    private function validateAggregation(Aggregation $aggregation, Context $context): array
    {
        $missing = [];

        if ($aggregation instanceof BucketAggregation && $aggregation->getAggregation() !== null) {
            $missing = $this->validateAggregation($aggregation->getAggregation(), $context);
        }

        if (!$aggregation instanceof EntityAggregation) {
            return $missing;
        }

        $privilege = $aggregation->getEntity() . ':' . AclRoleDefinition::PRIVILEGE_READ;

        if (!$context->isAllowed($privilege)) {
            $missing[] = $privilege;
        }

        return $missing;
    }
}
