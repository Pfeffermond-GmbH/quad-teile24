<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiCriteriaAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\RequestCriteriaBuilder;
use Shopware\Core\Framework\Feature;
use Shopware\Core\Framework\Log\Package;

#[Package('framework')]
class PatchedRequestCriteriaBuilder extends RequestCriteriaBuilder
{
    public function fromArray(array $payload, Criteria $criteria, EntityDefinition $definition, Context $context): Criteria
    {
        return parent::fromArray($this->removeNonVisibleSelections($payload, $criteria, $definition, $context), $criteria, $definition, $context);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function removeNonVisibleSelections(array $payload, Criteria $criteria, EntityDefinition $definition, Context $context): array
    {
        foreach ($payload['associations'] ?? [] as $name => $association) {
            if (!\is_string($name) || !\is_array($association)) {
                continue;
            }

            $field = $definition->getField($name);
            if (!$field instanceof AssociationField) {
                continue;
            }

            $flag = $field->getFlag(ApiAware::class);
            if (!$field->is(ApiCriteriaAware::class) && ($flag === null || !$flag->isSourceAllowed($context->getSource()::class))) {
                if (Feature::isActive('v6.8.0.0')) {
                    throw new AccessorNotAllowedException($name);
                }

                Feature::triggerDeprecationOrThrow('v6.8.0.0', \sprintf(
                    'The association "%s.%s" is not available in the current API scope and is ignored. Remove it from the requested associations before upgrading to Shopware 6.8, which rejects this request with HTTP 400 and FRAMEWORK__ACCESSOR_NOT_ALLOWED.',
                    $definition->getEntityName(),
                    $name,
                ));

                // Prune before core parses nested filters, fields or unknown associations.
                unset($payload['associations'][$name]);

                continue;
            }

            $reference = $field instanceof ManyToManyAssociationField ? $field->getToManyReferenceDefinition() : $field->getReferenceDefinition();
            $payload['associations'][$name] = $this->removeNonVisibleSelections($association, $criteria->getAssociation($name), $reference, $context);
        }

        foreach ($payload['fields'] ?? [] as $index => $accessor) {
            foreach (EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, (string) $accessor) as $field) {
                if (!$field instanceof AssociationField) {
                    continue;
                }

                $flag = $field->getFlag(ApiAware::class);
                if (!$field->is(ApiCriteriaAware::class) && ($flag === null || !$flag->isSourceAllowed($context->getSource()::class))) {
                    if (Feature::isActive('v6.8.0.0')) {
                        throw new AccessorNotAllowedException($field->getPropertyName());
                    }

                    Feature::triggerDeprecationOrThrow('v6.8.0.0', \sprintf(
                        'The field "%s.%s" traverses an association that is not available in the current API scope and is ignored. Remove it from the requested fields before upgrading to Shopware 6.8, which rejects this request with HTTP 400 and FRAMEWORK__ACCESSOR_NOT_ALLOWED.',
                        $definition->getEntityName(),
                        $accessor,
                    ));

                    unset($payload['fields'][$index]);

                    break;
                }
            }
        }

        if (isset($payload['fields'])) {
            $payload['fields'] = array_values($payload['fields']);
        }

        return $payload;
    }
}
