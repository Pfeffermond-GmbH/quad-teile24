<?php

namespace Melomate\CustomerGroupTax\Checkout\Cart;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\CartBehavior;
use Shopware\Core\Checkout\Cart\CartDataCollectorInterface;
use Shopware\Core\Checkout\Cart\Delivery\Struct\ShippingLocation;
use Shopware\Core\Checkout\Cart\LineItem\CartDataCollection;
use Shopware\Core\Checkout\Cart\LineItem\LineItemCollection;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\CartPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Price\Struct\ReferencePriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRule;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\Tax\Aggregate\TaxRule\TaxRuleEntity;
use Shopware\Core\System\Tax\TaxEntity;

class TaxGroupCartCollector implements CartDataCollectorInterface
{
    private EntityRepository $repository;

    public function __construct(EntityRepository $repository)
    {
        $this->repository = $repository;
    }

    public function collect(CartDataCollection $data, Cart $original, SalesChannelContext $context, CartBehavior $behavior): void
    {
        $customerGroup = $context->getCurrentCustomerGroup();

        if ($customerGroup === null) {
            return;
        }

        $customerGroupId = $customerGroup->getId();
        $deliveries = $original->getDeliveries();

        $delivery = $deliveries->first();
        $shippingLocation = $delivery?->getLocation();
        $customerGroupTax = $this->getDefaultTaxForCustomerGroup($customerGroupId, $context->getContext());

        if ($shippingLocation && $customerGroupTax) {
            $customerGroupTaxEntity = $customerGroupTax->get('tax');
            $customerGroupTaxForceTax = $customerGroupTax->get('forceTax');

            if($customerGroupTaxForceTax) {
                $context->setTaxState($customerGroup->getDisplayGross() ? CartPrice::TAX_STATE_GROSS : CartPrice::TAX_STATE_NET);
            }

            $this->applyTaxes($original->getLineItems(), $customerGroupTaxEntity, $shippingLocation);
        }
    }

    /**
     * Summary of isTaxRuleApplicable
     * @param \Shopware\Core\System\Tax\Aggregate\TaxRule\TaxRuleEntity $taxRule
     * @param \Shopware\Core\Checkout\Cart\Delivery\Struct\ShippingLocation $shippingLocation
     * @return bool
     */
    private function isTaxRuleApplicable(TaxRuleEntity $taxRule, ShippingLocation $shippingLocation): bool
    {
        $isApplicable = false;
        $taxRuleData = $taxRule->getData();

        $countryId = $shippingLocation->getCountry()->getId();
        $stateId = $shippingLocation->getState() ? $shippingLocation->getState()->getId() : null;
        $zipCode = $shippingLocation->getAddress()?->getZipcode();

        $ruleCountryId = $taxRule->getCountryId();
        $ruleStates = $taxRuleData['states'] ?? [];
        $ruleZipCode = $taxRuleData['zipCode'] ?? null;
        $fromZipCode = $taxRuleData['fromZipCode'] ?? null;
        $toZipCode = $taxRuleData['toZipCode'] ?? null;
        $activeFrom = method_exists($taxRule, 'getActiveFrom') ? $taxRule->getActiveFrom() : null;
        $ruleType = $taxRule->getType()->getTechnicalName();

        if ($ruleCountryId !== $countryId) {
            return $isApplicable;
        }

        switch ($ruleType) {
            case 'entire_country':
                $isApplicable = true;
                break;
            case 'individual_states':
                if ($stateId && in_array($stateId, $ruleStates, true)) {
                    $isApplicable = true;
                }
                break;
            case 'zip_code':
                if ($ruleZipCode && $ruleZipCode === $zipCode) {
                    $isApplicable = true;
                }
                break;
            case 'zip_code_range':
                if ($fromZipCode && $toZipCode) {
                    if ($zipCode >= $fromZipCode && $zipCode <= $toZipCode) {
                        $isApplicable = true;
                    }
                }
                break;
            default:
                break;
        }

        if ($activeFrom) {
            $now = new \DateTime();

            if ($activeFrom > $now) {
                $isApplicable = false;
            }
        }

        return $isApplicable;
    }

    /**
     * Summary of applyTaxes
     * @param \Shopware\Core\Checkout\Cart\LineItem\LineItemCollection $lineItems
     * @param mixed $customerGroupTax
     * @param \Shopware\Core\Checkout\Cart\Delivery\Struct\ShippingLocation $shippingLocation
     * @return void
     */
    private function applyTaxes(LineItemCollection $lineItems, ?TaxEntity $customerGroupTax, ShippingLocation $shippingLocation): void
    {
        if(!$customerGroupTax) {
            return;
        }

        foreach ($lineItems as $lineItem) {
            if ($lineItem->getType() !== 'product') {
                continue;
            }

            $taxRuleCollection = new TaxRuleCollection();

            foreach ($customerGroupTax->getRules() as $taxRule) {
                if($this->isTaxRuleApplicable($taxRule, $shippingLocation)) {
                    $taxRuleCollection->add(new TaxRule(
                        $taxRule->getTaxRate()
                    ));
                }
            }

            if ($taxRuleCollection->count() == 0) {
                $taxRuleCollection->add(new TaxRule(
                    $customerGroupTax->getTaxRate()
                ));
            }

            $price = $lineItem->getPrice();

            if ($price !== null) {
                $priceDefinition = $lineItem->getPriceDefinition();

                if($priceDefinition?->getType() == 'quantity') {
                    $lineItem->setPriceDefinition($this->buildPriceDefinition($priceDefinition, $taxRuleCollection, $price));
                }
            }
        }
    }

    /**
     * Summary of buildPriceDefinition
     * @param \Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition $priceDefinition
     * @param \Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection $taxRuleCollection
     * @param \Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice $price
     * @return QuantityPriceDefinition
     */
    private function buildPriceDefinition(QuantityPriceDefinition $priceDefinition, TaxRuleCollection $taxRuleCollection, CalculatedPrice $price): QuantityPriceDefinition
    {
        $definition = new QuantityPriceDefinition($priceDefinition->getPrice(), $taxRuleCollection, $priceDefinition->getQuantity());

        if ($price->getListPrice() !== null) {
            $definition->setListPrice($price->getListPrice()->getPrice());
        }

        if ($price->getReferencePrice() !== null) {
            $definition->setReferencePriceDefinition(
                new ReferencePriceDefinition(
                    $price->getReferencePrice()->getPurchaseUnit(),
                    $price->getReferencePrice()->getReferenceUnit(),
                    $price->getReferencePrice()->getUnitName()
                )
            );
        }

        return $definition;
    }

    /**
     * Summary of getDefaultTaxForCustomerGroup
     * @param string $customerGroupId
     * @param \Shopware\Core\Framework\Context $context
     * @return mixed|null
     */
    private function getDefaultTaxForCustomerGroup(string $customerGroupId, Context $context): mixed
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerGroupId', $customerGroupId));
        $criteria->addAssociation('tax');
        $criteria->addAssociation('tax.rules');
        $criteria->addAssociation('tax.rules.type');

        $result = $this->repository->search($criteria, $context);

        return $result->first();
    }
}
