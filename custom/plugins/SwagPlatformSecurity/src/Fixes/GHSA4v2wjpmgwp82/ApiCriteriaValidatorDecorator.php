<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Exception\ApiProtectionException;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyIdField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Aggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\BucketAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Metric\EntityAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\ApiCriteriaValidator;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;

/**
 * Requested associations and fields are handled before parsing, while aggregation targets remain protected.
 */
// @phpstan-ignore class.extendsFinalByPhpDoc (RequestCriteriaBuilder requires this class as constructor argument)
#[Package('framework')]
class ApiCriteriaValidatorDecorator extends ApiCriteriaValidator
{
    public function __construct(
        private readonly ApiCriteriaValidator $inner,
        private readonly DefinitionInstanceRegistry $registry
    ) {
        parent::__construct($registry);
    }

    public function validate(string $entity, Criteria $criteria, Context $context): void
    {
        try {
            $this->inner->validate($entity, $criteria, $context);
        } catch (AccessorNotAllowedException $e) {
            throw $e;
        } catch (ApiProtectionException $e) {
            throw new AccessorNotAllowedException((string) $e->getParameter('accessor'));
        }

        $definition = $this->registry->getByEntityName($entity);

        $source = $context->getSource();
        if ($source instanceof AdminApiSource || $source instanceof SystemSource) {
            return;
        }

        foreach ($criteria->getAggregations() as $aggregation) {
            $this->validateEntityAggregations($definition, $aggregation);
        }
    }

    /**
     * An entity aggregation loads the entities of its `definition` by the values of its `field`, without further
     * scoping. Outside the Admin API the definition must be the one the field references.
     */
    private function validateEntityAggregations(EntityDefinition $definition, Aggregation $aggregation): void
    {
        if ($aggregation instanceof BucketAggregation && $aggregation->getAggregation() !== null) {
            $this->validateEntityAggregations($definition, $aggregation->getAggregation());
        }

        if (!$aggregation instanceof EntityAggregation) {
            return;
        }

        $referenced = $this->getReferencedDefinition($definition, $aggregation->getField());

        if ($referenced === null || $referenced->getEntityName() !== $aggregation->getEntity()) {
            throw new AccessorNotAllowedException($aggregation->getField());
        }
    }

    private function getReferencedDefinition(EntityDefinition $definition, string $accessor): ?EntityDefinition
    {
        $owner = $definition;
        $last = null;

        foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $accessor) as $field) {
            if ($field instanceof ManyToManyAssociationField) {
                $owner = $field->getToManyReferenceDefinition();
            } elseif ($field instanceof AssociationField) {
                $owner = $field->getReferenceDefinition();
            }

            $last = $field;
        }

        if ($last instanceof FkField) {
            return $last->getReferenceDefinition();
        }

        if ($last instanceof IdField && $last->is(PrimaryKey::class)) {
            return $owner;
        }

        if ($last instanceof ManyToManyIdField) {
            $association = $owner->getField($last->getAssociationName());

            return $association instanceof ManyToManyAssociationField ? $association->getToManyReferenceDefinition() : null;
        }

        return null;
    }
}
